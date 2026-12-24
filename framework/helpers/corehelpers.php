<?php

/**
 * Generate encryption key
 * @return string the encryption key
 * @author Dory A.Azar 
 * @version 1.0
 */

use Caligrafy\Auth;
use Caligrafy\Controller;
use Caligrafy\CryptoPayment;
use Caligrafy\Errors;
use Caligrafy\Framework;
use Caligrafy\Loader;
use Caligrafy\Mail;
use Caligrafy\Model;
use Caligrafy\Payment;
use Caligrafy\Request;
use Caligrafy\Route;
use Caligrafy\Validator;
use Caligrafy\View;
use Caligrafy\Database;
use \Exception as Exception;

function generateKey($size = 32)
{
    return base64_encode(openssl_random_pseudo_bytes($size));
}

function generateToken($size = 12) {
    return bin2hex(random_bytes($size));
}

/**
 * Encryption and Decryption methods used for key identification of entities
 * @param string $action to specify whether it is an ecryption or decryption
 * @param string $string to specify the field that needs to be encrypted or decrypted
 * @return string of the encrypted or decrypted field
 * @author Dory A.Azar 
 * @version 1.0
 */
function encryptDecrypt($action, $data, $key = APP_KEY) {
    $output = false;
    $encrypt_method = "AES-256-CBC";
    // Remove the base64 encoding from our key
    $encryption_key = base64_decode($key);
    
    
    if( $action == 'encrypt' ) {
        // Generate an initialization vector
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($encrypt_method));
        // Encrypt the data using AES 256 encryption in CBC mode using our encryption key and initialization vector.
        $encrypted = openssl_encrypt($data, $encrypt_method, $encryption_key, 0, $iv);
        // The $iv is just as important as the key for decrypting, so save it with our encrypted data using a unique separator (::)
        $output = base64_encode($encrypted . '::' . $iv);
    }
    else if( $action == 'decrypt' ){
        // To decrypt, split the encrypted data from our IV - our unique separator used was "::"
        $decrypted = explode('::', base64_decode($data), 2);
        if (sizeof($decrypted) == 2) {
            list($encrypted_data, $iv) = $decrypted;
            $output = openssl_decrypt($encrypted_data, $encrypt_method, $encryption_key, 0, $iv);
        }    
    }
    
    return $output;
}


 /**
 * Checks if a session expired and if it is the session is terminated
 * @param int $time passes a time argument to override the default session_expiration_time if needed
 * @author Dory A.Azar
 * @version 1.0
 */	
function isSessionExpired($time = SESSION_EXPIRATION_TIME) {
    $expired = false;
    // Expire session within SESSION_EXPIRATION_TIME minutes of inactivity
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $time)) {
        $expired = true;
    }
    return $expired;
}

/**
 * Saves forms in a session array
 * @param array $input_data of all variables saved in form
 * @param string $session_variable identifies the session array where data should be saved
 * @param boolean returns true if save is successful
 * @author Dory A.Azar 
 * @version 1.0
 */	
function saveInSession($input_data, $session_variable) {
    $result = false;
    if (!empty($input_data) || isset($input_data)) {
    $_SESSION[$session_variable] = $input_data;
        $result = true;
    }
    return $result;
}

/**
 * Clears data from a specific session variable
 * @param string $session_variable identifies the session array where data has been saved
 * @param boolean returns true if save is successful
 * @author Dory A.Azar 
 * @version 1.0
 */	
function clearFromSession($session_variable) 
{
    $result = false;
    if (!empty($_SESSION[$session_variable]) || isset($_SESSION[$session_variable])) {
    unset($_SESSION[$session_variable]);
        $result = true;
    }
    return $result;
}


/**
 * Gets/Sets script from session by key name
 * @param string $key defines the keyname to look for in the session variables
 * @author Dory A.Azar 
 * @version 1.0
 */	
