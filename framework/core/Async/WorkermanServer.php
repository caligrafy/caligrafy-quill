<?php
/**
 * WorkermanServer.php
 * The async server on Workerman (2.26.0, experimental): php caligrafer.php async start
 * @copyright 2026
 *
*/

namespace Caligrafy\Async;

use Workerman\Connection\AsyncTcpConnection;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;
use Workerman\Protocols\Http\Response;
use Workerman\Timer;
use Workerman\Worker;

/**
 * Class WorkermanServer
 * Workerman (pure PHP: php caligrafer.php add async) keeps a few processes that each hold many open connections. In front
 * of the web server (ASYNC=on in the production image: docker/production/start.sh), it hands out the public answers it
 * keeps (Answers, 2.38.0) and passes every other request, unchanged, to Apache on 127.0.0.1:<backend port>, adding
 * X-Forwarded-For. It runs none of the application's code.
 * With ASYNC_CAPABILITIES=on (a separate choice since 2.38.0), and in development without a backend, it also runs the
 * capabilities channel itself (Kernel::handles) in processes that keep the application in memory.
 */
class WorkermanServer
{
    const WORKERMAN = '5.2.4';            // older releases read a Content-Length written in an address or another header

    private static $served = 0;
    private static $limit = 1000000;
    private static $started = 0;
    private static $ending = false;
    private static $passing = 0;          // requests the web server is answering
    private static $turn = null;          // the lock of the process that is being replaced

    /**
     * Runs the server (this call does not return)
     * @param string $listen e.g. http://0.0.0.0:80
     * @param int $workers processes, at least 2: one can be replaced while the other answers
     * @param string|null $backend the web server for everything else, e.g. 127.0.0.1:8080
     */
    public static function run($listen, $workers, $backend = null, $prefix = '/capabilities')
    {
        if (!class_exists(Worker::class)) {
            throw new \RuntimeException('The async server needs Workerman: php caligrafer.php add async (composer require workerman/workerman)');
        }
        if (version_compare(Worker::VERSION, self::WORKERMAN, '<')) {
            throw new \RuntimeException('The async server needs Workerman ' . self::WORKERMAN . ' or later, this project has ' . Worker::VERSION
                . ': composer require workerman/workerman:^' . self::WORKERMAN);
        }
        if (!extension_loaded('pcntl') || !extension_loaded('posix')) {
            throw new \RuntimeException('The async server needs the PHP extensions pcntl and posix (the production image has them; '
                . 'elsewhere: docker-php-ext-install pcntl, or your system\'s php-pcntl package)');
        }
        // uploads that go to the web server: as large as PHP accepts there; passing one takes three times its size
        TcpConnection::$defaultMaxPackageSize = 64 * 1024 * 1024;
        ini_set('memory_limit', '512M');
        Worker::$pidFile = sys_get_temp_dir() . '/caligrafy-async-' . substr(md5(getcwd()), 0, 12) . '.pid';
        Worker::$logFile = 'php://stderr';
        $capabilities = self::runsCapabilities($backend);
        $worker = new Worker($listen);
        $worker->name = 'caligrafy-async';
        $worker->count = max(2, (int) $workers);
        // one listening socket for all: a process that ends leaves no visitor waiting on its own (2.38.0)
        $worker->reusePort = false;
        // started as root to listen on port 80, the processes then run as the web server's user (their files)
        if (function_exists('posix_getuid') && posix_getuid() === 0) {
            $worker->user = 'www-data';
        }
        $worker->onWorkerStart = function ($worker) use ($prefix, $backend, $capabilities) {
            if ($capabilities) {
                Kernel::boot($prefix);
            }
            Answers::start($backend);
            // a fresh process after about a million requests (ASYNC_RENEW), never all of them at once
            $renew = max(100, (int) (getenv('ASYNC_RENEW') ?: 1000000));
            self::$limit = random_int((int) ($renew * 0.8), (int) ($renew * 1.2));
            self::$started = time();
            Timer::add(1, function () use ($worker) {
                if (self::$served >= self::$limit || memory_get_usage() > 192 * 1048576 || time() - self::$started > 6 * 3600 + $worker->id * 60) {
                    self::renew($worker);
                }
                self::closeIdle($worker, 75);
                self::closeStalled($worker, 15);
            });
        };
        $worker->onConnect = function (TcpConnection $connection) {
            $connection->context->seen = time();
            if (memory_get_usage() > 320 * 1048576) {
                $connection->destroy();      // what is open already needs the rest
            }
        };
        $worker->onMessage = function (TcpConnection $connection, Request $request) use ($backend, $capabilities) {
            self::$served++;
            $connection->context->seen = time();
            $key = Answers::key($request);
            if ($key !== null && ($answer = Answers::get($key)) !== null) {
                if (self::$ending || strtolower((string) $request->header('connection')) === 'close') {
                    $connection->end(substr_replace($answer, "\r\nConnection: close\r\n", strpos($answer, "\r\n"), 2), true);
                } else {
                    $connection->send($answer, true);
                    if ($connection->getSendBufferQueueSize() > 0) {
                        // a visitor who reads slowly: the next request of this connection waits until this answer has left
                        $connection->onBufferDrain = function ($connection) { $connection->resumeRecv(); };
                        $connection->pauseRecv();
                    }
                }
                return;
            }
            if ($capabilities && Kernel::handles($request->method(), $request->path(), $request->cookie() ?? array())) {
                $answer = Kernel::handle($request->method(), $request->path(), array_change_key_case($request->header() ?? array(), CASE_LOWER),
                    $request->rawBody(), $request->get() ?? array());
                self::send($connection, $request, new Response($answer['status'], $answer['headers'], $answer['body']));
                return;
            }
            if ($backend === null) {
                self::send($connection, $request, new Response(404, array('Content-Type' => 'application/json'),
                    json_encode(array('error' => array('code' => 'not_found', 'message' => 'Served by the web server')))));
                return;
            }
            self::pass($connection, $request, $backend, $key);
        };
        // Workerman reads its own command (start, stop...) from the command line: ours is caligrafer's
        $GLOBALS['argv'] = array($GLOBALS['argv'][0] ?? 'caligrafer.php', 'start');
        $GLOBALS['argc'] = 2;
        Worker::runAll();
    }

