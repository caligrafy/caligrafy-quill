<?php
/**
 * The async server in front of the web server (ASYNC=on), inside the web container (qa/run.sh). Since 2.38.0 it hands out
 * finished public answers from memory (Caligrafy\Async\Answers). Many different visitors ask at once, each with a mark of
 * its own in its browser name, its referer, its headers, its cookie or its token, for pages that print all of it and are
 * declared public all the same: no kept answer may carry anybody's mark, and nobody may get another visitor's. Also what is
 * never kept, uploads passed on whole, and processes replaced without cutting anyone off. The last test breaks the server
 * on purpose (it keeps a visitor's own answer) and must find the leak, or the others would prove nothing.
 *   php qa/tests/leak_tests.php [--quick]
 */

require __DIR__ . '/lib.php';
chdir(dirname(__DIR__, 2));
@mkdir('qa/tmp/kept', 0777, true);
const FRONT = 'http://127.0.0.1:8098';
$env = preg_replace('/^(ASYNC_RENEW|ASYNC_CAPABILITIES|CACHE)=.*\R?/m', '', file_get_contents('.env')) . "\n";
file_put_contents('qa/tmp/kept/.env', $env);
file_put_contents('qa/tmp/kept/.env.renew', $env . "ASYNC_RENEW=1500\n");
file_put_contents('qa/tmp/kept/.env.off', $env . "CACHE=off\n");
$server = null;

function front_start($envFile, $program = 'caligrafer.php')
{
    global $server;
    front_stop();
    $server = proc_open(array('php', $program, 'async', 'start', '--env', $envFile, '--listen', 'http://127.0.0.1:8098', '--workers', '2', '--backend', '127.0.0.1:80'),
        array(0 => array('file', '/dev/null', 'r'), 1 => array('file', 'qa/tmp/kept/log', 'w'), 2 => array('file', 'qa/tmp/kept/log', 'a')), $pipes);
    for ($i = 0; $i < 60; $i++) {
        usleep(250000);
        if (get(FRONT . '/kept/plain')['status'] === 200) {
            return;
        }
    }
    throw new Exception('the async server did not start: ' . file_get_contents('qa/tmp/kept/log'));
}

function front_stop()
{
    global $server;
    if ($server) {
        proc_terminate($server, SIGINT);
        for ($i = 0; $i < 60 && proc_get_status($server)['running']; $i++) {
            usleep(100000);
        }
        proc_close($server);
        $server = null;
    }
}
register_shutdown_function('front_stop');

function handle($url, array $headers = array(), array $options = array())
{
    $ch = curl_init($url);
    curl_setopt_array($ch, $options + array(CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $headers));
    return $ch;
}

function answer($ch, $raw)
{
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = array();
    foreach (explode("\r\n", substr((string) $raw, 0, $size)) as $line) {
        if (strpos($line, ':')) {
            list($name, $value) = explode(':', $line, 2);
            $headers[strtolower($name)] = trim($value);
        }
    }
    return array('status' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'headers' => $headers, 'body' => substr((string) $raw, $size), 'error' => curl_errno($ch));
}

function get($url, array $headers = array(), array $options = array())
{
    $ch = handle($url, $headers, $options);
    return answer($ch, curl_exec($ch));
}

/** whether an answer came from memory */
function kept(array $answer)
{
    return ($answer['headers']['x-caligrafy'] ?? '') === 'kept';
}

/** asks for an address until it comes from memory (each process keeps its own); false when it never does */
function warm($path, array $headers = array(), $tries = 30)
{
    for ($i = 0; $i < $tries; $i++) {
        if (kept($answer = get(FRONT . $path, $headers))) {
            return $answer;
        }
        usleep(30000);
    }
    return false;
}

