<?php
/**
 * Route.php
 * Class that builds the routing logic of the framework
 * @author Dory A.Azar
 * @copyright 2019
 * @version 1.0
 *
*/

/**
 * Class that builds the routing logic of the framework
 * @version 1.0
 *
*/

namespace Caligrafy;
use \Exception as Exception;

class Route extends \stdClass
{
    /**
     * Namespace of the example controllers shipped in application/controllers/core (AIController, AuthController...)
    */
    const EXAMPLE_CONTROLLERS_NAMESPACE = 'Caligrafy\\Controllers';

    
    /**
     * @var array $_httpMethods defines all the valid http methods that are set at runtime
     * @property array $_httpMethods defines all the valid http methods at runtime
    */
    private static $_httpMethods = array();
    
    /**
     * @var array $_routes defines all the valid routes that are set at runtime
     * @property array $_routes defines all the valid routes at runtime
    */
    private static $_routes = array();

    /**
     * @var array the pages declared with Route::page: route, view, options (2.24.0: Snap shows a capability through its page)
    */
    private static $_pages = array();

    /**
     * @var array $_routesComponents defines all the valid routes components that are set at runtime
     * @property array $_routesComponents defines all the valid routes components that are set at runtime
    */
    private static $_routesComponents = array();

    /**
     * @var array $_methods defines all the methods that are set at runtime
     * @property array $_methods defines all the methods that are set at runtime
    */
    private static $_methods = array();

    /**
     * @var array the components of the Route::webhook addresses (their POSTs carry no CSRF token)
     */
    private static $_webhooks = array();

    // the MCP endpoints (Route::mcp): they authenticate with a bearer token only, never the session (2.19.1)
    private static $_mcp = array();

    /**
     * @var int $_currentRouteKey defines the currently run route key
     * @property int $_currentRouteKey defines the currently run route key
    */
    private static $_currentRouteKey;
    

    /**
     * @var int $_currentRouteComponents defines the currently run route components 
     * @property int $_currentRouteComponents defines the currently run route components 
    */
    private static $_currentRouteComponents = array();

    
    /**
     * @var Request $_request defines the request
     * @property Request $_request defines the request
    */
    private static $_request;


    /**
     * @var string $currentRoute defines the currently run route
     * @property string $currentRoute defines the currently run route
    */
    public static $currentRoute;

    /**
     * @var string $currentBind defines variables bound to the route
     * @property string $currentBind defines variables bound to the route
    */
    public static $currentBind;


    /**
     * Runs the routes based upon a request
    */
    public static function run()
    {
        // what the previous request flashed (Route::form: errors, old input, messages) is this request's (2.19.0)
        if (isset($_SESSION['__flash'])) {
            Flash::age();
        }

        // the apps of Route::mobile call from their own origin with a token (2.27.0): CORS headers, preflights answered
        if (Mobile::cors()) {
            return;
        }

        //fetch the request
        self::$_request = request();

        // Evaluate the Route to get the full expression with the variables bounded
        self::evaluate();

        // Bind the route variables to the request uri
        self::bind();

        // execute the routing
        self::execute();

    }
    

