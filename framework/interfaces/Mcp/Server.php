<?php
/**
 * Server.php
 * Model Context Protocol server: AI agents use the capabilities as tools, and see their Snap cards in the chat
 * @copyright 2026
 *
*/

namespace Caligrafy\Mcp;

use Caligrafy\Capabilities;
use Caligrafy\Context;
use Caligrafy\Framework;
use Caligrafy\ServiceError;
use Caligrafy\Snap\Cards;
use Caligrafy\Snap\Designer;

/**
 * Class Server
 * JSON-RPC 2.0 messages of MCP, independent of the transport (Http for Streamable HTTP, caligrafer mcp for stdio).
 *
 * Two eras on the same endpoint (2.43.0):
 * - 2026-07-28, stateless: every request carries its protocol version and the client's capabilities in
 *   params._meta ("io.modelcontextprotocol/protocolVersion", "io.modelcontextprotocol/clientCapabilities"); over HTTP
 *   the MCP-Protocol-Version, Mcp-Method and Mcp-Name headers must say the same. Methods: server/discover, tools/list,
 *   tools/call, resources/list, resources/read. Results carry resultType and the server's name; lists carry cache hints.
 * - 2025-11-25 and older: initialize, ping, tools/list, tools/call, resources/list, resources/read.
 * A request with the version in its _meta is answered in the new era; any other request in the old one.
 *
 * The tools are the capabilities the context may call, with their input schema and the hints agents use to decide
 * when to ask the user first (readOnlyHint, destructiveHint). A tool call goes through Capabilities::call(): the same
 * permission checks, validation and audit as every other channel. A refused call (invalid input, forbidden...) is a
 * tool result with isError, so the agent can read the reason and correct itself; protocol errors are JSON-RPC errors.
 *
 * Cards in the chat (MCP Apps, io.modelcontextprotocol/ui): each tool names the card view (ui://caligrafy/card), one
 * HTML page that draws the Snap card of the answer (in the tool result's _meta, "caligrafy/card") with the colors,
 * fonts and light or dark theme of the agent it runs in. A refused input comes back as the Ask card of the same
 * capability, so the person can fill it in the chat. Hosts without MCP Apps ignore it and read the text as before.
 * Off for an endpoint with Route::mcp('/mcp', ['cards' => false]), for one capability with card: false.
 */
class Server
{
    /** the versions this server answers, newest first */
    const PROTOCOL_VERSIONS = array('2026-07-28', '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05');

    /** the stateless versions (per-request _meta, no initialize) */
    const STATELESS_VERSIONS = array('2026-07-28');

    const PARSE_ERROR = -32700;
    const INVALID_REQUEST = -32600;
    const METHOD_NOT_FOUND = -32601;
    const INVALID_PARAMS = -32602;
    const INTERNAL_ERROR = -32603;
    const RESOURCE_NOT_FOUND = -32002;   // before 2026-07-28 (since then: INVALID_PARAMS)
    const HEADER_MISMATCH = -32020;
    const UNSUPPORTED_VERSION = -32022;

    const META_VERSION = 'io.modelcontextprotocol/protocolVersion';
    const META_CLIENT_CAPABILITIES = 'io.modelcontextprotocol/clientCapabilities';
    const META_SERVER_INFO = 'io.modelcontextprotocol/serverInfo';

    /** MCP Apps */
    const UI_EXTENSION = 'io.modelcontextprotocol/ui';
    const UI_MIME = 'text/html;profile=mcp-app';
    const CARD_URI = 'ui://caligrafy/card';
    const CARD_META = 'caligrafy/card';
    /** the tool the card view calls to open the Ask card of a capability (Change, Add): only the view sees it */
    const CARD_TOOL = 'caligrafy_card';

    /** @var Context */
    protected $context;

    /** @var string */
    protected $name;

    /** @var bool */
    protected $cards;

    /** @var int the HTTP status of the last answer (Http sends it) */
    public $status = 200;

    /**
     * @param array $options 'cards' => false: no card view (MCP Apps)
     */
    public function __construct(Context $context, $name = null, array $options = array())
    {
        $this->context = $context;
        $this->name = $name ?? (defined('APP_NAME') && APP_NAME ? APP_NAME : 'caligrafy-app');
        $this->cards = ($options['cards'] ?? true) !== false;
    }