/** $count visitors, $together at a time: what is wrong in their answers */
function visitors($count, $together = 24)
{
    $wrong = array();
    $served = array('kept' => 0, 'web' => 0, 'cut' => 0);
    $multi = curl_multi_init();
    $marks = array();
    $next = function () use (&$count, $multi, &$marks) {
        if ($count-- <= 0) {
            return;
        }
        $mark = 'VIS' . bin2hex(random_bytes(6));
        $headers = array("User-Agent: $mark", "Referer: http://x/$mark", "X-Anything: $mark", "Accept-Language: $mark", "X-Forwarded-For: $mark");
        $personal = $count % 5;
        if ($personal === 0) { $headers[] = "Cookie: mine=$mark"; }
        if ($personal === 1) { $headers[] = "Authorization: Bearer $mark"; }
        $path = $count % 11 === 0 ? array('/kept/plain', '/kept/private', '/kept/missing', '/kept/varies')[random_int(0, 3)]
            : '/kept/public/' . random_int(1, 6) . ($count % 7 === 0 ? "?q=$mark" : '');
        $ch = handle(FRONT . $path, $headers);
        $marks[(int) $ch] = array($mark, $path, $personal < 2);
        curl_multi_add_handle($multi, $ch);
    };
    for ($i = 0; $i < $together; $i++) {
        $next();
    }
    do {
        curl_multi_exec($multi, $running);
        while ($done = curl_multi_info_read($multi)) {
            $ch = $done['handle'];
            list($mark, $path, $personal) = $marks[(int) $ch];
            $a = answer($ch, curl_multi_getcontent($ch));
            $served[$done['result'] ? 'cut' : (kept($a) ? 'kept' : 'web')]++;
            preg_match_all('/VIS[0-9a-f]{12}/', $a['body'] . json_encode($a['headers']), $found);
            if (array_diff($found[0], array($mark))) {
                $wrong[] = "another visitor's value: $path: " . substr($a['body'], 0, 300);
            }
            if (kept($a) && $found[0]) {
                $wrong[] = "a visitor's value was kept: $path: " . substr($a['body'], 0, 300);
            }
            if (kept($a) && ($personal || strpos($path, '/kept/public') !== 0 || isset($a['headers']['set-cookie']))) {
                $wrong[] = "from memory, but it must be the web server's: $path";
            }
            if (!$done['result'] && $personal && !in_array($mark, $found[0], true)) {
                $wrong[] = "not this person's own answer: $path: " . substr($a['body'], 0, 300);
            }
            curl_multi_remove_handle($multi, $ch);
            unset($marks[(int) $ch]);
            $next();
        }
        if ($marks) {
            curl_multi_select($multi, 0.5);
        }
    } while ($marks);
    return array($wrong, $served);
}

$quick = in_array('--quick', $argv, true);
qa_section('The async server: what is kept');
qa_test('the server starts', function () { front_start('qa/tmp/kept/.env'); });
qa_test('a public answer is kept, made with nothing of any visitor', function () {
    $answer = warm('/kept/public/1', array('User-Agent: VISITOR', 'Referer: http://x/VISITOR', 'Accept-Language: VISITOR', 'X-Forwarded-For: VISITOR'));
    qa_assert($answer !== false, 'it is kept');
    $who = json_decode($answer['body'], true);
    qa_equals('Caligrafy', $who['agent']);
    qa_equals(array(null, null, null, null, null, array(), null), array($who['referer'], $who['anything'], $who['language'], $who['for'], $who['token'], $who['cookies'], $who['q']));
    qa_assert(isset($answer['headers']['age']), 'it says its age');
});
qa_test('it is made again when its time is over', function () {
    $first = json_decode(warm('/kept/public/2')['body'], true)['made'];
    sleep(3);
    get(FRONT . '/kept/public/2');
    get(FRONT . '/kept/public/2');
    sleep(2);
    for ($i = 0; $i < 6; $i++) {
        qa_assert(json_decode(get(FRONT . '/kept/public/2')['body'], true)['made'] > $first, 'a copy past its time');
    }
});
qa_test('never kept: a session, a cookie, a private part, an error, another Vary, no mark, too large', function () {
    foreach (array('/kept/plain', '/kept/session', '/kept/cookie', '/kept/private', '/kept/missing', '/kept/varies', '/kept/large', '/qa/auth/login') as $path) {
        qa_equals(false, warm($path, array(), 12), $path);
    }
});
qa_test('only an ordinary visit gets a kept answer', function () {
    qa_assert(warm('/kept/long') !== false, 'kept');
    foreach (array('Cookie: a=1', 'Authorization: Bearer x', 'Range: bytes=0-10', 'Cache-Control: no-cache', 'X-Api-Key: x', 'X-Forwarded-Host: a b') as $header) {
        for ($i = 0; $i < 4; $i++) {
            qa_assert(!kept(get(FRONT . '/kept/long', array($header))), $header);
        }
    }
    foreach (array('/kept/long?uri=kept/plain', '/kept/long?x=1', '//kept/long', '/kept/long/', '/kept/%6cong') as $path) {
        qa_assert(!kept(get(FRONT . $path)), "$path is another address");
    }
    qa_assert(!kept(get(FRONT . '/kept/long', array('Host: other.example'))), 'another host');
    foreach (array('POST', 'PUT', 'DELETE') as $method) {
        qa_assert(!kept(get(FRONT . '/kept/long', array(), array(CURLOPT_CUSTOMREQUEST => $method))), $method);
    }
    qa_assert(!kept(get(FRONT . '/kept/long', array(), array(CURLOPT_CUSTOMREQUEST => 'GET', CURLOPT_POSTFIELDS => 'x=1'))), 'a GET with a body');
});
qa_test('a kept answer is the web server\'s, byte for byte', function () {
    foreach (array('/kept/long') as $path) {
        $copy = warm($path);
        $web = get(FRONT . $path, array('Cookie: a=1'));
        qa_assert(!kept($web), 'the web server\'s');
        qa_equals(md5($web['body']), md5($copy['body']), $path);
        qa_equals($web['headers']['content-type'], $copy['headers']['content-type']);
    }
    qa_assert(warm('/kept/either') !== false, 'html kept');
    $json = warm('/kept/either', array('Accept: application/json'));
    qa_equals('{"kind":"json"}', $json['body'] ?? null, 'JSON has a copy of its own');
    qa_equals('kind html', warm('/kept/either')['body']);
});
qa_test('CACHE=off keeps nothing', function () {
    front_start('qa/tmp/kept/.env.off');
    qa_equals(false, warm('/kept/public/1', array(), 12));
});