    /**
     * Evaluates the route and binds it with variables from the request
    */
    public static function evaluate() {
        // HEAD asks what GET would answer (monitors, curl -I)
        $requestMethod = self::$_request->method === 'HEAD' ? 'GET' : self::$_request->method;
        $uriComponents = self::$_request->uriComponents;

        $route = self::$_routesComponents;

        // clean up all the components that have a different size and a different method
        foreach(self::$_routesComponents as $key => $value) {
             if (sizeof($value) == 0 || sizeof($value) != 0 && (sizeof($value) != sizeof($uriComponents) || self::$_httpMethods[$key] != $requestMethod))
             {
                unset($route[$key]);
             } 
        }

        // among the remaining components keep only the values that match the pattern
        foreach($route as $k => $v) {
            //go through all the defined routes
            $path = implode('/', $v);
            foreach($v as $key => $value) {
                // replace all the variable patterns with values from uri
                if(preg_match(ROUTE_ARG_PATTERN, $value)) {
                     $route[$k][$key] =  $uriComponents[$key];
                }
            }
            //if evaluated route is not the same as uri, unset
            $currentPath = urldecode(implode('/', $route[$k]));
            if ($currentPath !== (string) self::$_request->uri) {     // as text: /2024.0 is not /2024 (2.38.0)
                unset($route[$k]);
            }            
        } 
        // the root: its routes have no components, so they are matched here (2.16.0; before, every unknown address ran the
        // first route declared)
        if (!$route && !$uriComponents) {
            foreach (self::$_routesComponents as $key => $value) {
                if (sizeof($value) == 0 && self::$_httpMethods[$key] == $requestMethod) { $route = array($key => $value); break; }
            }
        }
        // nothing matches: 405 when the address exists with another method, else 404
        if (!$route) {
            $methods = array();
            foreach (self::$_routesComponents as $key => $value) {
                if (self::pathMatches($value, $uriComponents)) $methods[] = self::$_httpMethods[$key];
            }
            if ($methods) {
                if (!headers_sent()) header('Allow: ' . implode(', ', array_unique($methods)));
                throw Errors::raise(1000, 'this address answers ' . implode(', ', array_unique($methods)));
            }
            throw Errors::raise(1005);
        }
        self::$_currentRouteKey = array_keys($route)[0];
        self::$_currentRouteComponents = self::$_routesComponents[self::$_currentRouteKey];
        self::$currentRoute = urldecode(implode('/', self::$_routesComponents[self::$_currentRouteKey]));
    }

    /**
     * Whether a declared route (its components) matches the request's components, whatever the method
     */
    private static function pathMatches(array $components, array $uriComponents)
    {
        if (sizeof($components) != sizeof($uriComponents)) return false;
        foreach ($components as $i => $part) {
            if (!preg_match(ROUTE_ARG_PATTERN, $part) && urldecode($part) !== urldecode($uriComponents[$i])) return false;
        }
        return true;
    }

    /**
     * Binding the route variables
    */

    public static function bind() {

        $uriPathComponent = implode('/', self::$_currentRouteComponents);

        // Bind route to variables
        self::$currentBind = bindRouteToVar($uriPathComponent, self::$_request->uri);
        
        // if there are any additional parameters from GET
        if (self::$_httpMethods[self::$_currentRouteKey] == 'GET') {
            // the route's own variables win: /books/3?id=9 is the book 3 (2.21.7), and they stay first for fetch(1)
            self::$currentBind = (array) self::$currentBind + (array) self::$_request->parameters;
        }
    }

    /**
     * Executing the routing
    */
    public static function execute() {

         // If no method set, a route to view is implied
        if (self::$_methods[self::$_currentRouteKey] == '') {
            echo "A method needs to be specified";
            
        } else if (is_string(self::$_methods[self::$_currentRouteKey])) {
            // if the method is a string then parse Controller and Action
            $parsedMethod = explode('@',self::$_methods[self::$_currentRouteKey]);
            $controller = self::resolveController($parsedMethod[0]);
            $action = $parsedMethod[1]?? 'index';
        
            
            // Generate Exception if Controller or the Action do not exist 
            if (!$controller || !method_exists($controller, $action)) {
                throw Errors::raise(1001);
                exit;
            }

            // JSON calls need a page of this application (the session's CSRF token in X-CSRF-Token) or, when the API
            // is activated, a personal access token that grants everything or the legacy key; the refusal says why
            if (self::$_request->wantsJson() && !self::$_request->authorizeSessionRequest()
                && (!Auth::$api || !self::$_request->authorizeApiRequest())) {
                throw Errors::raise(1004, self::$_request->apiRefusal());
                exit;
            }
        
            // Execute if Controller and Action exist
            $controller = new $controller();
            $controller->$action();

        } else {
            // if method is not a string then assumption is that it is a callback function
            call_user_func(self::$_methods[self::$_currentRouteKey]);
        }

    }
    
    
    /**
     * Resolves the controller part of a 'Controller@action' route to a declared class name
     * - fully qualified names are accepted, with or without a leading backslash: 'Shop\OrderController', '\Shop\OrderController'
     * - a declared class always wins (a project's own global AIController is used as is)
     * - a short name that is not a declared class falls back to the framework example controllers
     *   namespace (Caligrafy\Controllers), so routes written before 1.6 such as 'AIController@query' keep working
     * @param string $name defines the controller part of the route
     * @return string|null the class name, or null when no such controller exists
    */
    public static function resolveController($name)
    {
        $name = ltrim(trim((string) $name), '\\');
        if ($name === '') {
            return null;
        }
        if (class_exists($name)) {
            return $name;
        }
        if (strpos($name, '\\') === false && class_exists(self::EXAMPLE_CONTROLLERS_NAMESPACE . '\\' . $name)) {
            return self::EXAMPLE_CONTROLLERS_NAMESPACE . '\\' . $name;
        }
        return null;
    }

