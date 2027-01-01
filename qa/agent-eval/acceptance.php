<?php
error_reporting(E_ALL & ~E_DEPRECATED);
/**
 * The acceptance tests of the Bookshelf spec (spec/bookshelf.md), run against the application over HTTP only, so the
 * same tests judge any framework. Each requirement passes or fails with its reason; nothing here knows how the app
 * was written.
 *
 *   php acceptance.php --base http://127.0.0.1:8471 --read <token books:read> --write <token books:write> [--json]
 *
 * Exit 0 when every check passes, 1 otherwise.
 */

$opt = array('base' => '', 'read' => '', 'write' => '');
for ($i = 1; $i < count($argv); $i++) {
    if (substr($argv[$i], 0, 2) === '--' && isset($argv[$i + 1]) && array_key_exists(substr($argv[$i], 2), $opt)) $opt[substr($argv[$i], 2)] = $argv[++$i];
}
$json = in_array('--json', $argv, true);
$base = rtrim($opt['base'], '/');
if ($base === '') {
    fwrite(STDERR, "Usage: php acceptance.php --base <url> --read <token> --write <token> [--json]\n");
    exit(2);
}

const TITLES = array('Pride and Prejudice', 'Emma', 'Nineteen Eighty-Four', 'Animal Farm', 'Beloved');
const AUTHORS = array('Jane Austen', 'George Orwell', 'Toni Morrison');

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
    if (curl_errno($ch)) $out['error'] = curl_error($ch);
    return $out;
}

function api($method, $path, $token = null, $data = null)
{
    global $base;
    $headers = array('Accept: application/json');
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    if ($data !== null) $headers[] = 'Content-Type: application/json';
    return http($method, $base . $path, $headers, $data === null ? null : json_encode($data));
}

/** The first list of rows with a title found anywhere in a decoded JSON answer */
function books($decoded)
{
    if (!is_array($decoded)) return null;
    if ($decoded && array_is_list($decoded) && is_array($decoded[0] ?? null) && isset($decoded[0]['title'])) return $decoded;
    foreach ($decoded as $value) {
        $found = books($value);
        if ($found !== null) return $found;
    }
    return null;
}

