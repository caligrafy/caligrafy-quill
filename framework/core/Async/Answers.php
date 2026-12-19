<?php
/**
 * Answers.php
 * Finished public answers kept in memory by the async server (2.38.0, experimental)
 * @copyright 2026
 *
*/

namespace Caligrafy\Async;

use Workerman\Connection\AsyncTcpConnection;
use Workerman\Protocols\Http\Request;
use Workerman\Timer;

/**
 * Class Answers
 * With ASYNC=on, a page declared public for some seconds (Route::page(..., ['cache' => 30]), a capability with cache: 30)
 * is made by the web server, in a request of its own as always, and the finished answer is handed to the next visitors
 * from here. This process runs none of the application's code for it, so there is no value of one visitor it could show
 * to another. Three rules:
 *
 * 1. Who may get a kept answer: a GET with no cookie at all, no Authorization and no body. Everyone else, a signed-in
 *    person first, is answered by the web server.
 * 2. Which answer is kept: never a visitor's own. When the web server has marked an address public, this server asks for
 *    it again by itself, with nothing of any visitor (no IP address, browser, language or other header), and keeps that
 *    answer, only when it is a complete 200 marked Cache-Control: public, with no cookie, that varies by nothing else.
 * 3. For whom it was made: the key is the address exactly as it was sent, the site's host, http or https, whether JSON was
 *    asked for and whether the browser reads gzip. An address written any other way is another key.
 *
 * An answer is handed out for its max-age, then for as long again (10 seconds at most) while a fresh one is being made.
 */
class Answers
{
    const MAX_BODY = 1048576;         // one answer
    const MAX_TOTAL = 33554432;       // all of them, in each process
    const MAX_SEEN = 5000;
    const MAX_FETCHES = 4;

    /** Headers of a request that only the web server answers */
    const PERSONAL = array('cookie', 'authorization', 'proxy-authorization', 'content-length', 'transfer-encoding', 'content-type', 'range',
        'upgrade', 'expect', 'x-requested-with', 'x-csrf-token', 'x-api-key');

    /** Headers of the web server's answer that belong to its own connection */
    const OWN = array('connection', 'keep-alive', 'transfer-encoding', 'content-length', 'trailer', 'upgrade', 'age', 'via', 'proxy-connection');

    private static $on = false;
    private static $backend = null;
    private static $kept = array();       // key => [head, body, made at, fresh for, stale for]
    private static $size = 0;
    private static $seen = array();       // key => true: the web server marked this address public
    private static $fetching = array();

    public static function start($backend)
    {
        $cache = strtolower(trim((string) getenv('CACHE')));
        self::$backend = $backend;
        self::$on = $backend !== null && !in_array($cache, array('off', 'false', '0', 'no'), true);
    }

    /**
     * The key of a request a kept answer may serve, or null: the web server answers it
     */
    public static function key(Request $request)
    {
        return self::$on ? self::keyOf($request->method(), $request->uri(), $request->header() ?? array(), $request->protocolVersion()) : null;
    }

    /**
     * @param array $headers lower-case names
     */
    public static function keyOf($method, $uri, array $headers, $version = '1.1')
    {
        if ($method !== 'GET' || $version !== '1.1' || strlen($uri) > 2048 || !preg_match('#^/(?!/)[\x21-\x7e]*$#D', $uri) || strpos($uri, '#') !== false) {
            return null;
        }
        foreach (self::PERSONAL as $name) {
            if (isset($headers[$name])) {
                return null;
            }
        }
        if (isset($headers['cache-control']) || isset($headers['pragma'])) {
            return null;      // a visitor who reloads asks for a fresh page
        }
        $values = array();
        foreach (array('host', 'x-forwarded-proto', 'x-forwarded-host', 'x-forwarded-port') as $name) {
            $value = $headers[$name] ?? '';
            if (!is_string($value) || !preg_match('/^[A-Za-z0-9.:\[\]_-]{0,255}$/D', $value) || ($name === 'host' && $value === '')) {
                return null;
            }
            $values[] = $value;
        }
        $accept = explode(',', strtolower(preg_replace('/\s+/', '', (string) ($headers['accept'] ?? ''))));
        $json = in_array('application/json', $accept, true) && !in_array('text/html', $accept, true);   // Request::wantsJson()
        $gzip = preg_match('/(^|,)\s*gzip\s*(,|$|;\s*q=(1|0\.0*[1-9]))/i', (string) ($headers['accept-encoding'] ?? '')) === 1;
        return implode("\n", $values) . "\n" . ($json ? 'json' : 'any') . ($gzip ? '+gzip' : '') . "\n" . $uri;
    }