function scripts($key, $value = null)
{
    if ($value !== null) {
        $_SESSION['scripts'][$key] = $value;
    }
    return $_SESSION['scripts'][$key]?? null;
}

/**
 * The link to the web app manifest (public/manifest.webmanifest), printed once per page whatever prints it (2.42.0):
 * site.pug, layoutblocks.pug and the shared module metadata.pug all call it, so a layout of the project's own that
 * includes ../modules/metadata gets it too. Without it a browser cannot install the site nor, on an iPhone, add it to
 * the Home Screen as an app, which web push needs there (G208). '' when the file does not exist or it was printed
 */
function manifest_link()
{
    static $printed = false;
    if ($printed || !is_file((defined('PUBLIC_PATH') ? PUBLIC_PATH : 'public/') . 'manifest.webmanifest')) {
        return '';
    }
    $printed = true;
    return '<link rel="manifest" href="' . htmlspecialchars((session('home') ?? '/') . 'public/manifest.webmanifest', ENT_QUOTES) . '">';
}

/**
 * URL of the override stylesheet of the design style selected in .env (DESIGN_STYLE), loaded after the Caligrafy
 * stylesheets; '' for Caligrafy's own look (empty setting, unknown style or stylesheet not written yet)
 */
function design_stylesheet()
{
    return class_exists('Caligrafy\\Designs') ? Caligrafy\Designs::stylesheetUrl($_SESSION['public'] ?? '', defined('ROOT') ? rtrim(ROOT, DIRECTORY_SEPARATOR) : '.') : '';
}

/**
 * The import map of the site's script modules (2.33.0): every .js under public/js at an address versioned by its
 * modification time, so what a page's script imports ('./app.js', '../capabilities.js') is never an old copy a browser
 * kept. Printed in the head, before any module script: != importmap(). A page has one import map: its own entries (a
 * bare name such as 'three' for a library it bundles) are given here, importmap(['three' => $home . 'public/js/three.js'])
 * (2.33.1), never in a second script(type='importmap'), which browsers that do not merge maps ignore
 */
function importmap(array $own = array())
{
    return class_exists('Caligrafy\\Modules') && defined('PUBLIC_PATH') ? Caligrafy\Modules::tag($_SESSION['public'] ?? '', PUBLIC_PATH, $own) : '';
}

/**
 * Gets the copyright signature from session
 * @author Dory A.Azar 
 * @version 1.0
 */	
function copyright($value = null)
{
    if ($value !== null) {
        $_SESSION['copyright'] = $value;
    }
    return $_SESSION['copyright']?? '';
}

/**
 * Gets/Sets the keywords 
 * @author Dory A.Azar 
 * @version 1.0
 */	
function keywords($value = null)
{
    if ($value !== null) {
        $_SESSION['keywords'] = $value;
    }
    return $_SESSION['keywords']?? '';
}

/**
 * Gets/Sets a metadata variable by key
 * @author Dory A.Azar 
 * @version 1.0
 */	
function metadata($pairs = array())
{
    foreach ((array)$pairs as $key => $value) {
        if ($value !== null) {
            $_SESSION['metadata'][$key] = $value;
        }   
    }
    return $_SESSION['metadata']?? null;
}

/**
 * Gets/Sets a session variable by key
 * @author Dory A.Azar 
 * @version 1.0
 */	
function session($key, $value = null)
{
    // the CSRF token handed to a page, or a value to keep: the session must exist (2.19.0, initialize.php)
    if (caligrafySessionNeeded($key, $value, caligrafySessionReady())) {
        caligrafySessionStart();
    }
    if ($value !== null) {
        $_SESSION[$key] = $value;
    }
    return $_SESSION[$key]?? null;
}

/**
 * Whether session($key, $value) needs the session started (2.19.0): reading the CSRF token always does (it is handed
 * to a page or a client), a write does once the request's settings ran ($ready, caligrafySessionSnapshot()). The
 * settings (coresettings.php, config.php) write scripts, metadata, keywords... on every request: they stay in memory.
 */