    /**
     * GET http method handler
     * @param string $route defines the uri
     * @param object $method defines the method to be used, it could be a String or a callback function
    */
    public static function get($route, $method = null)
    {
        self::$_httpMethods[] = 'GET';
        self::set($route, $method);
    }
    
    /**
     * POST http method handler
     * @param string $route defines the uri
     * @param object $method defines the method to be used, it could be a String or a callback function
    */
    public static function post($route, $method = null)
    {
        self::$_httpMethods[] = 'POST';
        self::set($route, $method);
    }
    
    /**
     * PUT http method handler
     * @param string $route defines the uri
     * @param object $method defines the method to be used, it could be a String or a callback function
    */
    public static function put($route, $method = null)
    {
        self::$_httpMethods[] = 'PUT';
        self::set($route, $method);
    }
    
    /**
     * DELETE http method handler
     * @param string $route defines the uri
     * @param object $method defines the method to be used, it could be a String or a callback function
    */
    public static function delete($route, $method = null)
    {
        self::$_httpMethods[] = 'DELETE';
        self::set($route, $method);
    }
    
    /**
     * Maps a route to a capability (REST): Route::capability('POST', '/books', 'create_book')
     * The route variables ({id}) become inputs of the capability. See Caligrafy\Rest for the request and response format.
     * @param string $method GET, POST, PUT or DELETE
     * @param string $route the uri
     * @param string $name the capability name
    */
    public static function capability($method, $route, $name)
    {
        $method = strtolower((string) $method);
        if (!in_array($method, array('get', 'post', 'put', 'delete'), true)) {
            throw new \InvalidArgumentException("Route::capability: unknown method '$method'");
        }
        self::$method($route, function () use ($name) { Rest::respond($name); });
    }

    /**
     * A page: renders a view through the framework's page controller, which gives every page who is signed in and,
     * optionally, an access rule and data from capabilities (pages never read models):
     *   Route::page('/books', 'Books/index');
     *   Route::page('/books/{id}', 'Books/show', ['data' => ['book' => 'get_book']]);
     *   Route::page('/admin/books', 'Books/admin', ['level' => 1, 'data' => ['books' => 'list_books']]);
     * Options: 'signedIn' (bool), 'level' (int), 'data' (name => read-only capability, or [capability, inputs]),
     * 'with' (fixed values), 'notFound' (a view shown with a 404 when a data capability finds nothing);
     * 2.20.0: 'visitorsOnly' (a path: signed-in people are sent there), 'comeBack' (true: a visitor goes to
     * /login?return=<this page>), 'query' (the names of the query string the view gets)
     * @param string $route the uri
     * @param string $view the view, as for view()
     * @param array $options see PageController::render()
    */
    public static function page($route, $view, array $options = array())
    {
        self::$_pages[] = array('route' => '/' . trim((string) $route, '/'), 'view' => $view, 'options' => $options);
        self::get($route, function () use ($view, $options) { (new PageController())->render($view, $options); });
    }

