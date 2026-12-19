<?php
/**
 * Database.php is the file that handles all database global functionalities
 * @copyright 2019
 * @author Dory A.Azar 
 * @version 1.0
 */

/**
 * The Database class handles all database connections and global functions that interface directly with the database
 * @author Dory A.Azar 
 * @version 1.0
 */

namespace Caligrafy;
use PDO;
use \Exception as Exception;

class Database extends \stdClass {
    // DB Params
    private static $db_activate = DB_ACTIVATE;
    private static $db_adapter = DB_CONNECTION;
    private static $host = DB_HOST;
    private static $db_name = DB_DATABASE;
    private static $username = DB_USERNAME;
    private static $password = DB_PASSWORD;
    private static $connection;
    private static $renderJson = false;
    private static $rowCount = 0;
    private static $depth = 0;
    private static $lost = false;       // closed by the database inside a transaction
    private static $development = null;

    /**
     * Connects to the database
     * @return the database connection
     * @author Dory A.Azar 
     * @version 1.0
     */    
    public static function connect() 
    {
        self::$connection = null;
        if (strtolower(self::$db_activate) == 'true') {
            $port = defined('DB_PORT')? DB_PORT : null;
            $persistent = self::persistent(self::$db_adapter);
            self::$connection = new PDO(self::dsn(self::$db_adapter, self::$host, self::$db_name, $port), self::$username, self::$password,
                $persistent ? array(PDO::ATTR_PERSISTENT => true) : array());
            if ($persistent) {
                self::reset(self::$connection);
            }
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
            self::$connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            self::alignTimeZone(self::$connection, self::$db_adapter);
        }
        return self::$connection;
    }