function caligrafySessionNeeded($key, $value, $ready)
{
    if ($key === 'token') {
        return true;
    }
    return $value !== null && $ready;
}

/**
 * Whether the request's settings ran (caligrafySessionSnapshot() was called)
 */
function caligrafySessionReady()
{
    return !empty($GLOBALS['__caligrafy_session_ready']);
}

/**
 * Whether a request that came without a session cookie must save its session when it ends (2.19.0): it changed
 * $_SESSION after the snapshot, or its output carries the CSRF token (a form posts it back)
 */
function caligrafySessionMustSave($snapshot, array $session, $output)
{
    if (serialize($session) !== $snapshot) {
        return true;
    }
    $token = (string) ($session['token'] ?? '');
    return $token !== '' && $output !== null && strpos((string) $output, $token) !== false;
}

/**
 * Starts the session of a request that came without a session cookie (2.19.0): the values this request already put in
 * $_SESSION are kept. True when the session is active.
 */
function caligrafySessionStart()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return true;
    }
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return false;
    }
    $pending = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : array();
    if (!@session_start()) {
        $_SESSION = $pending;
        return false;
    }
    $_SESSION = array_merge($_SESSION, $pending);
    return true;
}

/**
 * What the session holds once the settings ran (config.php sets metadata, keywords...): a request that changes it
 * afterwards, or whose page carries the CSRF token, gets its session saved (caligrafySessionShutdown)
 */
function caligrafySessionSnapshot()
{
    $GLOBALS['__caligrafy_session_ready'] = true;    // from now on session($key, $value) starts the session
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    $GLOBALS['__caligrafy_session_snapshot'] = serialize($_SESSION ?? array());
    register_shutdown_function('caligrafySessionShutdown');
}

function caligrafySessionShutdown()
{
    if (session_status() === PHP_SESSION_ACTIVE || !isset($GLOBALS['__caligrafy_session_snapshot'])) {
        return;
    }
    $session = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : array();
    $output = ob_get_level() > 0 ? ob_get_contents() : null;
    if (caligrafySessionMustSave($GLOBALS['__caligrafy_session_snapshot'], $session, $output)) {
        caligrafySessionStart();       // the session is written when the request ends
    }
}

/**
 * Generic view function that instantiates a View class
 * @author Dory A.Azar 
 * @version 1.0
 */	
function view($viewName, $viewData = array())
{
    return new View($viewName, $viewData);
}

/**
 * Generic view function that instantiates a View class
 * @author Dory A.Azar 
 * @version 1.0
 */	
function api($viewData = array())
{
    return new View(null, $viewData);
}

/**
 * Looks for a key in a multidimensional array
 * @param array define the array to be searched
 * @param string defines the key to be searched
 * @return boolean if at least one instance is found
 * @author Dory A.Azar 
 * @version 1.0
 */

function findKey($array, $keySearch)
{
    // check if it's even an array
    if (!is_array($array)) return false;
    // key exists
    if (array_key_exists($keySearch, $array)) return true;
    // key isn't in this array, go deeper
    foreach($array as $key => $val)
    {
        // return true if it's found
        if (findKey($val, $keySearch)) return true;
    }
    return false;
}


/**
 * Filters the result depending on package chosen
 * @param int $array defines the array to be filtered
 * @param array $allowed defines what the package allows
 * @return array the filtered results
 * @author Dory A.Azar 
 * @version 1.0
 */

function recursive_filter(&$array, $allowed) {
    foreach($array as $key => &$value) {
        if (!is_array($value)) {
            if (!(in_array($key, $allowed))) {
                unset($array[$key]);
            }
        } else {
            recursive_filter($value, $allowed);
            if (sizeof($value) == 0) {
                unset($array[$key]);
            }
        }
    }
    return $array;
}