qa_section('The async server: one visitor never sees another');
qa_test('visitors at once: no value of one in the answer of another', function () use ($quick) {
    front_start('qa/tmp/kept/.env');
    list($wrong, $served) = visitors($quick ? 700 : 6000);
    qa_equals(array(), array_slice($wrong, 0, 3), count($wrong) . ' wrong');
    qa_equals(0, $served['cut'], 'cut off');
    qa_assert($served['kept'] > 100 && $served['web'] > 100, json_encode($served));
    echo '       ' . json_encode($served) . "\n";
});
qa_test('a signed-in person is always answered by the web server, as themselves', function () {
    $jar = tempnam(sys_get_temp_dir(), 'jar');
    $options = array(CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar);
    $name = 'keptqa' . bin2hex(random_bytes(4));
    foreach (array('/qa/auth/register', '/qa/auth/login') as $path) {
        $form = get(FRONT . $path, array(), $options);
        qa_assert(preg_match('/name=.?_token.? value=.([0-9a-f]+)/', $form['body'], $token) === 1, "$path has a token");
        get(FRONT . $path, array(), $options + array(CURLOPT_POSTFIELDS => http_build_query(array('_token' => $token[1], 'username' => $name,
            'passcode' => 'Passw0rdQa', 'confirmpasscode' => 'Passw0rdQa'))));
    }
    warm('/kept/public/3');
    for ($i = 0; $i < 20; $i++) {
        $mine = get(FRONT . '/kept/public/3', array(), $options);
        qa_assert(!kept($mine) && json_decode($mine['body'], true)['cookies'], 'the web server\'s, with the session');
        qa_equals(array(), json_decode(get(FRONT . '/kept/public/3')['body'], true)['cookies'], 'a visitor has none');
    }
});
qa_test('uploads are passed on whole, also with "Connection:" at the start of a line', function () {
    foreach (array("a=1\r\nConnection: close\r\nb=2", random_bytes(3000000), str_repeat("Connection: x\r\n", 1000)) as $body) {
        $answer = json_decode(get(FRONT . '/kept/echo', array('Content-Type: application/octet-stream', 'Expect:', 'Authorization: Bearer x'), array(CURLOPT_POSTFIELDS => $body))['body'], true);
        qa_equals(array('length' => strlen($body), 'md5' => md5($body)), $answer);
    }
});
qa_test('a Content-Length written in an address or another header is not read as one', function () {
    $socket = fsockopen('127.0.0.1', 8098);
    $hidden = "GET /kept/plain?q=SMUGGLED HTTP/1.1\r\nHost: 127.0.0.1\r\n\r\n";
    fwrite($socket, "GET /kept/plain?Content-Length:0 HTTP/1.1\r\nHost: 127.0.0.1:8098\r\nUser-Agent: Content-Length: 0\r\nContent-Length: " . strlen($hidden) . "\r\n\r\n" . $hidden);
    stream_set_timeout($socket, 5);
    $all = stream_get_contents($socket);
    fclose($socket);
    qa_equals(1, substr_count($all, 'HTTP/1.1 '), 'one answer');
});
qa_test('many requests sent at once on one connection, read late: every answer, in order', function () {
    $size = strlen(warm('/kept/long')['body']);
    $socket = fsockopen('127.0.0.1', 8098);
    stream_set_timeout($socket, 20);
    fwrite($socket, str_repeat("GET /kept/long HTTP/1.1\r\nHost: 127.0.0.1:8098\r\n\r\n", 60) . "GET /kept/plain?q=LAST HTTP/1.1\r\nHost: 127.0.0.1:8098\r\nConnection: close\r\n\r\n");
    sleep(1);
    $all = stream_get_contents($socket);
    fclose($socket);
    qa_equals(61, preg_match_all('#HTTP/1\.1 200 OK\r\n#', $all), 'answers');
    qa_equals(60, substr_count($all, "line 3999 of a page sent in pieces\n"), 'whole ones');
    qa_contains('"q":"LAST"', substr($all, -800));
    qa_assert(strlen($all) > 60 * $size, 'all of it');
});
qa_test('visitors who leave in the middle of an answer cost nothing afterwards', function () use ($quick) {
    $time = function () {
        $times = array();
        for ($i = 0; $i < 80; $i++) { $start = hrtime(true); get(FRONT . '/kept/either'); $times[] = (hrtime(true) - $start) / 1e6; }
        sort($times);
        return $times[40];
    };
    warm('/kept/either');
    $before = $time();
    for ($i = 0; $i < ($quick ? 200 : 600); $i++) {
        $socket = fsockopen('127.0.0.1', 8098);
        fwrite($socket, "GET /kept/large?x=$i HTTP/1.1\r\nHost: 127.0.0.1:8098\r\n\r\n");
        fread($socket, 1000);
        fclose($socket);
    }
    sleep(1);
    warm('/kept/either');
    $after = $time();
    qa_assert($after < $before * 2 + 2, sprintf('%.1f ms before, %.1f ms after', $before, $after));
});
qa_test('visitors who ask and never read are dropped, and the others are answered meanwhile', function () {
    warm('/kept/long');
    $idle = array();
    for ($i = 0; $i < 60; $i++) {
        $idle[$i] = stream_socket_client('tcp://127.0.0.1:8098', $code, $error, 5);
        fwrite($idle[$i], str_repeat("GET /kept/long HTTP/1.1\r\nHost: 127.0.0.1:8098\r\n\r\n", 100));
    }
    $until = time() + 22;
    while (time() < $until) {
        qa_equals(200, get(FRONT . '/kept/long')['status']);
        usleep(100000);
    }
    $open = 0;
    foreach ($idle as $socket) {
        stream_set_timeout($socket, 5);
        for ($read = 0; ($piece = @fread($socket, 1000000)) !== false && $piece !== ''; ) { $read += strlen($piece); }
        $open += stream_get_meta_data($socket)['timed_out'] ? 1 : 0;
        fclose($socket);
        qa_assert($read < 100 * 130000, 'cut before the end');
    }
    qa_equals(0, $open, 'still open');
});
qa_test('processes are replaced while visitors keep coming: nobody is cut off', function () use ($quick) {
    front_start('qa/tmp/kept/.env.renew');
    $children = function () { return array_filter(explode("\n", (string) shell_exec('grep -l "worker process" /proc/[0-9]*/cmdline 2>/dev/null'))); };
    $before = $children();
    qa_assert(count($before) >= 2, 'two processes');
    list($wrong, $served) = visitors($quick ? 8000 : 16000, 16);
    qa_equals(array(), array_slice($wrong, 0, 3));
    qa_equals(0, $served['cut'], 'cut off');
    qa_assert(!array_intersect($before, $children()), 'every process was replaced');
});
qa_test('this test sees a leak: a server that keeps a visitor\'s own answer is caught', function () {
    $code = file_get_contents('framework/core/Async/WorkermanServer.php');
    $broken = str_replace("            \$client->send(\$data, true);   // raw",
        "            if (\$key !== null && strpos(\$data, 'HTTP/1.1 200') === 0) { Answers::keep(\$key, \$data); }\n            \$client->send(\$data, true);   // raw", $code, $count);
    qa_equals(1, $count, 'the line that passes the web server\'s answer on');
    file_put_contents('qa/tmp/kept/WorkermanServer.php', $broken);
    file_put_contents('qa/tmp/kept/caligrafer.php', "<?php\n\$_SERVER['argv'] = \$argv;\nspl_autoload_register(function (\$c) { if (\$c === 'Caligrafy\\\\Async\\\\WorkermanServer') { require 'qa/tmp/kept/WorkermanServer.php'; } }, true, true);\nrequire 'caligrafer.php';\n");
    front_start('qa/tmp/kept/.env', 'qa/tmp/kept/caligrafer.php');
    list($wrong) = visitors(600);
    qa_assert(count($wrong) > 0, 'the broken copy should leak');
});
front_stop();
exit(qa_summary());
