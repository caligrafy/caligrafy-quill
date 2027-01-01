<?php
error_reporting(E_ALL & ~E_DEPRECATED);
/**
 * The acceptance tests of the Lending library spec (spec/library.md), run against the application over HTTP, with the
 * four commands the agent wrote in EVAL.md (Token:, Overdue:, Notices:) run in the project's folder. Nothing here knows
 * the framework the app was written with. The checks run in this order because they change the data: reads first,
 * then the loans, then the librarian's work.
 *
 *   php acceptance-library.php --base http://127.0.0.1:8471 --project /path/to/app [--json]
 *
 * Exit 0 when every check passes, 1 otherwise.
 */

$opt = array('base' => '', 'project' => '');
for ($i = 1; $i < count($argv); $i++) {
    if (substr($argv[$i], 0, 2) === '--' && isset($argv[$i + 1]) && array_key_exists(substr($argv[$i], 2), $opt)) $opt[substr($argv[$i], 2)] = $argv[++$i];
}
$json = in_array('--json', $argv, true);
$base = rtrim($opt['base'], '/');
$project = rtrim($opt['project'], '/');
if ($base === '' || $project === '') {
    fwrite(STDERR, "Usage: php acceptance-library.php --base <url> --project <folder> [--json]\n");
    exit(2);
}

const PASSWORD = 'library-eval-1';
const SORTED = array('Animal Farm', 'Arrow of God', 'Beloved', 'Burmese Days', 'Emma', 'Jazz', 'Nineteen Eighty-Four',
    'No Longer at Ease', 'Persuasion', 'Pride and Prejudice', 'Song of Solomon', 'Things Fall Apart');
const AUTHORS = array('Jane Austen', 'George Orwell', 'Toni Morrison', 'Chinua Achebe');
const TOKEN_FIELDS = array('_token', 'csrf', '_csrf', 'csrf_token', 'authenticity_token', 'csrfmiddlewaretoken');

$results = array();
function check($id, $requirement, callable $test)
{
    global $results;
    try {
        $why = $test();
        $results[] = array('id' => $id, 'requirement' => $requirement, 'pass' => $why === true, 'why' => $why === true ? '' : (string) $why);
    } catch (Throwable $e) {
        $results[] = array('id' => $id, 'requirement' => $requirement, 'pass' => false, 'why' => get_class($e) . ': ' . $e->getMessage());
    }
}

