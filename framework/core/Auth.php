<?php
/**
 * Auth.php
 * Class that defines the properties and methods of an authentication mechanism for UI and API
 * @author Dory A.Azar
 * @copyright 2019
 * @version 1.0
 *
*/

/**
 * Class that defines the properties and methods of an authentication mechanism for UI and API
 * @version 1.0
 *
*/

namespace Caligrafy;

class Auth extends \stdClass {
    

    public static $api = false;
    private static $authModel;
    // Auth::accounts (2.39.0): the people sign in with accounts that live on another site; null: the users table here
    private static $accounts = null;
    // the session key of the last time Auth::accounts' check found the account
    const CHECKED = '__authorization_checked';
    private static $checking = false;   // the check of Auth::accounts is running (stillThere)
    
    /**
     * Activate API by creating an API token
     * @return boolean of success of completion of the method
    */
    public static function activateAPI()
    {
        self::$api = true;
    }
    
    /**
     * Activate User Authentication - instructs the framework that an authentication can be used
     * @param $modelname defines the name of the model associated with the Authentication
     * @param $tablename defines the name of the database table associated with the Authentication
     * @return boolean of success of completion of the method
    */
    public static function authentication($modelname, $tablename) 
    {
        self::$authModel = new $modelname($tablename);
        self::$accounts = null;
        return self::$authModel? true : false;

    }

    /**
     * Activate sign-in with accounts that live on another site (2.39.0), such as a site that signs people in through
     * Caligrafy Cloud: this site keeps no users table and no copy of anyone. The signed-in person (their id, email or
     * username and permissions, as the other site gives them) is kept in the encrypted session, and is asked of the
     * other site again every few minutes: an account that no longer exists there is signed out here at its next page.
     * Deleting someone is done on the site that has the account. Route::auth (passwords kept here) is not for it.
     * @param string $modelname the model the signed-in person is shaped as (User): its table is not used
     * @param array $options 'check' => function ($user): true while the account exists, false when it does not (the
     *        person is signed out), null when the other site cannot tell right now (they stay signed in);
     *        'every' => seconds between two checks (300); 'find' => function ($id): the person of a token or a phone
     *        app as an array or a model, null when there is none (without it, a token or phone app of a person is refused)
     * @return boolean of success of completion of the method
     */
    public static function accounts($modelname, array $options = array())
    {
        self::$authModel = new $modelname(null);
        self::$accounts = array(
            'check' => $options['check'] ?? null,
            'every' => max(0, (int) ($options['every'] ?? 300)),
            'find' => $options['find'] ?? null,
        );
        return true;
    }

    /**
     * Whether the accounts live on another site (Auth::accounts)
     */
    public static function external()
    {
        return self::$accounts !== null;
    }
 
    /**
     * Method used upon login to authorize the logged in user
     * @param Model $user defines the user model that needs to be authorized
     * @return boolean of success of completion of the method
    */
    public static function authorize($user) {
        $userEncrypt = null;
        if (self::external() && is_array($user) && isset($user['id'])) {
            $user = (self::$authModel)->arrayToModel($user);
        }
        if ($user instanceof self::$authModel) {
            if (self::external()) {
                $_SESSION[self::CHECKED] = time();
            }
            $userEncrypt = encryptDecrypt('encrypt', json_encode(array('userData' => $user, 'timestamp' => time())))?? null;
            session('__authorization', $userEncrypt);
        }
        return $userEncrypt? true : false;
    } 
    
    /**
     * Method used upon logout to unauthorize all users
    */
    public static function unauthorize() {
        clearFromSession('__authorization');
        unset($_SESSION[self::CHECKED]);
    }
    
    /**
     * Getter that returns the API token
    */
    public static function api()
    {
        return self::$api?? false;
    }

    /**
     * Whether authentication is set up (Auth::authentication() was called in web.php)
     */
    public static function active()
    {
        return self::$authModel !== null;
    }

    /**
     * A copy of the authentication model (null when authentication is off): Route::auth() finds users with it
     */
    public static function model()
    {
        return self::active() ? clone self::$authModel : null;
    }

    /**
     * Turns authentication off again (tests)
     */
    public static function reset()
    {
        self::$authModel = null;
        self::$accounts = null;
    }

    /**
     * Loads a user by id with the authentication model (null when authentication is off or the user does not exist)
     */
    public static function find($id)
    {
        if (!self::active()) {
            return null;
        }
        if (self::external()) {
            $found = self::$accounts['find'] !== null ? call_user_func(self::$accounts['find'], $id) : null;
            if (is_array($found)) {
                $found = (self::$authModel)->arrayToModel($found);
            }
            return $found instanceof self::$authModel ? $found : null;
        }
        $model = clone self::$authModel;
        $user = $model->find($id);
        return $user ?: null;
    }
    
    /**
     * Method that checks if the user in session is authorized to perform actions
     * @return boolean of whether or not the user is valid and allowed to perform actions
    */
    public static function authorized()
    {
        $sessionAuth = isset($_SESSION['__authorization'])? json_decode(encryptDecrypt('decrypt', session('__authorization')))?? null : null;
        $sessionAuthUser = $sessionAuth? $sessionAuth->userData?? null : null;

        // accounts on another site: the session is the person, asked of that site again every few minutes
        if (self::external()) {
            return $sessionAuthUser && isset($sessionAuthUser->id) && self::stillThere();
        }

        // find the user in the database
        $user = $sessionAuthUser? json_decode(json_encode((self::$authModel)->find($sessionAuthUser->id)))?? null : null;

        return $user && $user == $sessionAuthUser;
    }
    
    // Auth::accounts: whether the account of the session still exists on its site, asked at most every 'every' seconds
    private static function stillThere()
    {
        $check = self::$accounts['check'];
        // while the check runs, the code it calls may ask authorized() again: it does not start another check (2.39.2)
        if ($check === null || self::$checking || time() - (int) ($_SESSION[self::CHECKED] ?? 0) < self::$accounts['every']) {
            return true;
        }
        self::$checking = true;
        try {
            $exists = call_user_func($check, self::user());
        } catch (\Throwable $e) {
            $exists = null;     // the other site cannot answer: the person stays signed in, and it is asked again next time
        } finally {
            self::$checking = false;
        }
        if ($exists === false) {
            self::unauthorize();
            return false;
        }
        if ($exists === true) {
            $_SESSION[self::CHECKED] = time();
        }
        return true;
    }

    /**
     * Method that checks if the user in session has permissions to access 
     * @return boolean of whether or not the user is valid and allowed to perform actions
    */
    public static function guard($permissionAttribute, $acceptedPermission, $loginUrl = "/login", $notAuthorized = '/notAuthorized')
    { 
        if (!self::authorized()) {
            redirect($loginUrl);
            exit;
        }
        
        $user = self::user();
        if(!$user || $user->$permissionAttribute < $acceptedPermission) {
            redirect($notAuthorized);
            exit;
        }
        return;
    }
      
    /**
     * Method that logs the user out
    */  
    public static function logout($redirectUrl = '/')
    {
        self::unauthorize();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        redirect($redirectUrl);
        exit;
    }
  
    /**
     * Method that returns the currently logged in user
     * @return currently logged in user
    */
    public static function user()
    {
        $sessionAuth = isset($_SESSION['__authorization'])? json_decode(encryptDecrypt('decrypt', session('__authorization')), true)?? null : null;
        $sessionAuthUser = !empty($sessionAuth) && isset($sessionAuth['userData'])? $sessionAuth['userData'] : null;
        $user = $sessionAuthUser? (self::$authModel)->arrayToModel($sessionAuthUser) : null;
        return $user?? null;
    }
    
    
}