/**
 * Define constants from 2D array
 * @param array defines the array to turn into constant definition
 * @return boolean if action was executed
 */

function loadConstantFromArray($array) {
    $result = true;
    if (!is_array($array) || empty($array)) {
        $result = false;
    }
    array_map(function($k, $v){ 
        if (!defined($k))
            define($k, $v); 
    }, array_keys($array), array_values($array));
    return $result;
}

/**
 * Terminates a session
 * @param $url to redirect the user upon session termination
 * @author Dory A.Azar 
 * @version 1.0
 */	

function terminateSession($url)
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_unset();
    } else {
        $_SESSION = array();
    }
    header('Location: '.$url);
}


/**
 * Function that gets all the super global variables needed for a page to function
 * @param string $superGlobal determines which super variable to fetch information from
 * @return array $result returns an array of all the fetched information desired
 * @version 1.0
 */	

function getGlobalInformation($superGlobal = 'session')
{
    $result = array();
	switch ($superGlobal) {
	    case 'post':
			$result = $_POST;
			unset($_POST);
			break;
	    case 'get':
			$result = $_GET;
			unset($_GET);
			break;
	    case 'files':
			$result = $_FILES;
			unset($_FILES);
			break;
	    default:
			$result = $_SESSION;
			break;
		    
	}
    return $result;
}


/**
 * Default list of file extensions accepted by uploadFile()
 * Executable or scriptable types (php, phtml, phar, cgi, js, html, svg...) are never accepted
 */
define('DEFAULT_UPLOAD_EXTENSIONS', array(
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'ico', 'heic',
    'pdf', 'txt', 'csv', 'md', 'rtf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
    'mp3', 'wav', 'ogg', 'm4a', 'mp4', 'mov', 'webm', 'avi',
    'zip', 'json'
));

/**
 * Checks if a file name has an extension that can safely be uploaded
 * @param string $filename the original file name
 * @param array $allowedExtensions the allowed extensions. Defaults to DEFAULT_UPLOAD_EXTENSIONS
 * @return boolean true if the extension is allowed
 */
function isAllowedUpload($filename, $allowedExtensions = null)
{
    $extension = strtolower(pathinfo((string)$filename, PATHINFO_EXTENSION));
    $allowed = array_map('strtolower', $allowedExtensions?? DEFAULT_UPLOAD_EXTENSIONS);
    $neverAllowed = '/^(php\d*|phtml|pht|phar|phps|cgi|pl|py|sh|asp|aspx|jsp|htaccess|htpasswd|ini|svg|svgz|html?|xhtml|js|mjs|exe|bat)$/';
    return $extension !== '' && in_array($extension, $allowed, true) && !preg_match($neverAllowed, $extension);
}

/**
 * Uploads a file from a form into the server
 * @param array $picture defines the file attributes array (an entry of $_FILES)
 * @param array $allowedExtensions the allowed extensions. Defaults to DEFAULT_UPLOAD_EXTENSIONS
 * @return string the resulting public URL of the uploaded file, or '' if the file was refused or could not be moved
 * @author Dory A.Azar 
 * @version 1.0
 */

function uploadFile($picture, $allowedExtensions = null)
{
	$resultUrl = '';

    if (empty($picture) || !isset($picture['name'], $picture['tmp_name']) || (isset($picture['error']) && $picture['error'] != 0 )) {
        return $resultUrl;
    }
    
    // refuse executable or unknown extensions
    if (!isAllowedUpload($picture['name'], $allowedExtensions)) {
        return $resultUrl;
    }

    //generate a new filename 
    $extension = strtolower(pathinfo($picture['name'], PATHINFO_EXTENSION));
    $newfilename = generateToken(12).".".$extension;

    // specify the new document location
    $permanentLocation = UPLOAD_PATH.$newfilename;

    // proceed with the move and if successful return the public url to it
    if (move_uploaded_file($picture['tmp_name'], $permanentLocation)) {
        $resultUrl = $_SESSION['uploadsUrl'].$newfilename;
    }

	return $resultUrl;
}