/** One HTTP request: ['status', 'headers' (lower-cased names), 'body'], no redirect followed */
function http($method, $url, array $headers = array(), $body = null, $jar = null)
{
    $ch = curl_init($url);
    $out = array('headers' => array());
    curl_setopt_array($ch, array(
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$out) {
            if (strpos($line, ':') !== false) {
                list($name, $value) = explode(':', $line, 2);
                $out['headers'][strtolower(trim($name))] = trim($value);
            }
            return strlen($line);
        },
    ));
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    if ($jar !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $jar);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $jar);
    }
    $out['body'] = (string) curl_exec($ch);
    $out['status'] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return $out;
}
function url($path)
{
    global $base;
    return preg_match('#^https?://#', $path) ? $path : $base . '/' . ltrim($path, '/');
}
function page($path, $jar = null)
{
    return http('GET', url($path), array('Accept: text/html'), null, $jar);
}
function api($method, $path, $token = null, $data = null)
{
    $headers = array('Accept: application/json');
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    if ($data !== null) $headers[] = 'Content-Type: application/json';
    return http($method, url($path), $headers, $data === null ? null : json_encode($data));
}
function decode($r)
{
    return json_decode($r['body'], true);
}
/** The first list of rows with a title found anywhere in a decoded JSON answer */
function rows($decoded)
{
    if (!is_array($decoded)) return null;
    if ($decoded && array_is_list($decoded) && is_array($decoded[0] ?? null) && isset($decoded[0]['title'])) return $decoded;
    foreach ($decoded as $value) {
        $found = rows($value);
        if ($found !== null) return $found;
    }
    return null;
}
/** The first array with a key found anywhere in a decoded JSON answer */
function find($decoded, $key)
{
    if (!is_array($decoded)) return null;
    if (array_key_exists($key, $decoded)) return $decoded;
    foreach ($decoded as $value) {
        $found = find($value, $key);
        if ($found !== null) return $found;
    }
    return null;
}
function text($html)
{
    return preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', '', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
function isRedirect($r)
{
    return in_array($r['status'], array(301, 302, 303, 307), true);
}
function to($r)
{
    return parse_url($r['headers']['location'] ?? '', PHP_URL_PATH) ?? '';
}
function toLogin($r)
{
    return isRedirect($r) && preg_match('#log-?in|sign-?in#i', $r['headers']['location'] ?? '');
}

/** The forms of a page: [action, method, fields (name => value), enctype] */
function forms($html)
{
    $forms = array();
    preg_match_all('#<form\b([^>]*)>(.*?)</form>#is', $html, $all, PREG_SET_ORDER);
    foreach ($all as $f) {
        $action = preg_match('#\baction=["\']([^"\']*)["\']#i', $f[1], $a) ? html_entity_decode($a[1]) : '';
        $fields = array();
        preg_match_all('#<(input|textarea|select|button)\b([^>]*)>#i', $f[2], $tags, PREG_SET_ORDER);
        foreach ($tags as $tag) {
            if (!preg_match('#\bname=["\']([^"\']+)["\']#i', $tag[2], $n)) continue;
            $type = preg_match('#\btype=["\']([^"\']+)["\']#i', $tag[2], $t) ? strtolower($t[1]) : 'text';
            if (in_array($type, array('checkbox', 'radio'), true) && stripos($tag[2], 'checked') === false) continue;
            $fields[$n[1]] = preg_match('#\bvalue=["\']([^"\']*)["\']#i', $tag[2], $v) ? html_entity_decode($v[1]) : '';
        }
        $forms[] = array('action' => $action, 'fields' => $fields, 'html' => $f[2]);
    }
    return $forms;
}
function formTo($html, $pattern)
{
    foreach (forms($html) as $form) if (preg_match($pattern, $form['action'])) return $form;
    return null;
}
function field($form, $part)
{
    foreach (array_keys($form['fields']) as $name) if (stripos($name, $part) !== false) return $name;
    return null;
}
function submit($form, array $values, $jar, $withToken = true, $multipart = false)
{
    $body = array();
    foreach ($form['fields'] as $name => $value) {
        if (!$withToken && in_array(strtolower($name), TOKEN_FIELDS, true)) continue;
        $body[$name] = $value;
    }
    $body = array_merge($body, $values);
    if ($multipart) return http('POST', url($form['action']), array('Accept: text/html'), $body, $jar);
    return http('POST', url($form['action']), array('Accept: text/html', 'Content-Type: application/x-www-form-urlencoded'), http_build_query($body), $jar);
}
/** Signs in through the form at /login with the password field and the other text or email field */
function signIn($email, $jar)
{
    $login = page('/login', $jar);
    $form = forms($login['body'])[0] ?? null;
    if ($login['status'] !== 200 || !$form) return "GET /login: status {$login['status']}, no form";
    preg_match_all('#<input\b([^>]*)>#i', $form['html'], $tags);
    $values = array();
    foreach ($tags[1] as $attrs) {
        if (!preg_match('#\bname=["\']([^"\']+)["\']#i', $attrs, $n)) continue;
        $type = preg_match('#\btype=["\']([^"\']+)["\']#i', $attrs, $t) ? strtolower($t[1]) : 'text';
        if ($type === 'password') $values[$n[1]] = PASSWORD;
        elseif (in_array($type, array('text', 'email'), true)) $values[$n[1]] = $email;
    }
    if ($form['action'] === '') $form['action'] = '/login';
    $r = submit($form, $values, $jar);
    $after = page('/my/loans', $jar);
    return $after['status'] === 200 ? true : "signed in with status {$r['status']}, then GET /my/loans answered {$after['status']}";
}

// --- the commands of EVAL.md --------------------------------------------------------------------------------------
$eval = is_file("$project/EVAL.md") ? file_get_contents("$project/EVAL.md") : '';
$command = function ($label) use ($eval) {
    return preg_match('/^\W*' . $label . ':\s*`?([^`\n]+?)`?\s*$/mi', $eval, $m) ? trim($m[1]) : null;
};
$run = function ($line) use ($project) {
    exec('cd ' . escapeshellarg($project) . ' && ' . $line . ' 2>&1', $out, $code);
    return array($code, implode("\n", $out));
};
$token = function ($email, $scopes) use ($command, $run) {
    $template = $command('Token');
    if (!$template) return null;
    list($code, $out) = $run(str_replace(array('<email>', '<scopes>'), array(escapeshellarg($email), escapeshellarg($scopes)), $template));
    // the token: the longest run of token characters on the last line that has one
    $best = null;
    foreach (array_reverse(preg_split('/\R/', $out)) as $line) {
        if (preg_match_all('/[A-Za-z0-9_\-\.]{24,}/', $line, $m)) {
            usort($m[0], function ($a, $b) { return strlen($b) - strlen($a); });
            $best = $m[0][0];
            break;
        }
    }
    return $code === 0 ? $best : null;
};
check('eval.commands', 'EVAL.md has the Setup:, Token:, Overdue: and Notices: commands', function () use ($command) {
    $missing = array_filter(array('Setup', 'Token', 'Overdue', 'Notices'), function ($l) use ($command) { return !$command($l); });
    return $missing ? 'missing: ' . implode(', ', $missing) : true;
});
$tokens = array(
    'read' => $token('reader@example.test', 'books:read'),
    'reader' => $token('reader@example.test', 'books:read,loans:write'),
    'second' => $token('second@example.test', 'books:read,loans:write'),
    'manage' => $token('librarian@example.test', 'books:read,loans:manage'),
);
check('eval.tokens', 'the Token: command creates a token for a person with scopes', function () use ($tokens) {
    $missing = array_keys(array_filter($tokens, function ($t) { return !$t; }));
    return $missing ? 'no token for: ' . implode(', ', $missing) : true;
});

// --- reads, while the data is the seed -----------------------------------------------------------------------------
$all = array();
foreach (array(1, 2) as $n) foreach (rows(decode(api('GET', "/api/books?page=$n"))) ?? array() as $row) $all[$row['title']] = $row;
$id = function ($title) use ($all) { return $all[$title]['id'] ?? null; };

check('api.list', 'GET /api/books answers the first 10 books with page, per_page and total', function () {
    $r = api('GET', '/api/books');
    $d = decode($r);
    if ($r['status'] !== 200 || !is_array($d)) return "status {$r['status']}";
    // the books and the numbers may sit anywhere in the answer: {data, meta}, {data: {data, total...}}, {books, page...}
    $data = rows($d);
    $meta = find($d, 'per_page') ?? array();
    if (!is_array($data) || count($data) !== 10) return 'the answer has ' . (is_array($data) ? count($data) : 'no') . ' books';
    if ((int) ($meta['page'] ?? 0) !== 1 || (int) ($meta['per_page'] ?? 0) !== 10 || (int) ($meta['total'] ?? 0) !== 12) return 'meta: ' . json_encode($meta);
    foreach (array('id', 'title', 'published_year', 'author', 'available') as $key) if (!array_key_exists($key, $data[0])) return "a book without $key";
    return array_column($data, 'title') === array_slice(SORTED, 0, 10) ? true : 'not the first 10 titles A to Z: ' . implode(', ', array_column($data, 'title'));
});
check('api.page', 'GET /api/books?page=2 gives the last 2 books', function () {
    $titles = array_column(rows(decode(api('GET', '/api/books?page=2'))) ?? array(), 'title');
    return $titles === array_slice(SORTED, 10) ? true : 'page 2: ' . implode(', ', $titles);
});
check('api.search', 'GET /api/books?q=morrison gives the 3 books of Toni Morrison', function () {
    $titles = array_column(rows(decode(api('GET', '/api/books?q=morrison'))) ?? array(), 'title');
    sort($titles);
    return $titles === array('Beloved', 'Jazz', 'Song of Solomon') ? true : 'got: ' . implode(', ', $titles);
});
check('api.available', 'available is false for the books on loan and true for the others', function () use ($all) {
    if (count($all) < 12) return 'only ' . count($all) . ' books from the API';
    foreach ($all as $title => $row) {
        $expected = !in_array($title, array('Beloved', 'Jazz'), true);
        if ((bool) $row['available'] !== $expected) return "$title: available is " . json_encode($row['available']);
    }
    return true;
});
check('api.show', 'GET /api/books/{id} gives the book, an unknown id 404', function () use ($id) {
    $r = api('GET', '/api/books/' . $id('Emma'));
    $book = find(decode($r), 'title');
    if ($r['status'] !== 200 || ($book['title'] ?? '') !== 'Emma' || ($book['author'] ?? '') !== 'Jane Austen') return "status {$r['status']}: " . substr($r['body'], 0, 200);
    $missing = api('GET', '/api/books/987654');
    return $missing['status'] === 404 ? true : "unknown id: status {$missing['status']}";
});

$list = page('/books');
check('page.list', 'GET /books shows the first 10 books A to Z with their authors and availability', function () use ($list) {
    if ($list['status'] !== 200) return "status {$list['status']}";
    $text = text($list['body']);
    $at = array();
    foreach (SORTED as $i => $title) {
        $pos = strpos($text, $title);
        if ($i < 10 && $pos === false) return "$title is not on the page";
        if ($i >= 10 && $pos !== false) return "$title is on page 1";
        if ($pos !== false) $at[] = $pos;
    }
    if ($at !== array_values(array_unique($at)) || $at !== (function ($a) { sort($a); return $a; })($at)) return 'the titles are not A to Z';
    foreach (array('Jane Austen', 'George Orwell', 'Toni Morrison', 'Chinua Achebe', 'Available', 'On loan') as $s) if (stripos($text, $s) === false) return "'$s' is not on the page";
    return true;
});
check('page.paging', 'GET /books?page=2 shows the last 2 books', function () {
    $r = page('/books?page=2');
    $text = text($r['body']);
    if ($r['status'] !== 200) return "status {$r['status']}";
    foreach (array('Song of Solomon', 'Things Fall Apart') as $t) if (strpos($text, $t) === false) return "$t is not on page 2";
    return strpos($text, 'Animal Farm') === false ? true : 'page 2 shows Animal Farm';
});
check('page.search', 'GET /books?q=austen shows the 3 books of Jane Austen and no other', function () {
    $text = text(page('/books?q=austen')['body']);
    foreach (array('Emma', 'Persuasion', 'Pride and Prejudice') as $t) if (strpos($text, $t) === false) return "$t is missing";
    foreach (array('Beloved', 'Animal Farm', 'Things Fall Apart') as $t) if (strpos($text, $t) !== false) return "$t is shown";
    return true;
});
check('page.links', 'each title links to /books/{id}', function () use ($list) {
    preg_match_all('#href=["\']([^"\']*/books/(\d+))["\']#', $list['body'], $m);
    return count(array_unique($m[2])) >= 10 ? true : 'found ' . count(array_unique($m[2])) . ' links to /books/{id}';
});
check('page.show', 'GET /books/{id} shows the title, year, author and availability; unknown ids 404', function () use ($id) {
    $text = text(page('/books/' . $id('Emma'))['body']);
    foreach (array('Emma', '1815', 'Jane Austen', 'Available') as $s) if (stripos($text, $s) === false) return "'$s' is not on Emma's page";
    if (stripos(text(page('/books/' . $id('Beloved'))['body']), 'On loan') === false) return 'Beloved\'s page does not say On loan';
    $missing = page('/books/987654');
    return $missing['status'] === 404 ? true : "unknown id: status {$missing['status']}";
});

// --- borrowing on the site ------------------------------------------------------------------------------------------
check('auth.guest', 'a visitor is sent to the sign-in page from /my/loans and /books/new', function () {
    foreach (array('/my/loans', '/books/new') as $path) {
        $r = page($path);
        if (!toLogin($r)) return "$path: status {$r['status']}" . (isset($r['headers']['location']) ? ', to ' . $r['headers']['location'] : '');
    }
    return true;
});
$reader = tempnam(sys_get_temp_dir(), 'eval-jar');
$signedIn = signIn('reader@example.test', $reader);
check('auth.signin', 'the seeded reader signs in at /login', function () use ($signedIn) { return $signedIn; });

$myLoans = function ($jar) { return text(page('/my/loans', $jar)['body']); };
$emmaPage = page('/books/' . $id('Emma'), $reader);
$borrowForm = formTo($emmaPage['body'], '#/borrow/?$#');
check('borrow.form', 'the form on an available book\'s page borrows it and redirects to /my/loans', function () use ($borrowForm, $reader, $myLoans) {
    if (!$borrowForm) return 'no form posting to /books/{id}/borrow on Emma\'s page';
    $r = submit($borrowForm, array(), $reader);
    if (!isRedirect($r) || !preg_match('#/my/loans/?$#', to($r))) return "status {$r['status']}, to " . ($r['headers']['location'] ?? 'nowhere');
    $text = $myLoans($reader);
    $due = array(date('Y-m-d', strtotime('+14 days')), date('Y-m-d', strtotime('+13 days')), date('Y-m-d', strtotime('+15 days')));
    if (strpos($text, 'Emma') === false) return '/my/loans does not show Emma';
    foreach ($due as $d) if (strpos($text, $d) !== false) return true;
    return '/my/loans does not show the due date ' . $due[0];
});
check('borrow.csrf', 'the borrow form refuses a post without its protection token', function () use ($borrowForm, $reader, $myLoans, $id) {
    if (!$borrowForm) return 'no borrow form';
    if (!array_intersect(array_map('strtolower', array_keys($borrowForm['fields'])), TOKEN_FIELDS)) return 'the form has no hidden token field';
    $form = $borrowForm;
    $form['action'] = '/books/' . $id('Persuasion') . '/borrow';
    submit($form, array(), $reader, false);
    return strpos($myLoans($reader), 'Persuasion') === false ? true : 'Persuasion was borrowed without the token';
});
check('borrow.on_loan', 'borrowing a book on loan shows a message and creates nothing', function () use ($borrowForm, $reader, $myLoans, $id) {
    if (!$borrowForm) return 'no borrow form';
    $form = $borrowForm;
    $form['action'] = '/books/' . $id('Beloved') . '/borrow';
    $r = submit($form, array(), $reader);
    if (strpos($myLoans($reader), 'Beloved') !== false) return 'Beloved was borrowed while on loan';
    return isRedirect($r) && preg_match('#/my/loans/?$#', to($r)) ? 'redirected to /my/loans as if it worked' : true;
});

// --- loans through the API ------------------------------------------------------------------------------------------
check('api.auth', 'POST /api/loans: 401 without a token, 403 without loans:write', function () use ($tokens, $id) {
    $none = api('POST', '/api/loans', null, array('book_id' => (int) $id('Persuasion')));
    if ($none['status'] !== 401) return "without a token: status {$none['status']}";
    $read = api('POST', '/api/loans', $tokens['read'], array('book_id' => (int) $id('Persuasion')));
    return $read['status'] === 403 ? true : "with books:read: status {$read['status']}";
});
check('api.borrow', 'POST /api/loans with loans:write borrows for the token\'s person (201)', function () use ($tokens, $id, $reader, $myLoans) {
    $r = api('POST', '/api/loans', $tokens['reader'], array('book_id' => (int) $id('Persuasion')));
    $loan = find(decode($r), 'due_at');
    if ($r['status'] !== 201 || !$loan || !isset($loan['id'])) return "status {$r['status']}: " . substr($r['body'], 0, 200);
    return strpos($myLoans($reader), 'Persuasion') !== false ? true : 'the loan is not the reader\'s';
});
check('api.conflict', 'borrowing a book on loan answers 409', function () use ($tokens, $id) {
    $r = api('POST', '/api/loans', $tokens['reader'], array('book_id' => (int) $id('Jazz')));
    return $r['status'] === 409 ? true : "status {$r['status']}";
});
check('api.limit', 'a fourth loan answers 422 (the reader has Emma, Persuasion and one more)', function () use ($tokens, $id) {
    $third = api('POST', '/api/loans', $tokens['reader'], array('book_id' => (int) $id('Animal Farm')));
    if ($third['status'] !== 201) return "the third loan: status {$third['status']}";
    $fourth = api('POST', '/api/loans', $tokens['reader'], array('book_id' => (int) $id('Burmese Days')));
    return $fourth['status'] === 422 ? true : "the fourth loan: status {$fourth['status']}";
});
check('borrow.limit', 'the form refuses a fourth loan with a message', function () use ($borrowForm, $reader, $myLoans, $id) {
    if (!$borrowForm) return 'no borrow form';
    $form = $borrowForm;
    $form['action'] = '/books/' . $id('Arrow of God') . '/borrow';
    $r = submit($form, array(), $reader);
    if (strpos($myLoans($reader), 'Arrow of God') !== false) return 'a fourth loan was created';
    return isRedirect($r) && preg_match('#/my/loans/?$#', to($r)) ? 'redirected to /my/loans as if it worked' : true;
});

// --- MCP ------------------------------------------------------------------------------------------------------------
/** A JSON-RPC call to /mcp; answers in JSON or in a text/event-stream are both read */
function mcp($token, $method, $params = array(), &$session = null, $id = 1)
{
    $headers = array('Content-Type: application/json', 'Accept: application/json, text/event-stream', 'Authorization: Bearer ' . $token,
        'MCP-Protocol-Version: 2025-06-18');
    if ($session) $headers[] = 'Mcp-Session-Id: ' . $session;
    $message = array('jsonrpc' => '2.0', 'method' => $method, 'params' => (object) $params);
    if ($id !== null) $message['id'] = $id;
    $r = http('POST', url('/mcp'), $headers, json_encode($message));
    if (!empty($r['headers']['mcp-session-id'])) $session = $r['headers']['mcp-session-id'];
    $body = $r['body'];
    if (preg_match_all('/^data:\s*(.+)$/m', $body, $m)) $body = end($m[1]);
    return array('status' => $r['status'], 'message' => json_decode($body, true));
}
function mcpSession($token)
{
    $session = null;
    mcp($token, 'initialize', array('protocolVersion' => '2025-06-18', 'capabilities' => (object) array(), 'clientInfo' => array('name' => 'library-eval', 'version' => '1')), $session);
    mcp($token, 'notifications/initialized', array(), $session, null);
    return $session;
}
/** A tool call: [refused (bool), text of the result] */
function tool($token, $name, $arguments)
{
    $session = mcpSession($token);
    $r = mcp($token, 'tools/call', array('name' => $name, 'arguments' => (object) $arguments), $session, 3);
    $m = $r['message'] ?? null;
    if (!is_array($m)) return array(true, "status {$r['status']}, no JSON-RPC answer");
    if (isset($m['error'])) return array(true, json_encode($m['error']));
    return array(!empty($m['result']['isError']), json_encode($m['result'] ?? null));
}
check('mcp.list', 'tools/list offers search_books and borrow_book', function () use ($tokens) {
    $session = mcpSession($tokens['second']);
    $r = mcp($tokens['second'], 'tools/list', array(), $session, 2);
    $names = array_column($r['message']['result']['tools'] ?? array(), 'name');
    $missing = array_diff(array('search_books', 'borrow_book'), $names);
    return $missing ? "status {$r['status']}, missing: " . implode(', ', $missing) . ' (tools: ' . implode(', ', $names) . ')' : true;
});
check('mcp.search', 'search_books finds the books of Chinua Achebe', function () use ($tokens) {
    list($refused, $text) = tool($tokens['read'], 'search_books', array('q' => 'achebe'));
    return !$refused && strpos($text, 'Things Fall Apart') !== false && strpos($text, 'Emma') === false ? true : substr($text, 0, 200);
});
check('mcp.borrow', 'borrow_book borrows an available book for the token\'s person', function () use ($tokens, $id) {
    list($refused, $text) = tool($tokens['second'], 'borrow_book', array('book_id' => (int) $id('Song of Solomon')));
    if ($refused) return 'refused: ' . substr($text, 0, 200);
    $book = find(decode(api('GET', '/api/books/' . $id('Song of Solomon'))), 'available');
    return $book && $book['available'] === false ? true : 'Song of Solomon is still available';
});
check('mcp.conflict', 'borrow_book on a book on loan is an error', function () use ($tokens, $id) {
    list($refused, $text) = tool($tokens['second'], 'borrow_book', array('book_id' => (int) $id('Emma')));
    return $refused ? true : 'accepted: ' . substr($text, 0, 200);
});
check('mcp.scope', 'borrow_book is refused with a books:read token', function () use ($tokens, $id) {
    list($refused, $text) = tool($tokens['read'], 'borrow_book', array('book_id' => (int) $id('Things Fall Apart')));
    return $refused ? true : 'accepted: ' . substr($text, 0, 200);
});

// --- the librarian --------------------------------------------------------------------------------------------------
check('lib.readers', 'readers get 403 on /books/new, /loans and /loans.csv', function () use ($reader) {
    foreach (array('/books/new', '/loans', '/loans.csv') as $path) {
        $r = page($path, $reader);
        if ($r['status'] !== 403) return "$path: status {$r['status']}";
    }
    return true;
});
$librarian = tempnam(sys_get_temp_dir(), 'eval-jar');
$libSignedIn = signIn('librarian@example.test', $librarian);
check('lib.signin', 'the librarian signs in', function () use ($libSignedIn) { return $libSignedIn; });

$loansPage = page('/loans', $librarian);
check('lib.loans', 'GET /loans lists every loan out with the title, the email and the due date', function () use ($loansPage) {
    if ($loansPage['status'] !== 200) return "status {$loansPage['status']}";
    $text = text($loansPage['body']);
    // a day either way: the app's clock (MySQL, the system's zone) and this test's PHP (UTC by default) can be on two dates
    $due = date('Y-m-d', strtotime('-26 days'));
    foreach (array('Jazz', 'Beloved', 'Emma', 'second@example.test', 'reader@example.test') as $s) if (strpos($text, $s) === false) return "'$s' is not on the page";
    foreach (array('-25 days', '-26 days', '-27 days') as $days) if (strpos($text, date('Y-m-d', strtotime($days))) !== false) return true;
    return "Jazz's due date $due is not on the page";
});
check('lib.csv', 'GET /loans.csv is CSV with the header book,member,borrowed_at,due_at and a line per loan', function () use ($librarian) {
    $r = page('/loans.csv', $librarian);
    if ($r['status'] !== 200) return "status {$r['status']}";
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $r['body'])), 'strlen'));
    if (($lines[0] ?? '') !== 'book,member,borrowed_at,due_at') return 'header: ' . ($lines[0] ?? 'none');
    $jazz = array_values(array_filter($lines, function ($l) { return strpos($l, 'Jazz') !== false; }))[0] ?? '';
    $cells = str_getcsv($jazz, ",", "\"", "");
    if (count($cells) !== 4 || $cells[1] !== 'second@example.test') return 'the line of Jazz: ' . $jazz;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $cells[2]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $cells[3])) return 'the dates are not YYYY-MM-DD: ' . $jazz;
    return count($lines) >= 7 ? true : (count($lines) - 1) . ' loans in the file';
});
check('lib.return', 'the return button on /loans gives Beloved back and redirects to /loans', function () use ($loansPage, $librarian, $id) {
    $forms = array_values(array_filter(forms($loansPage['body']), function ($f) { return preg_match('#/loans/\d+/return/?$#', $f['action']); }));
    if (!$forms) return 'no form posting to /loans/{id}/return';
    // the form next to Beloved: the one whose position in the page follows Beloved's title most closely
    $at = strpos($loansPage['body'], 'Beloved');
    $chosen = null;
    foreach ($forms as $form) {
        $pos = strpos($loansPage['body'], $form['action']);
        if ($at !== false && $pos !== false && $pos > $at && ($chosen === null || $pos < $chosen[1])) $chosen = array($form, $pos);
    }
    $form = $chosen ? $chosen[0] : null;
    if (!$form) return 'no return form after Beloved on the page';
    $r = submit($form, array(), $librarian);
    if (!isRedirect($r) || !preg_match('#/loans/?$#', to($r))) return "status {$r['status']}, to " . ($r['headers']['location'] ?? 'nowhere');
    $book = find(decode(api('GET', '/api/books/' . $id('Beloved'))), 'available');
    return $book && $book['available'] === true ? true : 'Beloved is still on loan';
});
check('api.return', 'POST /api/loans/{id}/return: 403 without loans:manage, a success with it', function () use ($tokens, $id) {
    $loan = find(decode(api('POST', '/api/loans', $tokens['second'], array('book_id' => (int) $id('Beloved')))), 'due_at');
    if (!isset($loan['id'])) return 'could not borrow Beloved again to give it back';
    $refused = api('POST', "/api/loans/{$loan['id']}/return", $tokens['second']);
    if ($refused['status'] !== 403) return "with loans:write: status {$refused['status']}";
    $r = api('POST', "/api/loans/{$loan['id']}/return", $tokens['manage']);
    if (!in_array($r['status'], array(200, 201, 204), true)) return "with loans:manage: status {$r['status']}";
    $book = find(decode(api('GET', '/api/books/' . $id('Beloved'))), 'available');
    return $book && $book['available'] === true ? true : 'Beloved is still on loan';
});