    /**
     * Whether this process keeps its database connection between requests (2.26.0): DB_PERSISTENT, true by default for
     * MySQL and PostgreSQL in a web server; never on the command line (tests, migrations, the queue: each run is fresh),
     * never for SQLite. DB_PERSISTENT=false connects on every request, as before 2.26.0.
     */
    public static function persistent($adapter)
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg' || !in_array(strtolower((string) $adapter), array('mysql', 'pgsql'), true)) {
            return false;
        }
        $setting = getenv('DB_PERSISTENT');
        if ($setting === false && defined('DB_PERSISTENT')) {
            $setting = DB_PERSISTENT;
        }
        return !in_array(strtolower(trim((string) $setting)), array('false', '0', 'no', 'off'), true);
    }

    /**
     * A reused connection starts clean: a transaction the previous request left open is rolled back (PHP rolls it back
     * at the end of a request too; this is the second lock), and the session time zone is set again by alignTimeZone.
     * PDO checks that a reused connection is alive and opens a new one if the database dropped it.
     */
    public static function reset($connection)
    {
        try {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        } catch (\Throwable $e) {
            // no transaction to roll back
        }
    }


    /**
     * MySQL session time zone = PHP's (SERVER_TIMEZONE), so that NOW(), CURRENT_TIMESTAMP columns and the times PHP
     * writes (the audit log) use the same clock. DB_TIMEZONE=server keeps the database server's own time zone.
     */
    public static function alignTimeZone($connection, $adapter)
    {
        if (strtolower((string) $adapter) !== 'mysql' || strtolower((string) getenv('DB_TIMEZONE')) === 'server') {
            return;
        }
        try {
            $connection->exec("SET time_zone = '" . date('P') . "'");   // the current offset, e.g. -04:00
        } catch (\Throwable $e) {
            // a server that refuses it keeps its own time zone
        }
    }

    /**
     * Builds the PDO DSN from the DB_* settings
     * DB_PORT is added unless DB_HOST already carries a ';port=' (older workaround)
     * @return string the DSN
     */
    public static function dsn($adapter, $host, $dbName, $port = null)
    {
        $dsn = $adapter . ':host=' . trim((string)$host);
        $port = trim((string)$port);
        if ($port !== '' && stripos((string)$host, 'port=') === false) {
            $dsn .= ';port=' . $port;
        }
        return $dsn . ';dbname=' . $dbName;
    }


    /**
     * Executes PDO Query
     * @param string $query defines the query to be executed
     * @param array $args defines the argument that need to be bound to the query
     * @return rendered result in array or json format
     * @author Dory A.Azar 
     * @version 1.0
     */  
    public static function execute($query, $args =array()) 
    {
            if (!self::$connection) {
                // routes that are not controllers (closures, Route::capability, Route::mcp) connect on first use
                self::connect();
            }
            if (!self::$connection) {
                throw new Exception(Errors::get('2003'), 2003);
            }
            $stmt = self::prepared($query);
            if(!$stmt || !is_array($args)) {
                throw new Exception(Errors::get('2003'), 2003);
            }
            // development only: counts the SELECT shapes (N+1 warning); in production one check, Query never loaded
            if ((self::$development ?? self::development()) && (Query::$watching ?? Query::watching())) {
                Query::observe($query);
            }
            try {
                $stmt->execute($args);
            } catch (\PDOException $e) {
                // dropped while the statement ran: a read is made again, a write may have been made
                if (!self::dropped($e) || !preg_match('/^\s*\(*\s*select\b/i', (string) $query)) {
                    throw $e;
                }
                $stmt = self::prepared($query);
                $stmt->execute($args);
            }
            self::$rowCount = $stmt->rowCount();
            return self::render($stmt);
    }


    /**
     * Prepares a statement; a connection the database closed meanwhile (restarted, idle for too long) is opened again
     * (2.38.0): nothing has run yet, so nothing can be done twice
     */
    private static function prepared($query)
    {
        try {
            return self::$connection->prepare($query);
        } catch (\PDOException $e) {
            if (!self::dropped($e)) {
                throw $e;
            }
            return self::$connection->prepare($query);
        }
    }

    /**
     * Whether an error says that the database closed the connection: it is then opened again for the next statement.
     * False inside a transaction, which is lost with its connection: its caller must hear of it.
     * @return bool whether the statement may be tried again
     */
    private static function dropped(\PDOException $e)
    {
        if (!in_array((int) ($e->errorInfo[1] ?? 0), array(2006, 2013, 4031), true) && !in_array((string) ($e->errorInfo[0] ?? ''), array('57P01', '08006', '08003'), true)) {
            return false;
        }
        $inside = self::$depth > 0 || (self::$connection && self::$connection->inTransaction());
        if ($inside) {
            self::$lost = true;      // opened again once the transaction is over (transaction(), endRequest())
            return false;
        }
        self::$connection = null;
        self::connect();
        return (bool) self::$connection;
    }


    /**
     * Result rendered
     * @param array $result defines the result coming from the database in an array format
     * @return rendered result in array or json format depending on the setting
     * @author Dory A.Azar 
     * @version 1.0
     */  
    public static function render($result)
    {      
        // rows as associative arrays, fetched as such (2.19.0): before, every row was encoded to JSON and decoded back,
        // the same arrays with a cost on every query (and null for a row whose text was not valid UTF-8)
        $rows = $result->columnCount() > 0 ? $result->fetchAll(PDO::FETCH_ASSOC) : array();   // INSERT, UPDATE...: none
        if (self::$renderJson) {
            return json_encode($rows, JSON_UNESCAPED_SLASHES);
        }
        return $rows;
    }

    /**
     * Forces the result to an array
     * @param array $result defines the result coming in either a json or array format
     * @return array $result the result rendered as an array
     * @author Dory A.Azar 
     * @version 1.0
     */  
    public static function toArray($result)
    {
        $render = $result;
        if (!is_array($result) && self::is_Json($result)) 
        {
            $render = json_decode($result, true);
        }
        return $render;
    }


    /**
     * Checks if a string i a JSON
     * @param string $string defines the string to be checked
     * @return boolean if the string is a JSON
     * @author Dory A.Azar 
     * @version 1.0
     */ 
    public static function is_Json($string) 
    {
         json_decode($string);
         return (json_last_error() == JSON_ERROR_NONE);
    }

    /**
     * The PDO connection, connecting on first use (null when DB_ACTIVATE is not true); tests run in its transactions
     */
    public static function connection()
    {
        if (!self::$connection) {
            self::connect();
        }
        return self::$connection;
    }

    /**
     * Whether APP_ENV is other than production (read once per process)
     */
    private static function development()
    {
        $env = getenv('APP_ENV');
        if ($env === false && defined('APP_ENV')) {
            $env = APP_ENV;
        }
        return self::$development = strtolower(trim((string) $env)) !== 'production';
    }

    /**
     * The end of a request in a process that serves many (2.26.0, the async server): a transaction left open is rolled
     * back, the counters forgotten; the connection stays open for the next request
     */
    public static function endRequest()
    {
        if (self::$connection) {
            self::reset(self::$connection);
        }
        if (self::$lost) {
            self::$connection = null;
            self::$lost = false;
        }
        self::$depth = 0;
        self::$rowCount = 0;
    }

    /**
     * Uses this PDO connection (a test's in-memory SQLite, a worker's own connection); null connects again on next use
     */
    public static function useConnection($connection = null)
    {
        self::$connection = $connection;
        self::$lost = false;
        self::$depth = 0;
    }

    /**
     * A query builder on a table: Database::table('books')->where('price', '<', 20)->get()
     * @param string $table the table (letters, digits, _)
     * @return Query
     */
    public static function table($table)
    {
        return new Query($table);
    }

    /**
     * Runs $callback in a transaction: committed when it returns, rolled back when it throws (the exception is
     * thrown again). A transaction inside another one (or inside a test's transaction) just runs in the outer one.
     * @return mixed what $callback returns
     */
    public static function transaction(callable $callback)
    {
        $pdo = self::connection();
        if (!$pdo) {
            throw new Exception(Errors::get('2003'), 2003);
        }
        if (self::$depth > 0 || $pdo->inTransaction()) {
            return $callback();
        }
        try {
            $pdo->beginTransaction();
        } catch (\PDOException $e) {
            if (!self::dropped($e)) {
                throw $e;
            }
            $pdo = self::$connection;      // closed while the process waited: opened again (2.38.0)
            $pdo->beginTransaction();
        }
        self::$depth++;
        try {
            $result = $callback();
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($e instanceof \PDOException) {
                self::dropped($e);        // remembers a connection that was lost
            }
            self::reset($pdo);
            throw $e;
        } finally {
            self::$depth--;
            if (self::$lost) {
                self::$connection = null;
                self::$lost = false;
            }
        }
        return $result;
    }

    /**
     * The number of rows the last INSERT, UPDATE or DELETE changed
     */
    public static function rowCount()
    {
        return self::$rowCount;
    }

    /**
     * Gets Last Inserted Id
     * @return int Last Inserted Id
     * @author Dory A.Azar 
     * @version 1.0
     */ 
    public static function lastInsertId() 
    {
        return self::$connection->lastInsertId();
    }
    
    
}