/**
 * Deletes a file given its public path
 * @param string $url of the image public url
 * @return boolean of the result
 * @author Dory A.Azar 
 * @version 1.0
 */

function deleteFile($url) 
{
    $path = parse_url($url, PHP_URL_PATH);
    $filename = basename((string)$path);
    // never delete hidden files such as .htaccess or .gitignore
    if(!$filename || $filename[0] === '.' || !is_file(UPLOAD_PATH.$filename)) {
        return false;
    }
    return unlink(UPLOAD_PATH.$filename);
}


/**
 * Checks if a string is a json
 * @param string $string defines the string to be checked
 * @return boolean true if it is a json
 * @author Dory A.Azar 
 * @version 1.0
 */

function isJson($string)
{
	json_decode($string);
	return (json_last_error() == JSON_ERROR_NONE);
}


/**
 * Sanitizes a string from html tags
 * @param string $string defines the string to be sanitized
 * @return string the sanitized screen
 * @author Dory A.Azar 
 * @version 1.0
 */

function sanitize($string)
{
    return htmlentities($string, ENT_QUOTES, "UTF-8");
}


/**
 * Accessor to the request information
 * @return Request the request object information
 * @author Dory A.Azar 
 * @version 1.0
 */

function request()
{
    return new Request();
}


/**
 * Accessor connects a controller to the model
 * @return Model with connection to database established
 * @author Dory A.Azar 
 * @version 1.0
 */

function connect()
{
   return Database::connect();  
}


/**
 * Accessor to require more librairies and helpers classes and files
 * @author Dory A.Azar 
 * @version 1.0
 */

function import($filename)
{
   if(file_exists(LIB_PATH . $filename . '.php')) {
       require_once LIB_PATH . "$filename.php";
   } else if(file_exists(HELPER_PATH . $filename . '.php')) {
       require_once HELPER_PATH . "$filename.php";
   } else {
       throw new Exception(Errors::get(1002), 1002);
       exit;
   }
}


function parsePath($path)
{
    $pathArray = (isset($path) && $path !='/' && $path != '')? explode('/', preg_replace('/\s+/','', $path)) : array();
    return $pathArray;
}


/**
 * Accessor to the route information
 * @return String the route information
 * @author Dory A.Azar 
 * @version 1.0
 */

function currentRoute()
{
    return Route::$currentRoute;
}

/**
 * Accessor to the list of variables bound to the route
 * @return Array bound variables from the route
 * @author Dory A.Azar 
 * @version 1.0
 */
function currentBind() {
    return Route::$currentBind;
}

/**
 * Checks if strings starts with a character and removes it
 * @return String with the character removed
 * @author Dory A.Azar 
 * @version 1.0
 */

function startWith($haystack, $needle) {
    return substr($haystack, 0, strlen($needle)) === $needle;
}

/**
 * Checks if strings ends with a character and removes it
 * @return String with the character removed
 * @author Dory A.Azar 
 * @version 1.0
 */

function endWith($haystack, $needle) {
    $length = strlen($needle);
    return $length === 0 || substr($haystack, -$length) === $needle;
}

/**
 * Sanitizes the path by getting rid of beginning and ending slashes
 * @return String the new path without the slashes
 * @author Dory A.Azar 
 * @version 1.0
 */

function sanitizePath($path)
{
    $path = startWith($path, '/')? substr($path, 1) : $path;
    $path = endWith($path, '/')? substr($path, 0, -1) : $path;
    return $path;
}

function associate($controller, $modelname, $table) 
{
    return get_parent_class($controller) == 'Caligrafy\Controller'? $controller($modelname, $table) : false;
}