    /**
     * The kept answer for a key, ready to be sent as it is, or null
     */
    public static function get($key)
    {
        if (!isset(self::$kept[$key])) {
            return null;
        }
        list($head, $body, $made, $fresh, $stale) = self::$kept[$key];
        $age = time() - $made;
        if ($age >= $fresh) {
            if ($age >= $fresh + $stale) {
                self::drop($key);
                return null;
            }
            self::fetch($key);
        }
        return $head . 'Age: ' . max(0, $age) . "\r\n\r\n" . $body;
    }

    /**
     * The web server's answer to a visitor: never kept, but when it is marked public a second visitor of the same address
     * makes this server ask for a copy of its own (an address asked for once costs nothing more)
     */
    public static function answered($key, $head)
    {
        if (self::lifetime($head) === 0) {
            unset(self::$seen[$key]);
            return;
        }
        if (isset(self::$seen[$key])) {
            self::fetch($key);
            return;
        }
        if (count(self::$seen) >= self::MAX_SEEN) {
            self::$seen = array();
        }
        self::$seen[$key] = true;
    }

    /**
     * For how many seconds an answer may be shared, 0 when it may not
     * @param string $head the status line and the headers
     */
    public static function lifetime($head)
    {
        $lines = explode("\r\n", trim((string) $head));
        if (!preg_match('#^HTTP/1\.[01] 200( |$)#', array_shift($lines))) {
            return 0;
        }
        $control = '';
        foreach ($lines as $line) {
            list($name, $value) = explode(':', $line, 2) + array(1 => '');
            $name = strtolower(trim($name));
            if (in_array($name, array('set-cookie', 'set-cookie2', 'www-authenticate', 'content-range'), true)) {
                return 0;
            }
            if ($name === 'cache-control') {
                $control .= ',' . strtolower($value);
            } elseif ($name === 'vary') {
                foreach (explode(',', strtolower($value)) as $by) {
                    if (!in_array(trim($by), array('', 'cookie', 'authorization', 'accept-encoding'), true)) {
                        return 0;
                    }
                }
            }
        }
        $rules = array_map('trim', explode(',', $control));
        if (!in_array('public', $rules, true) || preg_match('/\b(private|no-store|no-cache|must-revalidate)\b/', $control)) {
            return 0;
        }
        return preg_match('/\bs-maxage=(\d+)/', $control, $m) || preg_match('/\bmax-age=(\d+)/', $control, $m) ? min(86400, (int) $m[1]) : 0;
    }

    /**
     * What this server sends to the web server for a copy of its own: the key's values and nothing else
     */
    public static function question($key)
    {
        list($host, $proto, $forwardedHost, $port, $kind, $uri) = explode("\n", $key, 6);
        return "GET $uri HTTP/1.1\r\nHost: $host\r\n" . ($proto !== '' ? "X-Forwarded-Proto: $proto\r\n" : '')
            . ($forwardedHost !== '' ? "X-Forwarded-Host: $forwardedHost\r\n" : '') . ($port !== '' ? "X-Forwarded-Port: $port\r\n" : '')
            . 'Accept: ' . (strpos($kind, 'json') === 0 ? 'application/json' : 'text/html') . "\r\n" . (strpos($kind, '+gzip') ? "Accept-Encoding: gzip\r\n" : '')
            . "User-Agent: Caligrafy\r\nCache-Control: no-cache\r\nConnection: close\r\n\r\n";     // made now, not taken from Apache's cache
    }