    /**
     * The pages declared with Route::page (2.24.0): each with its route, its view and its options (its data
     * capabilities), so that a capability can be shown through the page designed for it
     * @return array of ['route' => 'books/{id}', 'view' => 'Bookshelf/book', 'options' => [...]]
     */
    public static function pages()
    {
        return self::$_pages;
    }

    /**
     * A request answered by a web-only capability (2.21.0, Caligrafy\Action): for what Route::page and Route::form
     * cannot say, such as a sign-in between two sites, a gate or a payment page. The capability is declared
     * #[Capability(..., webOnly: true)] and may return a Caligrafy\Web.
     *   Route::action('/connect', 'cloud_connect');
     *   Route::action('/unlock/{name}', 'unlock_app', ['method' => 'POST']);
     * Options: 'method' ('GET' by default, 'POST', 'PUT', 'DELETE' or a list), 'signedIn', 'level', 'comeBack',
     * 'visitorsOnly' (as Route::page), 'back', 'error' and 'signIn' (as Route::form, for a refusal it does not answer)
     */
    public static function action($route, $capability, array $options = array())
    {
        foreach ((array) ($options['method'] ?? 'GET') as $method) {
            $method = strtolower((string) $method);
            if (!in_array($method, array('get', 'post', 'put', 'delete'), true)) {
                throw new \InvalidArgumentException("Route::action: unknown method '$method'");
            }
            self::$method($route, function () use ($capability, $options) { Action::handle($capability, $options); });
        }
    }

    /**
     * The data routes of the Watson bot apps (2.21.0): the addresses public/<app> of a bot calls
     */
    public static function bots()
    {
        self::post('/__bots__/{appName}/communicate', 'Caligrafy\\Controllers\\WatsonController@communicate');
        self::post('/__bots__/{appName}/{appId}', 'Caligrafy\\Controllers\\WatsonController@connect');
        self::delete('/__bots__/{appName}', 'Caligrafy\\Controllers\\WatsonController@end');
    }

    /**
     * Exposes every capability under a prefix: GET {prefix} lists what the caller may call (with the input schemas),
     * POST {prefix}/{name} calls one. The JS client of the Vue apps and the SPA (php caligrafer.php client) uses it.
     * @param string $prefix the uri prefix
    */
    public static function capabilities($prefix = '/capabilities')
    {
        $prefix = '/' . trim((string) $prefix, '/');
        self::get($prefix, function () { Rest::listing(); });
        self::post($prefix . '/{__capability}', function () { Rest::respond((string) (currentBind()['__capability'] ?? '')); });
        // a read-only capability may also be called with a GET (2.26.0): its inputs in the query string, and a public
        // one declared with cache can then be kept by shared caches; a GET of one that changes data answers 405
        self::get($prefix . '/{__capability}', function () { Rest::respond((string) (currentBind()['__capability'] ?? '')); });
    }

    /**
     * The two pages notification emails link to (2.15.0, Notify): /notify/confirm/{token} confirms an address,
     * /notify/unsubscribe turns the user's emails off from a signed link, also as the one-click POST of mail providers
     * (List-Unsubscribe-Post: the signature replaces the CSRF token). Each answers a short page
    */
    public static function notifications()
    {
        self::get('/notify/confirm/{__token}', function () {
            $ok = Notify::confirm((string) (currentBind()['__token'] ?? '')) !== null;
            Notify::page($ok ? 'Your email is confirmed' : 'This link no longer works', $ok ? 'Notifications will come to this address.' : 'It was used already or it expired: ask for a new one from the app.', $ok ? 200 : 404);
        });
        $unsubscribe = function () {
            $ok = Notify::unsubscribeEmail((string) ($_REQUEST['u'] ?? ''), (string) ($_REQUEST['s'] ?? ''));
            Notify::page($ok ? 'You are unsubscribed' : 'This link is not valid', $ok ? 'No more notification emails. Turn them on again from the app.' : 'Use the link of the latest email.', $ok ? 200 : 400);
        };
        self::get('/notify/unsubscribe', $unsubscribe);
        self::post('/notify/unsubscribe', $unsubscribe);
    }

