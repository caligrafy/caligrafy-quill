<?php
/**
 * Http.php
 * Streamable HTTP transport of the MCP server (Route::mcp('/mcp'))
 * @copyright 2026
 *
*/

namespace Caligrafy\Mcp;

use Caligrafy\Context;
use Caligrafy\Tokens;

/**
 * Class Http
 * One JSON-RPC message per POST, answered with application/json (no event stream: every tool answers at once).
 * - Authentication: Authorization: Bearer <personal access token>. Without a valid token: 401 with WWW-Authenticate.
 * - Origin: a browser request from another site is refused (403), against DNS rebinding. Allowed: no Origin header
 *   (agents), the application's own host, and the origins listed in MCP_ALLOWED_ORIGINS (comma separated).
 * - Notifications are answered 202 with no body. GET and DELETE answer 405 (no server-initiated stream, no sessions).
 * - 2.43.0: the request headers go to the Server, which checks MCP-Protocol-Version, Mcp-Method and Mcp-Name of a
 *   2026-07-28 request against its body and says the HTTP status of its answer (400 for a mismatch, 404 for an unknown
 *   method of that era).
 */
class Http
{
    /**
     * @param array $options 'cards' => false: no card view (Route::mcp('/mcp', ['cards' => false]))
     */
    public static function respond(array $options = array())
    {
        if (!self::originAllowed($_SERVER['HTTP_ORIGIN'] ?? null, $_SERVER['HTTP_HOST'] ?? '')) {
            self::send(403, Server::error(null, Server::INVALID_REQUEST, 'Origin not allowed'));
            return;
        }
        $request = request();
        $bearer = $request->bearer();
        $token = $bearer !== null && Tokens::looksLikeToken($bearer) ? self::verify($bearer) : null;
        if ($token === null) {
            if (!headers_sent()) {
                // 2.43.0: where an agent reads how to sign in (MCP authorization, RFC 9728), when agents can sign in here
                $metadata = ($options['oauth'] ?? true) !== false && OAuth::active() ? 'resource_metadata="' . OAuth::resourceMetadataUrl($options['route'] ?? '/mcp') . '", ' : '';
                header('WWW-Authenticate: Bearer ' . $metadata . 'error="invalid_token", error_description="Sign in, or send a personal access token: php caligrafer.php token create"');
            }
            self::send(401, Server::error(null, Server::INVALID_REQUEST, 'Unauthorized: send Authorization: Bearer <personal access token>'));
            return;
        }
        $server = new Server(Context::forToken($token, 'mcp'), null, $options);
        $response = $server->handleJson(file_get_contents('php://input'), self::headers());
        if ($response === null) {
            if (!headers_sent()) {
                http_response_code(202);
            }
            return;
        }
        self::send(isset($response['error']) && in_array($response['error']['code'], array(Server::PARSE_ERROR, Server::INVALID_REQUEST), true) ? 400 : $server->status, $response);
    }

    public static function methodNotAllowed()
    {
        if (!headers_sent()) {
            header('Allow: POST');
        }
        self::send(405, Server::error(null, Server::INVALID_REQUEST, 'This MCP endpoint only accepts POST'));
    }

    /**
     * Whether a browser Origin may call the endpoint
     */
    public static function originAllowed($origin, $host)
    {
        if ($origin === null || $origin === '') {
            return true;
        }
        $originHost = parse_url($origin, PHP_URL_HOST);
        $originPort = parse_url($origin, PHP_URL_PORT);
        $own = strtolower(explode(':', (string) $host)[0]);
        if ($originHost !== null && strtolower($originHost . ($originPort ? ":$originPort" : '')) === strtolower((string) $host)) {
            return true;
        }
        if ($originHost !== null && $originPort === null && strtolower($originHost) === $own) {
            return true;
        }
        $allowed = defined('MCP_ALLOWED_ORIGINS') ? MCP_ALLOWED_ORIGINS : getenv('MCP_ALLOWED_ORIGINS');
        $list = array_filter(array_map(function ($o) { return rtrim(strtolower(trim($o)), '/'); }, explode(',', (string) $allowed)), 'strlen');
        return in_array(rtrim(strtolower($origin), '/'), $list, true);
    }

    /**
     * The HTTP request headers, read from the HTTP_* server variables (2.43.0).
     *
     * @return array names in lowercase with dashes (mcp-protocol-version, mcp-method, mcp-name, ...) => values
     */
    public static function headers()
    {
        $headers = array();
        foreach ($_SERVER as $key => $value) {
            if (strncmp($key, 'HTTP_', 5) === 0) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            }
        }
        return $headers;
    }

    private static function verify($bearer)
    {
        try {
            return Tokens::verify($bearer);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function send($status, $body)
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json');
        }
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