    /**
     * Handles one message (a JSON string)
     * @param array|null $headers the HTTP request headers (names in lowercase), null for stdio
     * @return array|null the response, or null for a notification
     */
    public function handleJson($json, ?array $headers = null)
    {
        $this->status = 200;
        $message = json_decode((string) $json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->status = 400;
            return self::error(null, self::PARSE_ERROR, 'Parse error: ' . json_last_error_msg());
        }
        return $this->handle($message, $headers);
    }

    /**
     * Handles one decoded message
     * @param array|null $headers the HTTP request headers (names in lowercase), null for stdio
     * @return array|null the response, or null for a notification
     */
    public function handle($message, ?array $headers = null)
    {
        $this->status = 200;
        if (!is_array($message) || array_is_list($message) || ($message['jsonrpc'] ?? null) !== '2.0' || !is_string($message['method'] ?? null)) {
            $this->status = 400;
            return self::error(is_array($message) ? ($message['id'] ?? null) : null, self::INVALID_REQUEST, 'Invalid request: one JSON-RPC 2.0 message per request (batches are not supported)');
        }
        $isNotification = !array_key_exists('id', $message);
        $id = $message['id'] ?? null;
        $method = $message['method'];
        $params = $message['params'] ?? array();
        if (!is_array($params)) {
            return $isNotification ? null : $this->fail($id, 400, self::INVALID_PARAMS, 'params must be an object');
        }
        if ($isNotification) {
            return null;
        }
        $meta = is_array($params['_meta'] ?? null) ? $params['_meta'] : array();
        try {
            if (array_key_exists(self::META_VERSION, $meta) || $method === 'server/discover') {
                return $this->stateless($id, $method, $params, $meta, $headers);
            }
            return $this->legacy($id, $method, $params);
        } catch (\Throwable $e) {
            $debug = defined('APP_DEBUG') && in_array(strtolower((string) APP_DEBUG), array('true', '1'), true);
            return $this->fail($id, 500, self::INTERNAL_ERROR, $debug ? 'Internal error: ' . $e->getMessage() : 'Internal error');
        }
    }

    // 2025-11-25 and older: initialize first, then the methods
    protected function legacy($id, $method, array $params)
    {
        switch ($method) {
            case 'initialize':
                return self::result($id, $this->initialize($params));
            case 'ping':
                return self::result($id, new \stdClass());
            case 'tools/list':
                return self::result($id, array('tools' => $this->tools(true)));
            case 'tools/call':
                return $this->callTool($id, $params, false);
            case 'resources/list':
                return self::result($id, array('resources' => $this->resources()));
            case 'resources/read':
                return $this->readResource($id, $params, false);
            default:
                return $this->fail($id, 200, self::METHOD_NOT_FOUND, "Method not found: $method");
        }
    }

    // 2026-07-28: each request says its version and the client's capabilities; the headers must agree with the body
    protected function stateless($id, $method, array $params, array $meta, ?array $headers)
    {
        $version = $meta[self::META_VERSION] ?? null;
        if (!is_string($version) || $version === '') {
            return $this->fail($id, 400, self::INVALID_PARAMS, 'Missing _meta "' . self::META_VERSION . '"');
        }
        if (!in_array($version, self::STATELESS_VERSIONS, true)) {
            return $this->fail($id, 400, self::UNSUPPORTED_VERSION, 'Unsupported protocol version',
                array('supported' => self::PROTOCOL_VERSIONS, 'requested' => $version));
        }
        $capabilities = $meta[self::META_CLIENT_CAPABILITIES] ?? null;
        if (is_object($capabilities)) {
            $capabilities = json_decode(json_encode($capabilities), true) ?: array();
        }
        if (!is_array($capabilities)) {
            return $this->fail($id, 400, self::INVALID_PARAMS, 'Missing _meta "' . self::META_CLIENT_CAPABILITIES . '"');
        }
        if ($headers !== null && ($problem = self::headerProblem($headers, $version, $method, $params)) !== null) {
            return $this->fail($id, 400, self::HEADER_MISMATCH, $problem);
        }
        // cards only for a client that says it shows them
        $ui = isset($capabilities['extensions'][self::UI_EXTENSION]);
        switch ($method) {
            case 'server/discover':
                return $this->complete($id, array(
                    'supportedVersions' => self::PROTOCOL_VERSIONS,
                    'capabilities' => $this->capabilities(),
                    'instructions' => $this->instructions(),
                ), array('ttlMs' => 3600000, 'cacheScope' => 'public'));
            case 'tools/list':
                return $this->complete($id, array('tools' => $this->tools($ui)), array('ttlMs' => 300000, 'cacheScope' => 'private'));
            case 'tools/call':
                return $this->callTool($id, $params, true, $ui);
            case 'resources/list':
                return $this->complete($id, array('resources' => $this->resources()), array('ttlMs' => 3600000, 'cacheScope' => 'public'));
            case 'resources/read':
                return $this->readResource($id, $params, true);
            default:
                return $this->fail($id, 404, self::METHOD_NOT_FOUND, "Method not found: $method");
        }
    }