function bindRouteToVar($route, $uri, $pattern = ROUTE_ARG_PATTERN)
{
    $routeArray = parsePath($route);
    $uriArray = parsePath($uri);
           
    $bind = array();
    
    foreach($routeArray as $key => $value) {
       if (preg_match($pattern, preg_replace('/\s+/','', $value), $matches)) {
           if (sizeof($routeArray) == sizeof($uriArray)) {
                $bind[$matches[1]] = $uriArray[$key];   
           }
       } 
    }
    return $bind;
}


/**
 * Parses a path
 * @return parsed information
 * @author Dory A.Azar 
 * @version 1.0
 */
function parseRoute($path, $pattern = ROUTE_ARG_PATTERN)
{
    $matches = array();
    preg_match_all($pattern, preg_replace('/\s+/','', $path), $matches);
    if(!empty($matches) && sizeof($matches) < 2) {
       $matches = $matches[sizeof($matches) - 1];
    } else {
        $matches = array_combine($matches[1], $matches[2]);
    }
    return $matches;
}

/**
 * load all files in user-created directories and subdirectories
 * @author Dory A.Azar 
 * @version 1.0
 */
function _require_all($path, $depth=0) 
{
    $dirhandle = @opendir($path);
    if ($dirhandle === false) return;
    while (($file = readdir($dirhandle)) !== false) {
        if ($file !== '.' && $file !== '..') {
            $fullfile = $path . '/' . $file;
            if (is_dir($fullfile)) {
                _require_all($fullfile, $depth+1);
            } else if (strlen($fullfile)>4 && substr($fullfile,-4) == '.php') {
                require_once $fullfile;
            }
        }
    }

    closedir($dirhandle);
}   

/**
 * Singularizes regular plurals
 * @author Dory A.Azar 
 * @version 1.0
 */
function singularize($word) 
{
    return substr($word, 0, -1);
}

/**
 * Injects a hidden html input to change the method
 * @author Dory A.Azar 
 * @version 1.0
 */
function methodField($method)
{
    echo "<input type='hidden' name='_method' value='$method'>";
}

/**
 * Injects a csrf field into the form
 * @author Dory A.Azar 
 * @version 1.0
 */
function csrf()
{
    echo "<input type='hidden' name='_token' value='".session('token')."'>";
}

/**
 * The fields of a form a person must send (2.36.0): next to =csrf() in a form whose capability is declared human: true. A signed
 * token of when the page was shown, a trap field people never see and, when TURNSTILE_SITE_KEY and
 * TURNSTILE_SECRET_KEY are set, Cloudflare Turnstile. See Caligrafy\Human.
 */
function human()
{
    echo Caligrafy\Human::fields();
}

/**
 * The field errors a Route::form() sent back with the previous request (2.19.0): all of them, or one field's message
 * (null when it has none). In a view: if errors('title') / p.cq-field-error= errors('title')
 */
function errors($field = null)
{
    $errors = (array) Caligrafy\Flash::get('errors', array());
    return $field === null ? $errors : ($errors[$field] ?? null);
}

/**
 * What a field held when a Route::form() sent it back (2.19.0), else $default: input(name='title', value=old('title'))
 * Passwords and other secrets are never kept.
 */
function old($field, $default = '')
{
    $old = (array) Caligrafy\Flash::get('old', array());
    return array_key_exists($field, $old) ? $old[$field] : $default;
}

/**
 * A message of the previous request (2.19.0): flash('success') after a Route::form() 'flash', flash('error') after
 * invalid input; with a value, keeps a message for the next request
 */
function flash($key, $value = null)
{
    if ($value !== null) {
        Caligrafy\Flash::message($key, $value);
        return $value;
    }
    $messages = (array) Caligrafy\Flash::get('messages', array());
    return $messages[$key] ?? null;
}

/**
 * Method that authorizes a logged in user to perform actions
 * @author Dory A.Azar 
 * @version 1.0
 */
function authorize($user)
{
    return Auth::authorize($user);
}

/**
 * Method that checks if a session user is allowed to perform actions
 * @author Dory A.Azar 
 * @version 1.0
 */