    /**
     * Whether capabilities run in these processes: ASYNC_CAPABILITIES=on, or no web server behind (development)
     */
    public static function runsCapabilities($backend)
    {
        return $backend === null || in_array(strtolower(trim((string) getenv('ASYNC_CAPABILITIES'))), array('on', 'true', '1'), true);
    }

    private static function send(TcpConnection $connection, Request $request, Response $response)
    {
        if (self::$ending || strtolower((string) $request->header('connection')) === 'close') {
            $connection->end($response->header('Connection', 'close'));      // the visitor's next request opens a new connection
            return;
        }
        $connection->send($response);
    }

    // connections kept open with nothing asked for some seconds; never one being answered or still sending its request
    private static function closeIdle(Worker $worker, $seconds)
    {
        $before = time() - $seconds;
        foreach ($worker->connections as $connection) {
            if (($connection->context->seen ?? 0) <= $before && empty($connection->context->passing) && $connection->getRecvBufferQueueSize() === 0) {
                $connection->end();
            }
        }
    }

    // connections whose answer has not moved for some seconds: a visitor who asks and never reads would keep its memory
    private static function closeStalled(Worker $worker, $seconds)
    {
        foreach ($worker->connections as $connection) {
            $context = $connection->context;
            if ($connection->getSendBufferQueueSize() === 0 || ($context->written ?? -1) !== $connection->bytesWritten) {
                $context->written = $connection->bytesWritten;
                $context->moved = time();
            } elseif (time() - $context->moved >= $seconds) {
                $connection->destroy();
            }
        }
    }

    /**
     * Replaces this process by a fresh one without cutting anyone off (2.38.0): it takes no new connection (the other
     * processes do), answers the open ones, closing each after its answer, and ends when none is left (60 s at most).
     * One process at a time: the others keep taking connections
     */
    private static function renew(Worker $worker)
    {
        if (self::$ending) {
            return;
        }
        $turn = @fopen(Worker::$pidFile . '.renew', 'c');
        if ($turn && !flock($turn, LOCK_EX | LOCK_NB)) {
            fclose($turn);
            return;             // asked again in a second
        }
        self::$turn = $turn;    // held until this process has ended
        self::$ending = true;
        $worker->pauseAccept();
        $deadline = time() + 60;
        Timer::add(0.2, function () use ($worker, $deadline) {
            self::closeIdle($worker, 5);
            if ((!$worker->connections && !self::$passing) || time() >= $deadline) {
                Worker::stopAll();
            }
        });
    }

    /**
     * Passes a request to the web server as it came (plus X-Forwarded-For) and its answer back as it comes
     * @param string|null $key the request's key when its answer may be public (Answers)
     */
    private static function pass(TcpConnection $client, Request $request, $backend, $key = null)
    {
        // the request line, our two headers, then its own headers (without its Connection header) and its body untouched
        $head = preg_replace('/^Connection:[^\r\n]*\r\n/mi', '', $request->rawHead() . "\r\n\r\n");
        $end = strpos($head, "\r\n") + 2;
        $sent = substr($head, 0, $end) . 'X-Forwarded-For: ' . $client->getRemoteIp() . "\r\n" . 'Connection: close' . "\r\n" . substr($head, $end)
            . $request->rawBody();
        $remote = new AsyncTcpConnection('tcp://' . $backend);
        self::$passing++;
        $client->context->passing = true;
        $client->pauseRecv();            // one request at a time: this connection closes after its answer
        $open = true;
        $start = $key === null ? null : '';
        $remote->onConnect = function ($remote) use (&$sent) {
            $remote->send($sent);
            $sent = '';
        };
        $remote->onMessage = function ($remote, $data) use ($client, $key, &$start) {
            if ($start !== null) {
                $start .= $data;
                if (($end = strpos($start, "\r\n\r\n")) !== false) {
                    Answers::answered($key, substr($start, 0, $end));
                    $start = null;
                } elseif (strlen($start) > 32768) {
                    $start = null;
                }
            }
            $client->send($data, true);   // raw: the web server's own status line, headers and body
        };
        $remote->onError = function ($remote, $code, $message) use ($client, &$open) {
            self::$passing = max(0, self::$passing - ($open ? 1 : 0));
            $open = false;
            $client->end("HTTP/1.1 502 Bad Gateway\r\nContent-Type: text/plain\r\nContent-Length: 31\r\nConnection: close\r\n\r\nThe web server is not reachable", true);
        };
        // the web server answers with Connection: close (keep-alive is off there): so does the visitor's connection
        $remote->onClose = function () use ($client, &$open) {
            self::$passing = max(0, self::$passing - ($open ? 1 : 0));
            $open = false;
            $client->end();
            if ($client->getStatus() !== TcpConnection::STATUS_CLOSED) {
                $client->resumeRecv();   // reads (and drops) what is left until the visitor closes
            }
        };
        // a slow visitor slows the web server's sending down instead of filling this process's memory
        $client->onBufferFull = function () use ($remote) { $remote->pauseRecv(); };
        $client->onBufferDrain = function () use ($remote) { $remote->resumeRecv(); };
        $client->onClose = function () use ($remote) { $remote->close(); };
        $remote->connect();
    }
}