    /**
     * Keeps the web server's whole answer to question(), when it may be kept
     * @return bool
     */
    public static function keep($key, $raw)
    {
        self::drop($key);
        $end = strpos($raw, "\r\n\r\n");
        if ($end === false || ($fresh = self::lifetime(substr($raw, 0, $end))) === 0) {
            unset(self::$seen[$key]);
            return false;
        }
        $body = substr($raw, $end + 4);
        $length = null;
        $chunked = false;
        $lines = explode("\r\n", substr($raw, 0, $end));
        $head = "HTTP/1.1 200 OK\r\n";
        foreach (array_slice($lines, 1) as $line) {
            list($name, $value) = explode(':', $line, 2) + array(1 => '');
            $name = strtolower(trim($name));
            if ($name === 'content-length') {
                $length = (int) trim($value);
            } elseif ($name === 'transfer-encoding') {
                $chunked = strtolower(trim($value)) === 'chunked';
            }
            if (!in_array($name, self::OWN, true)) {
                $head .= $line . "\r\n";
            }
        }
        // only a complete answer: its declared length, or its last chunk
        $body = $chunked ? self::unchunk($body) : ($length === strlen($body) ? $body : null);
        if ($body === null || strlen($body) > self::MAX_BODY) {
            unset(self::$seen[$key]);
            return false;
        }
        $head .= 'Content-Length: ' . strlen($body) . "\r\nX-Caligrafy: kept\r\n";
        $size = strlen($key) + strlen($head) + strlen($body) + 500;
        while (self::$kept && self::$size + $size > self::MAX_TOTAL) {
            self::drop(array_key_first(self::$kept));       // the oldest
        }
        self::$kept[$key] = array($head, $body, time(), $fresh, min($fresh, 10), $size);
        self::$size += $size;
        return true;
    }

    // the body of a chunked answer, or null when its end is missing
    private static function unchunk($data)
    {
        $body = '';
        $at = 0;
        while (preg_match('/\G([0-9a-f]{1,8})[^\r\n]*\r\n/i', $data, $m, 0, $at)) {
            $size = hexdec($m[1]);
            $at += strlen($m[0]);
            if ($size === 0) {
                return $body;
            }
            if (strlen($data) < $at + $size + 2 || substr($data, $at + $size, 2) !== "\r\n") {
                return null;
            }
            $body .= substr($data, $at, $size);
            $at += $size + 2;
        }
        return null;
    }

    private static function drop($key)
    {
        if (isset(self::$kept[$key])) {
            self::$size -= self::$kept[$key][5];
            unset(self::$kept[$key]);
        }
    }

    /**
     * Asks the web server for a copy that belongs to no visitor, one at a time per address
     */
    private static function fetch($key)
    {
        if (isset(self::$fetching[$key]) || count(self::$fetching) >= self::MAX_FETCHES) {
            return;
        }
        self::$fetching[$key] = true;
        $raw = '';
        $remote = new AsyncTcpConnection('tcp://' . self::$backend);
        $timer = Timer::add(30, function () use ($remote, &$raw) { $raw = ''; $remote->destroy(); }, array(), false);
        $remote->onConnect = function ($remote) use ($key) { $remote->send(self::question($key)); };
        $remote->onMessage = function ($remote, $data) use (&$raw) {
            $raw .= $data;
            if (strlen($raw) > self::MAX_BODY * 1.1) {
                $raw = '';
                $remote->destroy();
            }
        };
        $remote->onError = function ($remote) { $remote->destroy(); };
        $remote->onClose = function () use ($key, &$raw, $timer) {
            Timer::del($timer);
            if (isset(self::$fetching[$key])) {
                unset(self::$fetching[$key]);
                if ($raw !== '') {
                    self::keep($key, $raw);
                }
            }
        };
        $remote->connect();
    }
}