function authorized()
{
    return Auth::authorized();
}

/**
 * Method used upon logout to unauthorize a user in session from performing actions
 * @author Dory A.Azar 
 * @version 1.0
 */
function unauthorize()
{
    return Auth::unauthorize();
}

/**
 * Method that retrieves the user currently logged in
 * @author Dory A.Azar 
 * @version 1.0
 */
function user()
{
    return Auth::user();
}

/**
 * Method that checks if the user in session has permissions to access 
 * @return boolean of whether or not the user is valid and allowed to perform actions
*/
function guard($permissionAttribute, $acceptedPermission, $loginUrl = '/login', $notAuthorized = '/notAuthorized')
{
    return Auth::guard($permissionAttribute, $acceptedPermission, $loginUrl, $notAuthorized);
}

/**
 * Method that logs the user out
*/  
function logout($redirectUrl = '/')
{
    return Auth::logout($redirectUrl);
}


/**
 * Method that instantiates the Claviska Simple Image library that manipulate pictures 
 * @author Dory A.Azar 
 * @version 1.0
 */
function imageCanva()
{
  try {
      // Return a new claviska image
      return new \claviska\SimpleImage();

    } catch(Exception $err) {
      // Handle errors
      echo $err->getMessage();
    }
}

/**
 * Loads a script into the UI
 * @param array inputs needed to generate the script
 * @return string HTML or TXT fully formatted
 * @author Dory A.Azar 
 * @version 1.0
 */

function load_script($params){

        
	//set the root
    $path = session('jsUrl').$params['script_file'].".html";

	//grab the template content
	$script = file_get_contents($path);
			    
		
	//return the script
	return $script;

}

/**
 * Reroutes to another url
 * @author Dory A.Azar 
 * @version 1.0
 */
function redirect($url)
{
    // a full address (another site, Caligrafy Cloud...) is used as it is; a path is one of this site
    if (preg_match('#^https?://#i', (string) $url)) {
        header('Location: ' . $url);
        return;
    }
    header('Location: '. session('home') . sanitizePath($url) );
}



/**
 * Get RelativeTime
 * @author Dory A.Azar 
 * @version 1.0
 */
function getRelativeTime($datetime, $depth=1) {

    $units = array(
        "year"=>31104000,
        "month"=>2592000,
        "week"=>604800,
        "day"=>86400,
        "hour"=>3600,
        "minute"=>60,
        "second"=>1
    );

    $plural = "s";
    $conjugator = " and ";
    $separator = ", ";
    $suffix1 = " ago";
    $suffix2 = " left";
    $now = "now";
    $empty = "";

    # DO NOT EDIT BELOW

    $timediff = time()-strtotime($datetime);
    if ($timediff == 0) return $now;
    if ($depth < 1) return $empty;

    $max_depth = count($units);
    $remainder = abs($timediff);
    $output = "";
    $count_depth = 0;
    $fix_depth = true;

    foreach ($units as $unit=>$value) {
        if ($remainder>$value && $depth-->0) {
            if ($fix_depth) {
                $max_depth -= ++$count_depth;
                if ($depth>=$max_depth) $depth=$max_depth;
                $fix_depth = false;
            }
            $u = (int)($remainder/$value);
            $remainder %= $value;
            $pluralise = $u>1?$plural:$empty;
            $separate = $remainder==0||$depth==0?$empty:
                            ($depth==1?$conjugator:$separator);
            $output .= "{$u} {$unit}{$pluralise}{$separate}";
        }
        $count_depth++;
    }
    return $output.($timediff<0?$suffix2:$suffix1);
}

/** 
 * Rearrange multi-dimensional array onto key array. Used to rearrange File inputs
 * 
*/

function rearrange( $arr ){
    foreach( $arr as $key => $all ){
        foreach( $all as $i => $val ){
            $new[$i][$key] = $val;    
        }    
    }
    return $new;
}