    /**
     * Snap Cards and the assistant (2.23.0, Caligrafy\Snap): every capability of the app as a card, and an assistant
     * that answers with them, in one line of web.php:
     *   Route::snap();
     *   Route::snap(['assistant' => '/help', 'cards' => '/cards']);
     * It declares, for the signed-in person:
     *   /assistant              Home (what needs you, insights, things to browse, shortcuts) and the task space
     *   /assistant/ask          what they typed, said, attached or clicked (snap_ask)
     *   /assistant/noticed      what the assistant noticed, and their routines (a settings page)
     *   /snap                   every card they may use (a gallery), /snap/c/{capability} one card at its own address
     *   /snap/run, /snap/call/  a card sent (snap_run), and the snap_* capabilities the pages call
     * The tables come with php caligrafer.php platform install; card hints are in application/config/snap.php; the
     * assistant uses Claude when ANTHROPIC_API_KEY is set (else it answers from the cards' names, without a model).
     * Changes only ever run from a Confirm the person clicks (Caligrafy\Snap\Consent).
     * @param array $options 'assistant' (the path of the assistant, '/assistant'), 'cards' (the path of the cards, '/snap')
    */
    public static function snap(array $options = array())
    {
        $assistant = '/' . trim((string) ($options['assistant'] ?? '/assistant'), '/');
        $cards = '/' . trim((string) ($options['cards'] ?? '/snap'), '/');
        \Caligrafy\Snap\Cards::$path = $cards;
        $views = '../../framework/views/snap/';
        $with = array('snap' => array('assistant' => ltrim($assistant, '/'), 'cards' => ltrim($cards, '/')));
        // without its tables, a page that says what to do instead of an error
        $installed = function () {
            if (\Caligrafy\Snap\Conversation::installed()) {
                return true;
            }
            http_response_code(503);
            echo '<!doctype html><meta charset="utf-8"><title>Snap is not installed</title><body style="font-family:system-ui;max-width:560px;margin:80px auto;padding:0 16px">'
                . '<h1>Snap is almost ready</h1><p>Its tables are missing. Run <code>php caligrafer.php platform install</code> (or <code>php caligrafer.php snap</code>), then reload this page.</p>';
            return false;
        };
        $page = function ($view, array $page) use ($installed) {
            return function () use ($view, $page, $installed) { if ($installed()) (new PageController())->render($view, $page); };
        };
        self::get($cards, $page($views . 'gallery', array('data' => array('cards' => 'snap_catalog'), 'with' => $with)));
        self::get($cards . '/c/{capability}', $page($views . 'card', array('query' => array('in'), 'data' => array('snapcard' => 'snap_open'), 'with' => $with)));
        self::action($cards . '/run', 'snap_run', array('method' => 'POST'));
        // the snap_* capabilities the pages call (and only them), as the signed-in person
        self::post($cards . '/call/{__snap}', function () {
            $name = (string) (currentBind()['__snap'] ?? '');
            if (!preg_match('/^snap_[a-z_]{1,58}$/', $name)) {
                http_response_code(404);
                return;
            }
            Rest::respond($name);
        });
        self::get($assistant, $page($views . 'shell', array('signedIn' => true, 'comeBack' => true, 'data' => array('snaphome' => 'snap_home'), 'with' => $with)));
        self::action($assistant . '/ask', 'snap_ask', array('method' => 'POST'));
        self::get($assistant . '/noticed', $page($views . 'noticed', array('signedIn' => true, 'comeBack' => true, 'data' => array('noticed' => 'snap_noticed'), 'with' => $with)));
    }

