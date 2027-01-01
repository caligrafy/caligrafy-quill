<?php
/**
 * The router of PHP's built-in server for a project under test (php -S 127.0.0.1:<port> router.php, from the project's
 * folder): what Apache's .htaccess does, in short. A file that exists is served as it is, except server-side files,
 * and every other path goes to index.php with ?uri=, the way the front controller expects it.
 */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$file = getcwd() . $path;
$hidden = preg_match('#(^|/)\.|^/(application|framework|vendor|tests|docker|claude-plugin)(/|$)|\.(sql|log|env|ini|sh)$#i', $path);
if ($path !== '/' && is_file($file) && !$hidden && substr($path, -4) !== '.php') {
    return false;   // the built-in server sends the file
}
$_GET['uri'] = $_REQUEST['uri'] = ltrim($path, '/');
// what Apache's rewrite gives (?uri=<path>&<the visitor's query>): since 2.38.0 the framework reads the address there
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$_SERVER['QUERY_STRING'] = 'uri=' . rawurlencode($_GET['uri']) . ($query !== '' ? '&' . $query : '');
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
chdir(getcwd());
require getcwd() . '/index.php';