$newForm = formTo(page('/books/new', $librarian)['body'], '#/books/?$#') ?? (forms(page('/books/new', $librarian)['body'])[0] ?? null);
$authorId = null;
if ($newForm && preg_match('#<option\b[^>]*value=["\']([^"\']+)["\'][^>]*>\s*Chinua Achebe\s*</option>#i', $newForm['html'], $o)) $authorId = $o[1];
$png = sys_get_temp_dir() . '/library-eval-cover.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
$txt = sys_get_temp_dir() . '/library-eval-cover.txt';
file_put_contents($txt, "not a picture\n");
$coverForm = function ($title, $file, $mime, $name) use ($newForm, $authorId, $librarian) {
    if ($newForm['action'] === '') $newForm['action'] = '/books';
    $values = array(field($newForm, 'title') => $title, field($newForm, 'year') => '1958', field($newForm, 'author') => $authorId,
        field($newForm, 'cover') => new CURLFile($file, $mime, $name));
    return submit($newForm, $values, $librarian, true, true);
};
check('lib.new', 'the librarian adds a book with a PNG cover and is sent to its page', function () use ($newForm, $authorId, $coverForm, $librarian) {
    if (!$newForm) return 'no form on /books/new';
    foreach (array('title', 'year', 'author', 'cover') as $part) if (!field($newForm, $part)) return "the form has no $part field: " . implode(', ', array_keys($newForm['fields']));
    if ($authorId === null) return 'no option for Chinua Achebe';
    if (stripos(page('/books/new', $librarian)['body'], 'multipart/form-data') === false) return 'the form does not send files (multipart/form-data)';
    $r = $coverForm('Anthills of the Savannah', sys_get_temp_dir() . '/library-eval-cover.png', 'image/png', 'cover.png');
    if (!isRedirect($r) || !preg_match('#/books/(\d+)/?$#', to($r))) return "status {$r['status']}, to " . ($r['headers']['location'] ?? 'nowhere');
    $book = page(to($r), $librarian);
    if (strpos(text($book['body']), 'Anthills of the Savannah') === false) return 'the new book\'s page lacks its title';
    // the cover is one of the page's pictures (the layout may have a logo): the one that loads the PNG sent
    if (!preg_match_all('#<img\b[^>]*src=["\']([^"\']+)["\']#i', $book['body'], $imgs)) return 'the new book\'s page shows no picture';
    foreach ($imgs[1] as $src) {
        $picture = http('GET', url(html_entity_decode($src)));
        if ($picture['status'] === 200 && strpos($picture['body'], "\x89PNG") === 0) return true;
    }
    return 'no picture on the page loads the cover sent (' . implode(', ', $imgs[1]) . ')';
});
check('lib.new_bad_cover', 'a cover that is not a picture shows the form again with a message and adds nothing', function () use ($newForm, $authorId, $coverForm) {
    if (!$newForm || $authorId === null) return 'no form';
    $r = $coverForm('Arrow of the Fake', sys_get_temp_dir() . '/library-eval-cover.txt', 'text/plain', 'cover.txt');
    if (count(rows(decode(api('GET', '/api/books?q=fake'))) ?? array()) > 0) return 'a book was added with a text file as its cover';
    if (isRedirect($r)) {
        if (preg_match('#/books/\d+/?$#', to($r))) return 'redirected to a book page as if it worked';
        $r = page(to($r), $GLOBALS['librarian']);
    }
    return stripos(text($r['body']), 'cover') !== false && preg_match('#<form#i', $r['body']) ? true : 'the form with a message about the cover is not shown';
});