    /**
     * Exposes the capabilities to AI agents over MCP (Streamable HTTP) at a uri: Route::mcp('/mcp')
     * Agents authenticate with a personal access token and see the capabilities its scopes allow.
     * 2.43.0: it speaks MCP 2026-07-28 (stateless) and the older versions, and shows each answer's Snap card in the
     * chats that can (MCP Apps: Claude, ChatGPT, VS Code), in the look of the agent. Route::mcp('/mcp', ['cards' => false])
     * turns the cards off; a capability with card: false has none.
     * 2.43.0: in an application with accounts, agents also connect with the person's own sign-in and an Allow (OAuth
     * with PKCE, Mcp\OAuth: /.well-known/oauth-protected-resource, /.well-known/oauth-authorization-server, /oauth/...),
     * the way Claude and ChatGPT connect; personal access tokens keep working. 'oauth' => false leaves it out.
     * @param string $route the uri of the MCP endpoint
     * @param array $options 'cards' => false: no cards in the chat; 'oauth' => false: tokens only, or ['scopes' =>
     *        ['*'], 'days' => 90, 'prefix' => '/oauth', 'view' => null] (what an agent may do, how long it stays connected)
    */
    public static function mcp($route = '/mcp', array $options = array())
    {
        self::$_mcp[] = parsePath(sanitizePath($route));
        $oauth = $options['oauth'] ?? true;
        if ($oauth !== false) {
            Mcp\OAuth::register($route, $oauth === true ? array() : $oauth);
        }
        $options['route'] = $route;
        self::post($route, function () use ($options) { Mcp\Http::respond($options); });
        self::get($route, function () { Mcp\Http::methodNotAllowed(); });
        self::delete($route, function () { Mcp\Http::methodNotAllowed(); });
    }

    /**
     * A form without a controller (2.19.0, Caligrafy\Form): the form's POST calls a capability, then redirects
     *   Route::page('/books/new', 'Books/new');
     *   Route::form('/books', 'create_book', ['success' => '/books/{id}', 'flash' => 'Book added']);
     *   Route::form('/books/{id}', 'update_book', ['method' => 'PUT', 'success' => '/books/{id}']);
     * GET stays a Route::page. Options: 'method' (POST, PUT or DELETE, or a list; default POST), 'success' (a path with
     * {placeholders} from the result and the route, or a callable($result) returning one; default back), 'flash' (a
     * message for flash('success'), or [key => message]), 'back' (where invalid input goes; default the Referer of this
     * site), 'error' (the message for flash('error') instead of the capability's), 'signIn' (default /login);
     * 2.20.0: 'visitorsOnly' (a path: signed-in people are sent there), 'same' ([field => [other field, message]]),
     * 'accepted' ([field => message]: a box that must be ticked), 'inputs' (values only the server sets: an array or a
     * callable($input)), 'signsIn' (the field of the answer that holds the id of the person to sign in), 'signsInWith'
     * (how: 'password' by default, what AuthRoutes::signedInBy() answers).
     * 'success' may be a full address, or a callable returning one (a payment page).
     * Invalid input goes back with errors($field), old($field) and flash('error') for the next page. JSON requests get
     * the REST answer.
     */
    public static function form($route, $capability, array $options = array())
    {
        foreach ((array) ($options['method'] ?? 'POST') as $method) {
            $method = strtolower((string) $method);
            if (!in_array($method, array('post', 'put', 'delete'), true)) {
                throw new \InvalidArgumentException("Route::form: the method is POST, PUT or DELETE, not '$method' (pages are Route::page)");
            }
            self::$method($route, function () use ($capability, $options) { Form::handle($capability, $options); });
        }
    }

    /**
     * The sign-in pages without a controller (2.19.0, Caligrafy\AuthRoutes): /login, /logout, /register,
     * /notAuthorized and, with 'passkeys' => true, the passkey endpoints. Needs Auth::authentication(...) before it.
     *   Route::auth(['home' => '/books']);
     * Options: prefix, home ('/'), logout ('/'), register (true, false or the capability), attempts (5), lock (900
     * seconds), views, passkeys (false), identifier ('username', or the users column people sign in with: 'email'),
     * signInAfterRegister (false: true signs the new account in and goes 'home'). See AuthRoutes.
     */
    public static function auth(array $options = array())
    {
        return AuthRoutes::register($options);
    }