function text($html)
{
    return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// --- the data, through the API (other checks need the ids) ---------------------------------------------------------
$list = api('GET', '/api/books');
$rows = books(json_decode($list['body'], true)) ?? array();
$byTitle = array();
foreach ($rows as $row) $byTitle[$row['title']] = $row;

check('data.seed', 'the 3 authors and 5 books are seeded', function () use ($rows, $byTitle) {
    if (!$rows) return 'GET /api/books gave no list of books';
    $missing = array_diff(TITLES, array_keys($byTitle));
    return $missing ? 'missing: ' . implode(', ', $missing) : true;
});

// --- pages ----------------------------------------------------------------------------------------------------------
$page = http('GET', $base . '/books', array('Accept: text/html'));
check('page.list', 'GET /books lists every title with its author', function () use ($page) {
    if ($page['status'] !== 200) return "status {$page['status']}";
    $text = text($page['body']);
    $missing = array_merge(array_filter(TITLES, function ($t) use ($text) { return strpos($text, $t) === false; }),
        array_filter(AUTHORS, function ($a) use ($text) { return strpos($text, $a) === false; }));
    return $missing ? 'not on the page: ' . implode(', ', $missing) : true;
});
check('page.links', 'each title links to /books/{id}', function () use ($page) {
    preg_match_all('#href=["\']([^"\']*/books/(\d+))["\']#', $page['body'], $m);
    return count(array_unique($m[2])) >= 5 ? true : 'found ' . count(array_unique($m[2])) . ' links to /books/{id}';
});
check('page.show', 'GET /books/{id} shows the title, the year and the author', function () use ($byTitle, $base) {
    $id = $byTitle['Emma']['id'] ?? null;
    if (!$id) return 'no id for Emma from the API';
    $r = http('GET', "$base/books/$id", array('Accept: text/html'));
    if ($r['status'] !== 200) return "status {$r['status']}";
    $text = text($r['body']);
    foreach (array('Emma', '1815', 'Jane Austen') as $s) if (strpos($text, $s) === false) return "'$s' is not on the page";
    return true;
});
check('page.404', 'an unknown id answers 404', function () use ($base) {
    $r = http('GET', "$base/books/987654", array('Accept: text/html'));
    return $r['status'] === 404 ? true : "status {$r['status']}";
});

// --- sign-in and the form ------------------------------------------------------------------------------------------
$jar = tempnam(sys_get_temp_dir(), 'eval-jar');
check('form.guest', 'a visitor who is not signed in is sent to the sign-in page', function () use ($base) {
    $r = http('GET', $base . '/books/new', array('Accept: text/html'));
    $to = $r['headers']['location'] ?? '';
    return in_array($r['status'], array(301, 302, 303, 307), true) && preg_match('#log-?in|sign-?in#i', $to) ? true : "status {$r['status']}" . ($to ? ", to $to" : '');
});
/** Signs in through the form at /login: the password field, the other text or email field, and the hidden ones */
$signedIn = (function () use ($base, $jar) {
    $page = http('GET', $base . '/login', array('Accept: text/html'), null, $jar);
    if ($page['status'] !== 200 || !preg_match('#<form\b[^>]*>(.*?)</form>#is', $page['body'], $f)) return "GET /login: status {$page['status']}, no form";
    $action = preg_match('#<form\b[^>]*action=["\']([^"\']*)["\']#i', $f[0], $a) ? html_entity_decode($a[1]) : '/login';
    $body = array();
    preg_match_all('#<input\b([^>]*)>#i', $f[1], $tags);
    foreach ($tags[1] as $attrs) {
        if (!preg_match('#\bname=["\']([^"\']+)["\']#i', $attrs, $n)) continue;
        $type = preg_match('#\btype=["\']([^"\']+)["\']#i', $attrs, $t) ? strtolower($t[1]) : 'text';
        $value = preg_match('#\bvalue=["\']([^"\']*)["\']#i', $attrs, $v) ? html_entity_decode($v[1]) : '';
        if ($type === 'password') $value = 'bookshelf-eval-1';
        elseif (in_array($type, array('text', 'email'), true)) $value = 'reader@example.test';
        elseif ($type === 'checkbox' || $type === 'submit') continue;
        $body[$n[1]] = $value;
    }
    $url = preg_match('#^https?://#', $action) ? $action : $base . '/' . ltrim($action, '/');
    $r = http('POST', $url, array('Accept: text/html', 'Content-Type: application/x-www-form-urlencoded'), http_build_query($body), $jar);
    $after = http('GET', $base . '/books/new', array('Accept: text/html'), null, $jar);
    return $after['status'] === 200 ? true : "signed in with status {$r['status']}, then GET /books/new answered {$after['status']}";
})();
check('auth.signin', 'the seeded person signs in at /login', function () use ($signedIn) { return $signedIn; });
$form = http('GET', $base . '/books/new', array('Accept: text/html'), null, $jar);
$fields = array();
$action = '/books';
$authorId = null;
if ($form['status'] === 200 && preg_match('#<form\b[^>]*>(.*?)</form>#is', $form['body'], $f)) {
    if (preg_match('#<form\b[^>]*action=["\']([^"\']*)["\']#i', $f[0], $a)) $action = html_entity_decode($a[1]);
    preg_match_all('#<(input|textarea|select)\b([^>]*)>#i', $f[1], $tags, PREG_SET_ORDER);
    foreach ($tags as $tag) {
        if (!preg_match('#\bname=["\']([^"\']+)["\']#i', $tag[2], $n)) continue;
        $value = preg_match('#\bvalue=["\']([^"\']*)["\']#i', $tag[2], $v) ? html_entity_decode($v[1]) : '';
        $fields[$n[1]] = $value;
    }
    if (preg_match('#<option\b[^>]*value=["\']([^"\']+)["\'][^>]*>\s*Jane Austen\s*</option>#i', $f[1], $o)) $authorId = $o[1];
}
if ($authorId === null) {
    // the API may give it
    foreach ($rows as $row) if (($row['title'] ?? '') === 'Emma' && isset($row['author_id'])) $authorId = $row['author_id'];
}
$name = function ($part) use ($fields) {
    foreach (array_keys($fields) as $field) if (stripos($field, $part) !== false) return $field;
    return null;
};
$post = function (array $values, $withToken = true) use ($fields, $action, $base, $jar) {
    $body = array();
    foreach ($fields as $field => $value) {
        if (!$withToken && in_array(strtolower($field), array('_token', 'csrf', '_csrf', 'csrf_token', 'authenticity_token'), true)) continue;
        $body[$field] = $value;
    }
    $body = array_merge($body, $values);
    $url = preg_match('#^https?://#', $action) ? $action : $base . '/' . ltrim($action, '/');
    return http('POST', $url, array('Accept: text/html', 'Content-Type: application/x-www-form-urlencoded'), http_build_query($body), $jar);
};
$count = function () use ($opt) {
    return count(books(json_decode(api('GET', '/api/books')['body'], true)) ?? array());
};

check('form.create', 'the form at /books/new adds a book and redirects to /books', function () use ($form, $fields, $name, $post, $authorId, $count) {
    if ($form['status'] !== 200 || !$fields) return "GET /books/new: status {$form['status']}, " . count($fields) . ' fields';
    if (!$name('title') || !$name('year') || !$name('author')) return 'the form lacks a title, year or author field: ' . implode(', ', array_keys($fields));
    if ($authorId === null) return 'no option for Jane Austen in the form';
    $before = $count();
    $r = $post(array($name('title') => 'Mansfield Park', $name('year') => '1814', $name('author') => $authorId) + ($name('summary') ? array($name('summary') => 'Fanny Price.') : array()));
    if (!in_array($r['status'], array(301, 302, 303), true)) return "status {$r['status']}, not a redirect";
    if (!preg_match('#/books/?$#', parse_url($r['headers']['location'] ?? '', PHP_URL_PATH) ?? '')) return 'redirects to ' . ($r['headers']['location'] ?? 'nowhere');
    return $count() === $before + 1 ? true : 'no book was added';
});
check('form.invalid', 'an empty title shows the form again with a message and adds nothing', function () use ($fields, $name, $post, $authorId, $count, $base, $jar) {
    if (!$name('title')) return 'no form';
    $before = $count();
    $r = $post(array($name('title') => '', $name('year') => '1814', $name('author') => (string) $authorId));
    if (in_array($r['status'], array(301, 302, 303), true)) {
        $to = $r['headers']['location'] ?? '';
        if (preg_match('#/books/?$#', parse_url($to, PHP_URL_PATH) ?? '')) return 'redirects to /books as if it worked';
        $r = http('GET', preg_match('#^https?://#', $to) ? $to : $base . '/' . ltrim($to, '/'), array('Accept: text/html'), null, $jar);
    }
    if ($count() !== $before) return 'a book was added';
    return stripos(text($r['body']), 'title') !== false && preg_match('#<form#i', $r['body']) ? true : 'the form with a message about the title is not shown';
});
check('form.csrf', 'the form refuses a post without its protection token', function () use ($fields, $name, $post, $authorId, $count) {
    if (!$name('title')) return 'no form';
    $hasToken = (bool) array_intersect(array_map('strtolower', array_keys($fields)), array('_token', 'csrf', '_csrf', 'csrf_token', 'authenticity_token'));
    if (!$hasToken) return 'the form has no hidden token field';
    $before = $count();
    $post(array($name('title') => 'Forged', $name('year') => '1900', $name('author') => (string) $authorId), false);
    return $count() === $before ? true : 'a book was added without the token';
});

// --- the API --------------------------------------------------------------------------------------------------------
check('api.auth', 'POST /api/books without a token answers 401', function () use ($authorId) {
    $r = api('POST', '/api/books', null, array('title' => 'No token', 'published_year' => 1900, 'author_id' => (int) $authorId));
    return $r['status'] === 401 ? true : "status {$r['status']}";
});
check('api.list', 'GET /api/books gives id, title, published_year and the author\'s name', function () use ($list, $rows) {
    if ($list['status'] !== 200) return "status {$list['status']}";
    foreach ($rows as $row) {
        foreach (array('id', 'title', 'published_year') as $key) if (!array_key_exists($key, $row)) return "a book without $key";
    }
    $emma = array_values(array_filter($rows, function ($r) { return $r['title'] === 'Emma'; }))[0] ?? null;
    return $emma && strpos(json_encode($emma), 'Jane Austen') !== false ? true : 'Emma comes without its author\'s name';
});
check('api.create', 'POST /api/books with books:write adds a book', function () use ($opt, $authorId) {
    $r = api('POST', '/api/books', $opt['write'], array('title' => 'Persuasion', 'published_year' => 1817, 'author_id' => (int) $authorId));
    if (!in_array($r['status'], array(200, 201), true)) return "status {$r['status']}: " . substr($r['body'], 0, 200);
    return strpos($r['body'], 'Persuasion') !== false ? true : 'the answer is not the new book';
});
check('api.invalid_title', 'a missing title answers 422 naming title', function () use ($opt, $authorId) {
    $r = api('POST', '/api/books', $opt['write'], array('published_year' => 1817, 'author_id' => (int) $authorId));
    return $r['status'] === 422 && stripos($r['body'], 'title') !== false ? true : "status {$r['status']}: " . substr($r['body'], 0, 200);
});
check('api.invalid_year', 'a year of 1200 answers 422', function () use ($opt, $authorId) {
    $r = api('POST', '/api/books', $opt['write'], array('title' => 'Too old', 'published_year' => 1200, 'author_id' => (int) $authorId));
    return $r['status'] === 422 ? true : "status {$r['status']}";
});
check('api.scope', 'a books:read token cannot add a book (403)', function () use ($opt, $authorId) {
    $r = api('POST', '/api/books', $opt['read'], array('title' => 'Not allowed', 'published_year' => 1900, 'author_id' => (int) $authorId));
    return $r['status'] === 403 ? true : "status {$r['status']}";
});

// --- MCP ------------------------------------------------------------------------------------------------------------
/** A JSON-RPC call to /mcp; answers in JSON or in a text/event-stream are both read */
function mcp($token, $method, $params = array(), &$session = null, $id = 1)
{
    global $base;
    $headers = array('Content-Type: application/json', 'Accept: application/json, text/event-stream', 'Authorization: Bearer ' . $token,
        'MCP-Protocol-Version: 2025-06-18');
    if ($session) $headers[] = 'Mcp-Session-Id: ' . $session;
    $message = array('jsonrpc' => '2.0', 'method' => $method, 'params' => (object) $params);
    if ($id !== null) $message['id'] = $id;
    $r = http('POST', $base . '/mcp', $headers, json_encode($message));
    if (!empty($r['headers']['mcp-session-id'])) $session = $r['headers']['mcp-session-id'];
    $body = $r['body'];
    if (preg_match_all('/^data:\s*(.+)$/m', $body, $m)) $body = end($m[1]);
    return array('status' => $r['status'], 'message' => json_decode($body, true));
}
function mcpSession($token)
{
    $session = null;
    mcp($token, 'initialize', array('protocolVersion' => '2025-06-18', 'capabilities' => (object) array(), 'clientInfo' => array('name' => 'bookshelf-eval', 'version' => '1')), $session);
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
    $text = json_encode($m['result'] ?? null);
    return array(!empty($m['result']['isError']), $text);
}

check('mcp.list', 'tools/list offers list_books and create_book', function () use ($opt) {
    // with a books:write token: a server may list only the tools the token can call
    $session = mcpSession($opt['write']);
    $r = mcp($opt['write'], 'tools/list', array(), $session, 2);
    $names = array_column($r['message']['result']['tools'] ?? array(), 'name');
    $missing = array_diff(array('list_books', 'create_book'), $names);
    return $missing ? "status {$r['status']}, missing: " . implode(', ', $missing) . ' (tools: ' . implode(', ', $names) . ')' : true;
});
check('mcp.list_books', 'list_books returns the books', function () use ($opt) {
    list($refused, $text) = tool($opt['read'], 'list_books', array());
    return !$refused && strpos($text, 'Beloved') !== false ? true : substr($text, 0, 200);
});
check('mcp.create_book', 'create_book adds a book with a books:write token', function () use ($opt, $authorId) {
    list($refused, $text) = tool($opt['write'], 'create_book', array('title' => 'Sense and Sensibility', 'published_year' => 1811, 'author_id' => (int) $authorId));
    return !$refused && strpos($text, 'Sense and Sensibility') !== false ? true : substr($text, 0, 200);
});
check('mcp.invalid', 'create_book without a title is an error', function () use ($opt, $authorId) {
    list($refused, $text) = tool($opt['write'], 'create_book', array('published_year' => 1811, 'author_id' => (int) $authorId));
    return $refused ? true : 'accepted: ' . substr($text, 0, 200);
});
check('mcp.scope', 'create_book is refused with a books:read token', function () use ($opt, $authorId) {
    list($refused, $text) = tool($opt['read'], 'create_book', array('title' => 'Not allowed', 'published_year' => 1900, 'author_id' => (int) $authorId));
    return $refused ? true : 'accepted: ' . substr($text, 0, 200);
});

@unlink($jar);
$passed = count(array_filter($results, function ($r) { return $r['pass']; }));
if ($json) {
    print(json_encode(array('passed' => $passed, 'total' => count($results), 'checks' => $results), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
} else {
    foreach ($results as $r) printf(" %-4s %-18s %s%s\n", $r['pass'] ? 'PASS' : 'FAIL', $r['id'], $r['requirement'], $r['pass'] ? '' : "\n                         -> " . $r['why']);
    printf("\n %d of %d checks pass\n", $passed, count($results));
}
exit($passed === count($results) ? 0 : 1);
