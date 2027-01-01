<?php
/**
 * OAuth.php
 * Signing AI agents in (2.43.0): Claude, ChatGPT and other MCP clients connect to Route::mcp with the person's own
 * sign-in and an Allow, instead of a pasted personal access token
 * @copyright 2026
 *
*/

namespace Caligrafy\Mcp;

use Caligrafy\Auth;
use Caligrafy\Database;
use Caligrafy\Mobile;
use Caligrafy\PageController;
use Caligrafy\Route;
use Caligrafy\ServiceError;
use Caligrafy\Throttle;
use Caligrafy\Tokens;

/**
 * Class OAuth
 * The authorization MCP clients expect (MCP authorization, OAuth 2.1 with PKCE), on top of the site's own accounts.
 * Route::mcp('/mcp') registers it when the application has accounts (Auth::authentication); Route::mcp('/mcp', ['oauth'
 * => false]) leaves it out, and personal access tokens keep working either way.
 *   GET  /.well-known/oauth-protected-resource[/mcp]  what the MCP address is and who signs its users in (RFC 9728)
 *   GET  /.well-known/oauth-authorization-server      the addresses below (RFC 8414)
 *   POST /oauth/register     an agent registers itself: its name and where it gets the answer (RFC 7591). No secret:
 *                            agents are public clients and prove themselves with PKCE
 *   GET  /oauth/authorize    sign in (the site's own /login), then "Allow <agent> to use your account on <app>?", with
 *                            the address it goes back to. Allow sends the browser to that address with a one-time code
 *   POST /oauth/authorize    that page's answer (the session's CSRF token): Allow or Not now
 *   POST /oauth/token        the agent trades the code (one use, 5 minutes) and its PKCE verifier for a personal access
 *                            token of that person (Tokens::create: "Agent: <name>", the 'scopes', 'days' days), sent as
 *                            the access token. There is no refresh token: when it expires, the person allows it again
 * Mcp\Http's 401 names the resource metadata (WWW-Authenticate: Bearer resource_metadata="..."), so an agent finds all of
 * it from the MCP address alone. The person sees the agent's name and the site it goes back to, and can revoke it like
 * any token (php caligrafer.php token list / revoke). Tables caligrafy_oauth_clients and caligrafy_oauth_codes (php
 * caligrafer.php platform install; the deploy step creates them).
 */
class OAuth
{
    const CLIENTS = 'caligrafy_oauth_clients';
    const CODES = 'caligrafy_oauth_codes';
    const CODE_SECONDS = 300;
    const DEFAULT_DAYS = 90;
    const MAX_REDIRECTS = 10;
    const VIEW = '../../framework/views/oauth/authorize';

    /** @var array|null the options, once Route::mcp registered the sign-in (null: none) */
    public static $options = null;

    /** @var array the MCP addresses it signs agents in for, such as ['mcp'] */
    public static $resources = array();

    /** @var callable|null replaces header() in tests: fn(int $status, array $headers) */
    public static $respond = null;