    /**
     * Phone and tablet apps (2.27.0, Caligrafy\Mobile): the app made by php caligrafer.php mobile <name> signs its user in
     * through the site's own sign-in page and calls the capabilities with that user's token. After Route::auth():
     *   Route::mobile(['scheme' => 'com.example.books']);
     * Declares /mobile/authorize (GET, POST), /mobile/token, /mobile/session and /mobile/signout, and CORS for the app.
     * Options: scheme (required: the app id of capacitor.config.json, or a list), scopes (['*']), days (90), prefix
     * ('/mobile'), origins (more origins allowed to call with a token), name (the app's name on the consent page),
     * view (2.31.0: the consent page in the site's own look, a view of application/views such as 'Auth/mobile'; it
     * keeps the form of framework/views/mobile/authorize, G188)
     * An app without accounts (no Auth::authentication, 2.27.2): only the CORS of its apps, so they call the public
     * capabilities; no sign-in addresses
     */
    public static function mobile(array $options = array())
    {
        return Mobile::register($options, Auth::active());
    }

    /**
     * Events another service posts (2.19.0, Caligrafy\Webhook): POST only, no CSRF token, the signature checked
     *   Route::webhook('/stripe/events', 'record_payment', ['verify' => 'stripe', 'secret_env' => 'STRIPE_WEBHOOK_SECRET']);
     *   Route::webhook('/hooks/github', 'record_push', ['verify' => fn ($raw, $headers) => hash_equals(...)]);
     * The capability gets ['event' => the decoded JSON body] as the system (Context::system('webhook', $path)).
     */
    public static function webhook($route, $capability, array $options = array())
    {
        $verify = $options['verify'] ?? null;
        if ($verify !== 'stripe' && !(is_callable($verify) && !is_string($verify))) {
            throw new \InvalidArgumentException("Route::webhook('$route'): 'verify' is required: 'stripe' or a function (\$rawBody, \$headers): bool");
        }
        self::$_webhooks[] = parsePath(sanitizePath($route));
        self::post($route, function () use ($route, $capability, $options) { Webhook::handle($route, $capability, $options); });
    }

    /**
     * A read-only capability's result as a file (2.19.0, Caligrafy\Download): GET
     *   Route::download('/books.csv', 'list_books', ['as' => 'csv', 'filename' => 'books.csv']);
     *   Route::download('/photos.zip', 'list_photo_files', ['as' => 'zip', 'root' => 'public/uploads/photos']);  // 2.22.0
     * Options: 'as' (csv, json or zip: the files the capability lists, under 'root', default public/uploads), 'columns' (2.19.5: the header row, written even with no row), 'filename' (a name or a
     * callable($result, $input)), 'bom' (bool), 'formulas' (keep
     * cells that start with = + - @ as they are), 'signIn'. Refusals as Route::page; inputs to fix answer 422 (2.19.5).
     */
    public static function download($route, $capability, array $options = array())
    {
        Download::format($options);   // an unknown format is refused when web.php runs
        Download::columns($options);  // and 'columns' that is not a list of names (2.19.5)
        self::get($route, function () use ($capability, $options) { Download::handle($capability, $options); });
    }