/**
 * cUrl post file function
*/
function httpFile($url, $filepath, $headers, $username = null, $password = null, $purpose = 'assistants'){
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => $headers
        ));
        
        if ($username && $password) {
            curl_setopt_array($curl, array(
                CURLOPT_USERPWD => $username . ":" . $password
            ));
        }
        
        if (isset($filepath)) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, array(
                    'purpose' => $purpose,
                    'file' => new CURLFile($filepath)
                )
            );
        }
        $response = curl_exec($curl);
        $err = curl_error($curl);


        if ($err) {
          return json_decode($err, true);
        } else {
          return json_decode($response, true);
        }
}



/**
 * cUrl request function
*/

function httpRequest($url, $method, $data, $headers, $username = null, $password = null) {
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers
        ));
        
        if ($username && $password) {
            curl_setopt_array($curl, array(
                CURLOPT_USERPWD => $username . ":" . $password
            ));
        }
        
        if (strtoupper($method) != "GET" && !empty($data)) {
            curl_setopt_array($curl, array(
                CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_SLASHES)
            ));
        }
        $response = curl_exec($curl);
        $err = curl_error($curl);


        if ($err) {
          return json_decode($err, true);
        } else {
          return json_decode($response, true);
        }
}


/**
 * now() returns the current timestamp in a mySQL format
 */

function now() {
	return date("Y-m-d H:i:s");
}

/**
 * sendMail() sends an email using the configuration in the .env file
 * @param array $recipients: array('email' => 'recipient_email', 'name' => 'recipent_name)
 * @param array $content: array('body' => 'html content', 'subject' => 'subject')
 * @param array from: array('email' => 'from_email', 'name' => 'from_name')
 */

function sendMail($recipients, $emailContent, $from)
{
	$mail = new Mail();
	return $mail->sendMail($recipients, $emailContent, $from);
}


/**
 * arraySort() sorts a multimdimensional array by a column
 * @param array $array defines the  array to sort
 * @param string $attribute defines the column to sort by
 * @param string $sort defines the sorting direction: SORT_ASC, SORT_DESC
 * @return array sorted array
 */
function arraySort($array, $attribute, $sort = SORT_DESC)
{
	$columnSorter = array_column($array, $attribute);
	return array_multisort($columnSorter,$sort,$array)? $array : false ;
}


/**
 * The languages of the app (2.28.0, Caligrafy\Lang): a word of application/lang/<locale>.json in the visitor's
 * language, {name} replaced by $vars, "one|other" picked by $vars['count']
 */
if (!function_exists('t')) {
function t($key, $vars = array())
{
    return \Caligrafy\Lang::get($key, is_array($vars) ? $vars : array());
}
}

/**
 * The visitor's language (en, fr, ar...)
 */
if (!function_exists('locale')) {
function locale()
{
    return \Caligrafy\Lang::locale();
}
}

/**
 * The languages of the app (APP_LOCALES)
 */
if (!function_exists('locales')) {
function locales()
{
    return \Caligrafy\Lang::locales();
}
}

/**
 * rtl or ltr: how the visitor's language (or $code) is written, for html(dir=lang_dir())
 */
if (!function_exists('lang_dir')) {
function lang_dir($code = null)
{
    return \Caligrafy\Lang::dir($code);
}
}

/**
 * This page in another language (?lang=<code>), for a language menu
 */
if (!function_exists('lang_url')) {
function lang_url($code)
{
    return \Caligrafy\Lang::url($code);
}
}

/**
 * The visitor's words as JSON for a page's script: script window.LANG = !{lang_json('app')} (a prefix keeps it small)
 */
if (!function_exists('lang_json')) {
function lang_json($prefix = null)
{
    $words = $prefix === null ? \Caligrafy\Lang::all() : \Caligrafy\Lang::group($prefix);
    return json_encode($words ?: new \stdClass(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
}