    /**
     * Why the HTTP headers of a 2026-07-28 request do not match its body, or null
     */
    public static function headerProblem(array $headers, $version, $method, array $params)
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        if (self::headerValue($headers['mcp-protocol-version'] ?? null) !== $version) {
            return 'The MCP-Protocol-Version header must be ' . $version;
        }
        if (self::headerValue($headers['mcp-method'] ?? null) !== $method) {
            return 'The Mcp-Method header must be ' . $method;
        }
        $name = array('tools/call' => 'name', 'resources/read' => 'uri', 'prompts/get' => 'name')[$method] ?? null;
        if ($name !== null && self::headerValue($headers['mcp-name'] ?? null) !== (string) ($params[$name] ?? '')) {
            return 'The Mcp-Name header must be the ' . $name . ' of the request';
        }
        return null;
    }

    // a header value, decoded from "=?base64?...?=" when it is sent that way (non-ASCII values)
    private static function headerValue($value)
    {
        if (is_array($value)) $value = $value[0] ?? null;
        if (!is_string($value)) return null;
        if (preg_match('/^=\?base64\?([A-Za-z0-9+\/=]*)\?=$/', $value, $m)) {
            $decoded = base64_decode($m[1], true);
            return $decoded === false ? null : $decoded;
        }
        return trim($value);
    }

    /**
     * The tools of this context
     * @param bool $cards whether to name the card view of each tool (MCP Apps)
     */
    public function tools($cards = true)
    {
        $tools = array();
        foreach (Capabilities::available($this->context) as $name => $entry) {
            $capability = $entry['capability'];
            if (!$capability->mcp) continue;   // for browsers only (the notify_* capabilities)
            $tool = array(
                'name' => $name,
                'title' => ucfirst(str_replace('_', ' ', $name)),
                'description' => $capability->description,
                'inputSchema' => Capabilities::schema($name),
                'annotations' => array(
                    'readOnlyHint' => $capability->readOnly,
                    'destructiveHint' => !$capability->readOnly && $capability->destructive,
                    'openWorldHint' => false,
                ),
            );
            if ($cards && $this->hasCard($name, $capability)) {
                $tool['_meta'] = array('ui' => array('resourceUri' => self::CARD_URI));
            }
            $tools[] = $tool;
        }
        if ($cards && $this->cards) {
            $tools[] = array(
                'name' => self::CARD_TOOL,
                'title' => 'Card',
                'description' => 'The form of one of the other tools, to fill in the chat (used by the card view).',
                'inputSchema' => array('type' => 'object', 'properties' => array(
                    'capability' => array('type' => 'string', 'description' => 'The tool whose form to show'),
                    'values' => array('type' => 'object', 'description' => 'Values to start from, such as the id of a record to change'),
                ), 'required' => array('capability')),
                'annotations' => array('readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false),
                '_meta' => array('ui' => array('resourceUri' => self::CARD_URI, 'visibility' => array('app'))),
            );
        }
        return $tools;
    }

    // a capability shows its card in the chat unless the endpoint or the capability says no
    protected function hasCard($name, $capability)
    {
        return $this->cards && $capability->card && !$capability->webOnly && !preg_match(Cards::HIDDEN, $name);
    }

    protected function capabilities()
    {
        $capabilities = array('tools' => array('listChanged' => false), 'resources' => array('listChanged' => false));
        if ($this->cards) {
            $capabilities['extensions'] = array(self::UI_EXTENSION => array('mimeTypes' => array(self::UI_MIME)));
        }
        return $capabilities;
    }

    protected function instructions()
    {
        return 'Tools are the capabilities of this application that your token allows. Tools marked destructive delete or overwrite data: confirm with the user first.';
    }

    protected function initialize(array $params)
    {
        $requested = (string) ($params['protocolVersion'] ?? '');
        $legacy = array_values(array_diff(self::PROTOCOL_VERSIONS, self::STATELESS_VERSIONS));
        return array(
            'protocolVersion' => in_array($requested, $legacy, true) ? $requested : $legacy[0],
            'capabilities' => $this->capabilities(),
            'serverInfo' => array('name' => $this->name, 'title' => $this->name, 'version' => Framework::VERSION),
            'instructions' => $this->instructions(),
        );
    }

    /**
     * The resources: the card view, when cards are on
     */
    public function resources()
    {
        if (!$this->cards) {
            return array();
        }
        return array(array('uri' => self::CARD_URI, 'name' => 'card', 'title' => 'Card',
            'description' => 'Draws the card of a tool result in the chat', 'mimeType' => self::UI_MIME));
    }

    protected function readResource($id, array $params, $stateless)
    {
        $uri = $params['uri'] ?? null;
        if (!$this->cards || $uri !== self::CARD_URI) {
            return $stateless ? $this->fail($id, 400, self::INVALID_PARAMS, 'Resource not found', array('uri' => $uri))
                : $this->fail($id, 200, self::RESOURCE_NOT_FOUND, 'Resource not found', array('uri' => $uri));
        }
        $result = array('contents' => array(array(
            'uri' => self::CARD_URI,
            'mimeType' => self::UI_MIME,
            'text' => self::cardView(),
            // nothing outside the page: no connections, no scripts or styles from elsewhere (the host's defaults)
            '_meta' => array('ui' => array('csp' => array('connectDomains' => array(), 'resourceDomains' => array()), 'prefersBorder' => false)),
        )));
        return $stateless ? $this->complete($id, $result, array('ttlMs' => 3600000, 'cacheScope' => 'public')) : self::result($id, $result);
    }

    /**
     * The HTML of the card view (framework/views/mcp/card.html)
     */
    public static function cardView()
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/views/mcp/card.html');
    }

    protected function callTool($id, array $params, $stateless, $ui = true)
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? array();
        if (!is_string($name) || !is_array($arguments)) {
            return $this->fail($id, $stateless ? 400 : 200, self::INVALID_PARAMS, 'tools/call needs a name and an arguments object');
        }
        if ($name === self::CARD_TOOL && $this->cards) {
            return $this->cardTool($id, $arguments, $stateless);
        }
        $available = Capabilities::available($this->context);
        if (Capabilities::get($name) === null || !Capabilities::get($name)['capability']->mcp || (!isset($available[$name]) && $this->context->authenticated())) {
            // an unknown tool, or one this token may not see: the same answer, so tools/call reveals nothing more than tools/list
            return $this->fail($id, $stateless ? 400 : 200, self::INVALID_PARAMS, "Unknown tool: $name");
        }
        $withCard = $ui && isset($available[$name]) && $this->hasCard($name, $available[$name]['capability']);
        try {
            $data = Capabilities::call($name, $arguments, $this->context);
            $structured = is_array($data) && !array_is_list($data) ? $data : array('result' => $data);
            $result = array(
                'content' => array(array('type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))),
                'structuredContent' => (object) $structured,
                'isError' => false,
            );
            if ($withCard && ($card = $this->card(function () use ($name, $data, $arguments) { return Cards::show($name, $data, $arguments, $this->context); })) !== null) {
                $result['_meta'] = array(self::CARD_META => $card);
            }
        } catch (ServiceError $e) {
            $result = array(
                'content' => array(array('type' => 'text', 'text' => json_encode($e->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))),
                'isError' => true,
            );
            // invalid input: the Ask card of the same capability, with the messages under their fields
            if ($withCard && $e->kind === 'invalid'
                && ($card = $this->card(function () use ($name, $arguments, $e) { return Cards::ask($name, $this->context, self::plainValues($arguments), (array) $e->fields, $e->getMessage(), true); })) !== null) {
                $result['_meta'] = array(self::CARD_META => $card);
            }
        }
        return $stateless ? $this->complete($id, $result) : self::result($id, $result);
    }

    // caligrafy_card: the Ask card of a capability this token may call, for Change and Add in the card view
    protected function cardTool($id, array $arguments, $stateless)
    {
        $name = (string) ($arguments['capability'] ?? '');
        $available = Capabilities::available($this->context);
        if (!isset($available[$name]) || !$available[$name]['capability']->mcp || !$this->hasCard($name, $available[$name]['capability'])) {
            return $this->fail($id, $stateless ? 400 : 200, self::INVALID_PARAMS, "Unknown tool: $name");
        }
        $values = self::plainValues(is_array($arguments['values'] ?? null) ? $arguments['values'] : array());
        $card = $this->card(function () use ($name, $values) { return Cards::ask($name, $this->context, $values, array(), null, true); });
        $result = array(
            'content' => array(array('type' => 'text', 'text' => $card ? ($card['title'] . ': ' . ($card['glance'] ?? '')) : $name)),
            'isError' => $card === null,
        );
        if ($card !== null) {
            $result['structuredContent'] = (object) array('capability' => $name);
            $result['_meta'] = array(self::CARD_META => $card);
        }
        return $stateless ? $this->complete($id, $result) : self::result($id, $result);
    }

    // a card's structure only, designed by rules (never the model while answering a tool): the agent gives it its look
    protected function card(callable $build)
    {
        $structure = Cards::$structureOnly;
        $model = Designer::$model;
        Cards::$structureOnly = true;
        Designer::$model = false;
        try {
            $card = $build();
            return is_array($card) ? $card : null;
        } catch (\Throwable $e) {
            return null;   // no card: the text answer stands
        } finally {
            Cards::$structureOnly = $structure;
            Designer::$model = $model;
        }
    }

    // the scalar values of a tool's arguments (what a card prefills)
    private static function plainValues(array $values)
    {
        return array_filter($values, function ($v) { return is_scalar($v) || $v === null; });
    }

    // a 2026-07-28 result: resultType, the server's name, and the cache hints of lists and reads
    protected function complete($id, array $result, array $cache = array())
    {
        $result = array('resultType' => 'complete') + $result + $cache;
        $result['_meta'] = array_merge($result['_meta'] ?? array(),
            array(self::META_SERVER_INFO => array('name' => $this->name, 'version' => Framework::VERSION)));
        return self::result($id, $result);
    }

    protected function fail($id, $status, $code, $message, $data = null)
    {
        $this->status = $status;
        return self::error($id, $code, $message, $data);
    }

    /**
     * A JSON-RPC 2.0 answer.
     *
     * @param mixed $id the id of the request
     * @param mixed $result
     * @return array
     */
    public static function result($id, $result)
    {
        return array('jsonrpc' => '2.0', 'id' => $id, 'result' => $result);
    }

    /**
     * A JSON-RPC 2.0 error.
     *
     * @param mixed $id the id of the request, or null
     * @param int $code -32700 parse error, -32600 invalid request, -32601 unknown method, -32602 invalid params,
     *                  -32603 internal error, -32002 resource not found (before 2026-07-28), -32020 headers that differ
     *                  from the body, -32022 unsupported protocol version
     * @param string $message
     * @param mixed $data data of the error (2.43.0: -32022 gives supported and requested), left out when null
     * @return array
     */
    public static function error($id, $code, $message, $data = null)
    {
        $error = array('code' => $code, 'message' => $message);
        if ($data !== null) {
            $error['data'] = $data;
        }
        return array('jsonrpc' => '2.0', 'id' => $id, 'error' => $error);
    }
}