    /**
     * A GET that sends the visitor elsewhere (2.19.0): no closure, no controller
     *   Route::redirect('/', '/books');
     *   Route::redirect('/old/books/{id}', '/books/{id}', 301);
     * {name} in $to takes the route variable of $from (url-encoded). $to is a path of this site or a full http(s) address.
     * @param int $status 301, 302 (default), 303, 307 or 308
     * @param array $options 'keepQuery' (2.20.0, true: the query string of the request goes along)
     */
    public static function redirect($from, $to, $status = 302, array $options = array())
    {
        $status = (int) $status;
        if (!in_array($status, array(301, 302, 303, 307, 308), true)) {
            throw new \InvalidArgumentException("Route::redirect('$from'): the status is 301, 302, 303, 307 or 308, not $status");
        }
        if (!is_string($to) || trim($to) === '') {
            throw new \InvalidArgumentException("Route::redirect('$from'): where to send the visitor is a path or an address");
        }
        self::get($from, function () use ($from, $to, $status, $options) {
            // the route variables only: the query string never fills a placeholder
            $variables = self::$_request !== null ? bindRouteToVar(sanitizePath($from), self::$_request->uri) : array();
            if (!headers_sent()) {
                http_response_code($status);
            }
            $target = self::redirectTarget($to, $variables);
            redirect(empty($options['keepQuery']) ? $target : self::withQuery($target, $_GET));
        });
    }

    /**
     * An address with a query string added (2.20.0, 'keepQuery'); the server's rewrite adds 'uri', which never goes along
     */
    public static function withQuery($target, array $query)
    {
        unset($query['uri']);
        if (!$query) {
            return $target;
        }
        $fragment = '';
        if (($hash = strpos($target, '#')) !== false) {
            $fragment = substr($target, $hash);
            $target = substr($target, 0, $hash);
        }
        return $target . (strpos($target, '?') === false ? '?' : '&') . http_build_query($query) . $fragment;
    }

    /**
     * Where a Route::redirect sends: $to with its {placeholders} filled from the route variables (url-encoded)
     */
    public static function redirectTarget($to, array $variables = array())
    {
        return Form::fill((string) $to, $variables, true);
    }

    /**
     * Whether a uri is the address of a Route::webhook (no CSRF token: its signature is checked)
     */
    public static function isWebhook($uri)
    {
        $components = parsePath(sanitizePath((string) $uri));
        foreach (self::$_webhooks as $webhook) {
            if (self::pathMatches($webhook, $components)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a uri is an MCP endpoint (Route::mcp): Request skips the session CSRF check for its POST, since
     * Mcp\Http answers 401 to a request without a personal access token and never uses the session (2.19.1)
     */
    public static function isMcp($uri)
    {
        $components = parsePath(sanitizePath((string) $uri));
        foreach (self::$_mcp as $mcp) {
            if (self::pathMatches($mcp, $components)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The routes declared so far: [['method' => 'GET', 'route' => 'books/{id}'], ...]
     */
    public static function routes()
    {
        $routes = array();
        foreach (self::$_routes as $key => $route) {
            $routes[] = array('method' => self::$_httpMethods[$key], 'route' => $route);
        }
        return $routes;
    }

    /**
     * Forgets every route (tests)
     */
    public static function reset()
    {
        self::$_httpMethods = self::$_routes = self::$_routesComponents = self::$_methods = self::$_webhooks = self::$_mcp = self::$_pages = array();
        AuthRoutes::$signUp = null;
        Mobile::$options = null;
        Mcp\OAuth::$options = null;
        Mcp\OAuth::$resources = array();
    }

    /**
     * The closure (or Controller@action) of a declared route, without a request (tests): Route::handler('POST', '/books')
     */
    public static function handler($method, $route)
    {
        $route = sanitizePath($route);
        foreach (self::$_routes as $key => $declared) {
            if ($declared === $route && self::$_httpMethods[$key] === strtoupper($method)) {
                return self::$_methods[$key];
            }
        }
        return null;
    }

    /**
     * Private mthod that sets the routes at runtime
     * @param string $route defines the uri
     * @param object $method defines the method to be used, it could be a String or a callback function
    */
    private static function set($route, $method = null)
    {
        $route = sanitizePath($route);
        $routeWithNoParameters = explode('?', $route)?? array();
        $route = $routeWithNoParameters? $routeWithNoParameters[0] : $route;
        self::$_routes[] = $route;
        self::$_routesComponents[] = parsePath($route);
        self::$_methods[] = $method?? '';
    }

}