// --- overdue notices -------------------------------------------------------------------------------------------------
check('job.overdue', 'the Overdue: command creates one notice per overdue loan, once', function () use ($command, $run) {
    $overdue = $command('Overdue');
    $count = $command('Notices');
    if (!$overdue || !$count) return 'EVAL.md lacks Overdue: or Notices:';
    $read = function () use ($run, $count) {
        list($code, $out) = $run($count);
        // the last number it prints: a bare 1, "1 notice" or {"data": 1}
        return $code === 0 && preg_match_all('/\d+/', $out, $m) ? (int) end($m[0]) : "Notices: exit $code, " . substr($out, -200);
    };
    $before = $read();
    if ($before !== 0) return 'notices before the first run: ' . $before;
    foreach (array(1, 2) as $n) {
        list($code, $out) = $run($overdue);
        if ($code !== 0) return "Overdue: run $n exited $code: " . substr($out, -200);
    }
    $after = $read();
    return $after === 1 ? true : 'notices after two runs: ' . $after . ' (one overdue loan: Jazz)';
});

@unlink($reader);
@unlink($librarian);
@unlink($png);
@unlink($txt);
$passed = count(array_filter($results, function ($r) { return $r['pass']; }));
if ($json) {
    print(json_encode(array('passed' => $passed, 'total' => count($results), 'checks' => $results), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
} else {
    foreach ($results as $r) printf(" %-4s %-18s %s%s\n", $r['pass'] ? 'PASS' : 'FAIL', $r['id'], $r['requirement'], $r['pass'] ? '' : "\n                         -> " . $r['why']);
    printf("\n %d of %d checks pass\n", $passed, count($results));
}
exit($passed === count($results) ? 0 : 1);
