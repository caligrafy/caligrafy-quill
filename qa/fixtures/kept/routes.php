<?php
// Routes of qa/tests/leak_tests.php: pages that print everything they know of who asks, the careless ones marked public
use Caligrafy\HttpCache;
use Caligrafy\Route;

$who = function () {
    return array('agent' => $_SERVER['HTTP_USER_AGENT'] ?? null, 'referer' => $_SERVER['HTTP_REFERER'] ?? null, 'anything' => $_SERVER['HTTP_X_ANYTHING'] ?? null,
        'language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null, 'for' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null, 'cookies' => $_COOKIE,
        'token' => $_SERVER['HTTP_AUTHORIZATION'] ?? null, 'q' => $_GET['q'] ?? null, 'body' => file_get_contents('php://input'), 'made' => microtime(true));
};
$say = function (array $data) { header('Content-Type: application/json'); echo json_encode($data); };
// public: kept for 2 seconds, whatever it prints
Route::get('/kept/public/{id}', function () use ($who, $say) { HttpCache::publicFor(2); $say($who()); });
// not marked, or marked and then something of the visitor
Route::get('/kept/plain', function () use ($who, $say) { $say($who()); });
Route::get('/kept/session', function () use ($who, $say) { HttpCache::publicFor(60); session('cart', $_GET['q'] ?? 'x'); $say($who()); });
Route::get('/kept/cookie', function () use ($who, $say) { HttpCache::publicFor(60); setcookie('mine', 'x'); $say($who()); });
Route::get('/kept/private', function () use ($who, $say) { HttpCache::publicFor(60); HttpCache::keepPrivate(); $say($who()); });
Route::get('/kept/missing', function () use ($who, $say) { HttpCache::publicFor(60); http_response_code(404); $say($who()); });
Route::get('/kept/varies', function () use ($who, $say) { header('Cache-Control: public, max-age=60'); header('Vary: User-Agent'); $say($who()); });
Route::get('/kept/large', function () { HttpCache::publicFor(60); echo str_repeat('0123456789abcdef', 80000); });
Route::get('/kept/long', function () { HttpCache::publicFor(60); for ($i = 0; $i < 4000; $i++) { echo "line $i of a page sent in pieces\n"; if ($i % 500 === 0) { flush(); } } });
Route::get('/kept/either', function () use ($say) { HttpCache::publicFor(60); if (request()->wantsJson()) { $say(array('kind' => 'json')); } else { echo 'kind html'; } });
Route::post('/kept/echo', function () use ($say) { $body = file_get_contents('php://input'); $say(array('length' => strlen($body), 'md5' => md5($body))); });