    /**
     * The options with their defaults: scopes (['*']: what the agent may do, at most what the person may do), days (90:
     * how long the agent stays connected), prefix ('/oauth'), view (the consent page in the app's own look, a view of
     * application/views such as 'Auth/agent'; it gets the same $agent and $user as framework/views/oauth/authorize.pug)
     */
    public static function options($options)
    {
        $o = array_merge(array('scopes' => array('*'), 'days' => self::DEFAULT_DAYS, 'prefix' => '/oauth', 'view' => null), is_array($options) ? $options : array());
        $o['scopes'] = Tokens::normalizeScopes($o['scopes']);
        if (!$o['scopes']) {
            throw new \InvalidArgumentException("Route::mcp: 'oauth' => ['scopes' => ...] grants agents at least one scope ('*', 'books:read'...)");
        }
        if (!is_int($o['days']) && !ctype_digit((string) $o['days']) || (int) $o['days'] < 1 || (int) $o['days'] > 400) {
            throw new \InvalidArgumentException("Route::mcp: 'oauth' => ['days' => ...] is how long an agent stays connected, 1 to 400 days");
        }
        $o['days'] = (int) $o['days'];
        $o['prefix'] = rtrim('/' . trim((string) $o['prefix'], '/'), '/');
        if ($o['prefix'] === '') {
            throw new \InvalidArgumentException("Route::mcp: 'oauth' => ['prefix' => ...] is a path such as '/oauth'");
        }
        if ($o['view'] !== null) {
            $view = trim((string) $o['view'], " /");
            if (!preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $view)) {
                throw new \InvalidArgumentException("Route::mcp: 'oauth' => ['view' => ...] is a view of application/views, such as 'Auth/agent'");
            }
            $o['view'] = $view;
        }
        return $o;
    }

    /**
     * Registers the addresses for an MCP route (Route::mcp calls it): the resource metadata of that route, and, the first
     * time, the authorization server's. They answer 404 while the application has no accounts
     * @param string $route the MCP route, such as '/mcp'
     * @param mixed $options Route::mcp's 'oauth' option: true, or an array of options
     */
    public static function register($route, $options = true)
    {
        $resource = trim((string) $route, '/');
        if (!in_array($resource, self::$resources, true)) {
            self::$resources[] = $resource;
            Route::get('/.well-known/oauth-protected-resource' . ($resource !== '' ? '/' . $resource : ''), function () use ($resource) { self::protectedResource($resource); });
        }
        if (self::$options !== null) {
            return self::$options;
        }
        $o = self::$options = self::options($options);
        $p = $o['prefix'];
        if (count(self::$resources) === 1) {
            Route::get('/.well-known/oauth-protected-resource', function () use ($resource) { self::protectedResource($resource); });
        }
        Route::get('/.well-known/oauth-authorization-server', function () { self::serverMetadata(); });
        Route::post("$p/register", function () { self::registerClient(); });
        Route::get("$p/authorize", function () { self::authorizePage(); });
        Route::post("$p/authorize", function () { self::authorize(); });
        Route::post("$p/token", function () { self::token(); });
        return $o;
    }

    /**
     * Whether agents can sign in here: the addresses are registered and the application has accounts
     */
    public static function active()
    {
        return self::$options !== null && Auth::active();
    }

    /**
     * Whether a POST skips the session's CSRF check: the registration and the token, which agents post from their own
     * servers with no session (the consent form keeps its CSRF token)
     */
    public static function isAgentPost($uri)
    {
        if (self::$options === null) {
            return false;
        }
        $uri = trim((string) $uri, '/');
        $p = trim(self::$options['prefix'], '/');
        return $uri === "$p/register" || $uri === "$p/token";
    }

    /**
     * This site's address, without the last slash: https://books.example.com (APP_ROOT included)
     */
    public static function issuer()
    {
        $home = (string) (function_exists('session') ? (session('home') ?? '') : '');
        return rtrim($home !== '' ? $home : ('https://' . preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) . '/'), '/');
    }

    /**
     * The address of an MCP route: https://books.example.com/mcp
     */
    public static function resourceUrl($resource)
    {
        return self::issuer() . '/' . trim((string) $resource, '/');
    }

    /**
     * Where an agent reads how to sign in, for the WWW-Authenticate of a 401 from that MCP route
     */
    public static function resourceMetadataUrl($route)
    {
        $resource = trim((string) $route, '/');
        $base = preg_replace('#^(https?://[^/]+).*$#', '$1', self::issuer());
        $path = trim((string) parse_url(self::issuer(), PHP_URL_PATH), '/');
        return $base . '/.well-known/oauth-protected-resource' . ($path !== '' ? '/' . $path : '') . ($resource !== '' ? '/' . $resource : '');
    }

    /**
     * The protected resource metadata of an MCP route (RFC 9728)
     */
    public static function resourceMetadata($resource)
    {
        return array(
            'resource' => self::resourceUrl($resource),
            'authorization_servers' => array(self::issuer()),
            'scopes_supported' => self::$options['scopes'] ?? array('*'),
            'bearer_methods_supported' => array('header'),
            'resource_name' => Mobile::appName(),
        );
    }

    /**
     * The authorization server metadata (RFC 8414)
     */
    public static function metadata()
    {
        $i = self::issuer();
        $p = self::$options['prefix'] ?? '/oauth';
        return array(
            'issuer' => $i,
            'authorization_endpoint' => $i . "$p/authorize",
            'token_endpoint' => $i . "$p/token",
            'registration_endpoint' => $i . "$p/register",
            'response_types_supported' => array('code'),
            'grant_types_supported' => array('authorization_code'),
            'code_challenge_methods_supported' => array('S256'),
            'token_endpoint_auth_methods_supported' => array('none'),
            'scopes_supported' => self::$options['scopes'] ?? array('*'),
            'authorization_response_iss_parameter_supported' => true,
            'service_documentation' => 'https://github.com/caligrafy/caligrafy-quill/wiki/MCP-for-AI-Agents#signin',
        );
    }

    // ---- registration --------------------------------------------------------------------------------------------

    /**
     * Whether an agent may be sent back to an address: https (no fragment), this computer over http (a desktop agent
     * listening on a port), or an app's own scheme (cursor://...); never javascript:, data: or file:
     */
    public static function validRedirect($uri)
    {
        if (!is_string($uri) || $uri === '' || strlen($uri) > 500 || strpos($uri, '#') !== false || preg_match('/[\s<>"\\\\]/', $uri)) {
            return false;
        }
        $parts = parse_url($uri);
        if (!is_array($parts) || empty($parts['scheme'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if ($scheme === 'https') {
            return !empty($parts['host']) && empty($parts['user']) && empty($parts['pass']);
        }
        if ($scheme === 'http') {
            return in_array(strtolower($parts['host'] ?? ''), array('localhost', '127.0.0.1', '[::1]', '::1'), true) && empty($parts['user']);
        }
        return Mobile::validScheme($scheme);
    }

    /**
     * Registers an agent (RFC 7591): its name and the addresses it may be sent back to
     * @param array $metadata client_name, redirect_uris (and what else the agent sends, ignored)
     * @return array the registration answer: client_id, client_name, redirect_uris, token_endpoint_auth_method none...
     * @throws ServiceError invalid with field messages
     */
    public static function createClient(array $metadata)
    {
        $redirects = $metadata['redirect_uris'] ?? null;
        if (!is_array($redirects) || !$redirects || count($redirects) > self::MAX_REDIRECTS) {
            throw ServiceError::invalid(array('redirect_uris' => 'One to ' . self::MAX_REDIRECTS . ' addresses the agent is sent back to'));
        }
        $redirects = array_values(array_unique(array_map('strval', $redirects)));
        foreach ($redirects as $redirect) {
            if (!self::validRedirect($redirect)) {
                throw ServiceError::invalid(array('redirect_uris' => 'Not an address an agent can be sent back to: https, http on this computer, or an app\'s own scheme'));
            }
        }
        $name = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) (is_string($metadata['client_name'] ?? null) ? $metadata['client_name'] : '')));
        $name = mb_substr($name !== '' ? $name : (parse_url($redirects[0], PHP_URL_HOST) ?: 'An agent'), 0, 80);
        $id = bin2hex(random_bytes(16));
        Database::execute('INSERT INTO ' . self::CLIENTS . ' (client_id, name, redirect_uris, created_at) VALUES (?, ?, ?, ?)',
            array($id, $name, json_encode($redirects, JSON_UNESCAPED_SLASHES), date('Y-m-d H:i:s')));
        return array(
            'client_id' => $id,
            'client_id_issued_at' => time(),
            'client_name' => $name,
            'redirect_uris' => $redirects,
            'grant_types' => array('authorization_code'),
            'response_types' => array('code'),
            'token_endpoint_auth_method' => 'none',
        );
    }

    /**
     * A registered agent: ['client_id', 'name', 'redirect_uris' => [...]], or null
     */
    public static function client($clientId)
    {
        if (!is_string($clientId) || !preg_match('/^[a-f0-9]{32}$/', $clientId)) {
            return null;
        }
        $rows = Database::toArray(Database::execute('SELECT client_id, name, redirect_uris FROM ' . self::CLIENTS . ' WHERE client_id = ?', array($clientId)));
        if (!$rows) {
            return null;
        }
        $row = $rows[0];
        $row['redirect_uris'] = json_decode((string) $row['redirect_uris'], true) ?: array();
        return $row;
    }

    // ---- authorization -------------------------------------------------------------------------------------------

    /**
     * What /authorize was given, checked: the agent, its address (one it registered, exactly), PKCE S256, state, and
     * the MCP address it asks for (resource, RFC 8707) when it names one
     * @return array|string the values, or why they are refused
     */
    public static function authorizeInput(array $source)
    {
        $get = function ($name) use ($source) { return is_string($source[$name] ?? null) ? trim($source[$name]) : ''; };
        $client = self::client($get('client_id'));
        if (!$client) {
            return 'This agent is not known to ' . Mobile::appName() . '. Connect it again from the agent.';
        }
        $redirect = $get('redirect_uri');
        if ($redirect === '' && count($client['redirect_uris']) === 1) {
            $redirect = $client['redirect_uris'][0];
        }
        if (!in_array($redirect, $client['redirect_uris'], true)) {
            return 'This link does not go back to ' . $client['name'] . '. Connect it again from the agent.';
        }
        if ($get('response_type') !== 'code') {
            return 'The agent sent an incomplete request. Connect it again from the agent.';
        }
        $challenge = $get('code_challenge');
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $challenge) || $get('code_challenge_method') !== 'S256') {
            return 'The agent sent an incomplete request (PKCE S256 is required). Connect it again from the agent.';
        }
        $state = $get('state');
        if (strlen($state) > 500 || preg_match('/[\x00-\x1F\x7F]/', $state)) {
            return 'The agent sent an incomplete request. Connect it again from the agent.';
        }
        $resource = rtrim($get('resource'), '/');
        if ($resource !== '') {
            $known = array_map(function ($r) { return self::resourceUrl($r); }, self::$resources);
            if (!in_array($resource, $known, true) && $resource !== self::issuer()) {
                return 'The agent asks for another site. Connect it again from the agent.';
            }
        }
        $host = parse_url($redirect, PHP_URL_HOST);
        return array('client_id' => $client['client_id'], 'name' => $client['name'], 'redirect_uri' => $redirect,
            'challenge' => $challenge, 'state' => $state, 'resource' => $resource, 'scope' => $get('scope'),
            'goes_to' => $host ?: parse_url($redirect, PHP_URL_SCHEME) . ':');
    }

    /**
     * The address the browser is sent back to, with the answer's parameters (and iss, RFC 9207)
     */
    public static function back($redirect, array $parameters)
    {
        $parameters['iss'] = self::issuer();
        return $redirect . (strpos($redirect, '?') === false ? '?' : '&') . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * A one-time code for a person and an agent (5 minutes): only its hash is kept
     */
    public static function issueCode($userId, array $input)
    {
        $code = bin2hex(random_bytes(32));
        Database::execute('INSERT INTO ' . self::CODES . ' (code_hash, client_id, user_id, challenge, redirect_uri, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            array(hash('sha256', $code), $input['client_id'], (int) $userId, $input['challenge'], $input['redirect_uri'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + self::CODE_SECONDS)));
        if (random_int(1, 20) === 1) {
            Database::execute('DELETE FROM ' . self::CODES . ' WHERE expires_at < ?', array(date('Y-m-d H:i:s')));
        }
        return $code;
    }

    /**
     * Trades a code for a token: the same agent, the same address, the PKCE verifier; used once, whatever the answer
     * @return array ['access_token', 'token_type' => 'Bearer', 'expires_in', 'scope']
     * @throws ServiceError invalid (a malformed request) or unauthenticated (unknown, used, expired, another agent,
     *         another address, wrong verifier)
     */
    public static function exchange(array $p)
    {
        $get = function ($name) use ($p) { return is_string($p[$name] ?? null) ? trim($p[$name]) : ''; };
        if ($get('grant_type') !== 'authorization_code') {
            throw ServiceError::invalid(array('grant_type' => 'Only authorization_code is supported'), 'unsupported_grant_type');
        }
        $code = $get('code');
        $verifier = $get('code_verifier');
        if (!preg_match('/^[a-f0-9]{64}$/', $code) || !preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $verifier)) {
            throw ServiceError::invalid(array('code' => 'The code and its PKCE verifier'));
        }
        $hash = hash('sha256', $code);
        $rows = Database::toArray(Database::execute('SELECT * FROM ' . self::CODES . ' WHERE code_hash = ?', array($hash)));
        Database::execute('DELETE FROM ' . self::CODES . ' WHERE code_hash = ?', array($hash));
        $row = $rows[0] ?? null;
        if (!$row || Database::rowCount() < 1 || Tokens::expired($row['expires_at'])) {
            throw ServiceError::unauthenticated('This code expired or was already used: connect again');
        }
        if (!hash_equals((string) $row['client_id'], $get('client_id')) || ($get('redirect_uri') !== '' && !hash_equals((string) $row['redirect_uri'], $get('redirect_uri')))
            || !hash_equals((string) $row['challenge'], Mobile::challenge($verifier))) {
            throw ServiceError::unauthenticated('This code does not belong to this agent: connect again');
        }
        $client = self::client($row['client_id']);
        $o = self::$options ?? self::options(array());
        $expires = time() + $o['days'] * 86400;
        $token = Tokens::create('Agent: ' . mb_substr((string) ($client['name'] ?? 'an agent'), 0, 80), $o['scopes'], (int) $row['user_id'], $expires);
        Database::execute('UPDATE ' . self::CLIENTS . ' SET used_at = ? WHERE client_id = ?', array(date('Y-m-d H:i:s'), $row['client_id']));
        return array('access_token' => $token['token'], 'token_type' => 'Bearer', 'expires_in' => $o['days'] * 86400, 'scope' => implode(' ', $o['scopes']));
    }

    // ---- the routes ----------------------------------------------------------------------------------------------

    private static function protectedResource($resource)
    {
        if (!self::active()) {
            return self::json(404, array('error' => 'not_found'));
        }
        self::json(200, self::resourceMetadata($resource));
    }

    private static function serverMetadata()
    {
        if (!self::active()) {
            return self::json(404, array('error' => 'not_found'));
        }
        self::json(200, self::metadata());
    }

    private static function registerClient()
    {
        if (!self::active()) {
            return self::json(404, array('error' => 'not_found'));
        }
        $throttle = new Throttle(30, 3600);
        $key = Throttle::key('oauth-register', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), '');
        if ($throttle->locked($key)) {
            return self::json(429, array('error' => 'slow_down', 'error_description' => 'Too many agents registered from this address: try again later'));
        }
        $throttle->fail($key);
        $body = json_decode((string) file_get_contents('php://input'), true);
        try {
            self::json(201, self::createClient(is_array($body) ? $body : array()));
        } catch (ServiceError $e) {
            self::json(400, array('error' => 'invalid_client_metadata', 'error_description' => implode(' ', array_values($e->fields)) ?: $e->getMessage()));
        }
    }

    private static function authorizePage()
    {
        if (!self::active()) {
            return self::message(404, 'Not available', 'Agents cannot sign in to ' . Mobile::appName() . '.');
        }
        $input = self::authorizeInput($_GET);
        if (is_string($input)) {
            return self::message(400, 'This link does not work', $input);
        }
        (new PageController())->render(self::$options['view'] ?? self::VIEW, array('signedIn' => true, 'comeBack' => true,
            'with' => array('agent' => $input + array('app' => Mobile::appName(), 'action' => ltrim(self::$options['prefix'], '/') . '/authorize', 'days' => self::$options['days']))));
    }

    private static function authorize()
    {
        if (!self::active()) {
            return self::message(404, 'Not available', 'Agents cannot sign in to ' . Mobile::appName() . '.');
        }
        if (!request()->authorizeSessionRequest()) {
            return self::message(403, 'This page expired', 'Go back to the agent and connect again.');
        }
        if (!Auth::authorized() || !($user = Auth::user())) {
            return self::message(401, 'You are signed out', 'Go back to the agent and connect again.');
        }
        $input = self::authorizeInput($_POST);
        if (is_string($input)) {
            return self::message(400, 'This link does not work', $input);
        }
        $answer = $input['state'] !== '' ? array('state' => $input['state']) : array();
        if (($_POST['decision'] ?? '') !== 'allow') {
            return self::send(302, array('Location' => self::back($input['redirect_uri'], array('error' => 'access_denied') + $answer)));
        }
        $code = self::issueCode($user->id, $input);
        self::send(302, array('Location' => self::back($input['redirect_uri'], array('code' => $code) + $answer)));
    }

    private static function token()
    {
        if (!self::active()) {
            return self::json(404, array('error' => 'not_found'));
        }
        $p = !empty($_POST) ? $_POST : (json_decode((string) file_get_contents('php://input'), true) ?: array());
        try {
            self::json(200, self::exchange(is_array($p) ? $p : array()));
        } catch (ServiceError $e) {
            $error = $e->getMessage() === 'unsupported_grant_type' ? 'unsupported_grant_type' : ($e->kind === 'invalid' ? 'invalid_request' : 'invalid_grant');
            self::json(400, array('error' => $error, 'error_description' => $error === 'unsupported_grant_type' ? 'Only authorization_code is supported' : $e->getMessage()));
        }
    }

    // ---- answers -------------------------------------------------------------------------------------------------

    private static function json($status, array $body)
    {
        self::send($status, array('Content-Type' => 'application/json', 'Cache-Control' => 'no-store', 'Access-Control-Allow-Origin' => '*'));
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function message($status, $title, $text)
    {
        self::send($status, array('Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store'));
        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES); };
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $e($title) . '</title></head>'
            . '<body style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;max-width:520px;margin:15vh auto;padding:0 24px;color:#111">'
            . '<h1 style="font-size:24px">' . $e($title) . '</h1><p style="font-size:16px;line-height:1.5">' . $e($text) . '</p></body></html>';
    }

    private static function send($status, array $headers)
    {
        if (self::$respond) {
            call_user_func(self::$respond, $status, $headers);
            return;
        }
        if (headers_sent()) {
            return;
        }
        if ($status !== null) {
            http_response_code($status);
        }
        foreach ($headers as $name => $value) {
            header("$name: $value");
        }
    }
}
