<?php
/**
 * Checker.php
 * The framework's rules, checked in the project's own code without running it (php caligrafer.php check)
 * @copyright 2026
 *
*/

namespace Caligrafy;

/**
 * Class Checker
 * A static check of application/ and public/<app>/ against the rules every Caligrafy project follows: only
 * capabilities touch models, no request data in SQL, no query per row of a loop, a capability returns data and never
 * renders, a public form that sends email is for people only, a layout of its own prints the import map, Pug joins
 * strings with a dot, and no key reaches a page or a bundle. Each finding names its rule, its gotcha, the file and line,
 * and the fix, so a person, a coding agent or a CI job can act on it. It reads files only: it never connects, runs or
 * writes anything, and it needs neither .env nor a database.
 *
 * Files that are byte for byte the framework's own template (framework/settings/application) are not checked: they
 * belong to the release, and php caligrafer.php upgrade keeps them current.
 *
 * The code review of the Claude Code plugin (agent caligrafy-reviewer) goes further, with judgment. This class keeps to
 * what can be decided from the text alone, so that its findings are worth fixing every time.
 */
class Checker
{
    const ERROR = 'error';
    const WARN = 'warn';

    /**
     * The rules: level, gotcha (claude-plugin/skills/caligrafy/reference/gotchas.md), wiki page, title
     */
    const RULES = array(
        'php-syntax' => array(self::ERROR, '', 'Testing-Your-App', 'PHP that does not compile'),
        'sql-from-request' => array(self::ERROR, 'G2', 'Queries', 'request data written into SQL'),
        'model-outside-capability' => array(self::ERROR, 'G52', 'Declarative-Routes', 'a model or the database used outside a capability'),
        'service-renders' => array(self::ERROR, 'G52', 'Capability-Attribute', 'a capability that renders, redirects, prints or reads the session'),
        'human-missing' => array(self::ERROR, 'G194', 'How-To-Build-a-Sign-Up-Page', 'a public form that sends email without human: true'),
        'importmap-missing' => array(self::ERROR, 'G190', '7.-Views', 'a layout of its own without the import map'),
        'manifest-missing' => array(self::WARN, 'G208', '7.-Views', 'a layout of its own without the web app manifest'),
        'pug-plus' => array(self::ERROR, 'G98', '7.-Views', '+ joining strings in Pug'),
        'pug-cast' => array(self::ERROR, 'G211', '7.-Views', 'a cast inside a Pug attribute'),
        'secret-in-client' => array(self::ERROR, 'G50', 'Personal-Access-Tokens', 'a key or a token in a page or a bundle'),
        'query-in-loop' => array(self::WARN, 'G165', 'Query-Builder-Eager-Loading', 'a query for each row of a loop'),
        'paginate-without-page' => array(self::WARN, 'G195', 'Query-Builder-Pagination', 'paginate() in a capability without the page'),
        'new-controller' => array(self::WARN, 'G143', 'How-To-Move-a-Controller-Route-to-a-Declared-Route', 'a controller of the project\'s own'),
    );

    // where request data comes from: a variable of these names written into SQL is a finding
    const REQUEST_VARIABLES = array('$input', '$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_SERVER', '$request', '$params', '$parameters');

    // calls a plain capability must not make (G52): the channel renders, and $context says who calls
    const RENDERING_CALLS = array('view', 'redirect', 'api', 'session', 'header', 'setcookie', 'session_start', 'http_response_code');

    // folders of public/ that the framework ships: they are not client apps of the project
    const PUBLIC_SHIPPED = array('css', 'fonts', 'images', 'js', 'resources', 'uploads', 'snap');

    // folders never read inside a client app
    const SKIPPED_FOLDERS = array('node_modules', 'dist', 'vendor', 'ios', 'android', 'build', '.git');

    private $root;
    private $only;
    private $paths;
    private $findings = array();
    private $models = null;

    /**
     * @param string $root the project's folder
     * @param array|null $only rule names to run (null: every rule)
     * @param array $paths files or folders to check, relative to the root (empty: the whole project)
     */
    public function __construct($root = '.', $only = null, array $paths = array())
    {
        $this->root = rtrim($root, '/');
        $this->only = $only;
        $this->paths = array_values(array_filter(array_map(function ($p) { return trim(str_replace('\\', '/', $p), '/'); }, $paths), 'strlen'));
    }

    /**
     * The command line: php caligrafer.php check [<path> ...] [--only rule,rule] [--json] [--rules]
     * @return int 0 without an error, 1 with one (warnings do not fail), 2 for a wrong argument
     */
    public static function cli(array $args, $root = '.')
    {
        $json = in_array('--json', $args, true);
        if (in_array('--rules', $args, true)) {
            return self::printRules($json);
        }
        $only = null;
        $paths = array();
        for ($i = 0; $i < count($args); $i++) {
            if ($args[$i] === '--only') {
                $only = array_values(array_filter(array_map('trim', explode(',', $args[++$i] ?? '')), 'strlen'));
            } elseif ($args[$i] !== '--json' && $args[$i] !== '' && $args[$i][0] !== '-') {
                $paths[] = $args[$i];
            }
        }
        if ($only !== null) {
            $unknown = array_diff($only, array_keys(self::RULES));
            if ($unknown || !$only) {
                fwrite(STDERR, "Unknown rule(s): " . implode(', ', $unknown) . ". Rules: " . implode(', ', array_keys(self::RULES)) . "\n");
                return 2;
            }
        }
        $checker = new self($root, $only, $paths);
        $findings = $checker->run();
        $errors = count(array_filter($findings, function ($f) { return $f['level'] === self::ERROR; }));
        $warnings = count($findings) - $errors;
        if ($json) {
            print(json_encode(array('version' => Framework::VERSION, 'findings' => $findings,
                'summary' => array('errors' => $errors, 'warnings' => $warnings, 'files' => $checker->filesChecked)),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        } else {
            print("\nCaligrafy check (reads the code, runs nothing): Caligrafy Quill " . Framework::VERSION . "\n\n");
            foreach ($findings as $f) {
                printf(" %-5s %s:%d  %s [%s%s]\n", strtoupper($f['level']), $f['file'], $f['line'], $f['message'], $f['rule'], $f['gotcha'] ? ', ' . $f['gotcha'] : '');
                print("       -> " . $f['fix'] . "\n");
            }
            if ($findings) print("\n");
            printf(" %d error(s), %d warning(s) in %d file(s)%s\n\n", $errors, $warnings, $checker->filesChecked,
                $findings ? '. Each gotcha is in claude-plugin/skills/caligrafy/reference/gotchas.md' : '');
        }
        return $errors > 0 ? 1 : 0;
    }

    private static function printRules($json)
    {
        $rules = array();
        foreach (self::RULES as $name => $r) {
            $rules[] = array('rule' => $name, 'level' => $r[0], 'gotcha' => $r[1], 'doc' => self::doc($r[2]), 'title' => $r[3]);
        }
        if ($json) {
            print(json_encode($rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        } else {
            print("\n");
            foreach ($rules as $r) printf(" %-24s %-5s %-5s %s\n", $r['rule'], $r['level'], $r['gotcha'], $r['title']);
            print("\n");
        }
        return 0;
    }

    public $filesChecked = 0;

    /**
     * Runs the rules
     * @return array the findings, each with rule, level, gotcha, doc, file, line, message, fix
     */
    public function run()
    {
        $this->findings = array();
        $this->filesChecked = 0;
        foreach ($this->files() as $file) {
            $this->filesChecked++;
            $text = (string) @file_get_contents($this->root . '/' . $file);
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (strpos($file, 'application/') === 0 && $ext === 'php') {
                $this->checkPhp($file, $text);
            } elseif (strpos($file, 'application/views/') === 0 && $ext === 'pug') {
                $this->checkPug($file, $text);
            }
            if (strpos($file, 'public/') === 0 || strpos($file, 'application/views/') === 0) {
                $this->checkClient($file, $text);
            }
        }
        $this->checkLayouts();
        $this->checkManifest();
        usort($this->findings, function ($a, $b) {
            return array($a['level'] === self::ERROR ? 0 : 1, $a['file'], $a['line']) <=> array($b['level'] === self::ERROR ? 0 : 1, $b['file'], $b['line']);
        });
        return $this->findings;
    }

    public function findings()
    {
        return $this->findings;
    }

    // --- the files ------------------------------------------------------------------------------

    /**
     * The project's own files: application/ (PHP and Pug, minus the framework's untouched templates) and the client
     * apps of public/ (minus what the framework ships and what a build or a package manager wrote)
     */
    private function files()
    {
        $files = array();
        foreach ($this->walk('application') as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (($ext === 'php' || $ext === 'pug') && !$this->isTemplate($file)) $files[] = $file;
        }
        if (is_dir($this->root . '/public')) {
            foreach (scandir($this->root . '/public') as $app) {
                if ($app[0] === '.' || in_array($app, self::PUBLIC_SHIPPED, true) || !is_dir($this->root . "/public/$app")) continue;
                foreach ($this->walk("public/$app") as $file) {
                    $base = basename($file);
                    if (preg_match('/\.(js|mjs|ts|jsx|tsx|vue|php|html|pug)$/i', $file) || strpos($base, '.env') === 0) $files[] = $file;
                }
            }
        }
        if ($this->paths) {
            $files = array_values(array_filter($files, function ($f) {
                foreach ($this->paths as $p) if ($f === $p || strpos($f, $p . '/') === 0) return true;
                return false;
            }));
        }
        sort($files);
        return $files;
    }

    private function walk($dir)
    {
        $out = array();
        $full = $this->root . '/' . $dir;
        if (!is_dir($full)) return $out;
        foreach (scandir($full) as $name) {
            if ($name === '.' || $name === '..') continue;
            if (is_dir("$full/$name")) {
                if (in_array($name, self::SKIPPED_FOLDERS, true)) continue;
                $out = array_merge($out, $this->walk("$dir/$name"));
            } else {
                $out[] = "$dir/$name";
            }
        }
        return $out;
    }

    /**
     * True when the file is the framework's template, unchanged
     */
    private function isTemplate($file)
    {
        $template = $this->root . '/framework/settings/' . $file;
        return is_file($template) && sha1_file($template) === sha1_file($this->root . '/' . $file);
    }

    private function wanted($rule)
    {
        return $this->only === null || in_array($rule, $this->only, true);
    }

    private function add($rule, $file, $line, $message, $fix)
    {
        if (!$this->wanted($rule)) return;
        list($level, $gotcha, $doc) = self::RULES[$rule];
        $this->findings[] = array('rule' => $rule, 'level' => $level, 'gotcha' => $gotcha, 'doc' => self::doc($doc),
            'file' => $file, 'line' => (int) $line, 'message' => $message, 'fix' => $fix);
    }

    private static function doc($page)
    {
        return 'https://github.com/caligrafy/caligrafy-quill/wiki/' . $page;
    }

    // --- PHP ------------------------------------------------------------------------------------

    private function checkPhp($file, $text)
    {
        try {
            $tokens = \PhpToken::tokenize($text, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $this->add('php-syntax', $file, $e->getLine(), $e->getMessage(), "fix the syntax, then php -l $file");
            return;
        }
        // the code without whitespace and comments, which the rules read
        $code = array_values(array_filter($tokens, function ($t) { return !$t->isIgnorable(); }));

        $this->sqlFromRequest($file, $code);
        $this->queryInLoop($file, $code);
        if (strpos($file, 'application/services/') === 0) {
            $this->capabilityRules($file, $code, $text);
        }
        $inController = strpos($file, 'application/controllers/') === 0;
        $inRoutes = strpos($file, 'application/config/routing/') === 0;
        if ($inController || $inRoutes) {
            $this->modelsOutside($file, $code, $inController);
        }
        if ($inController && $this->declaresClass($code)) {
            $this->add('new-controller', $file, 1, 'a controller of the project\'s own: every request can be declared in web.php',
                'move its work into capabilities and declare the routes (Route::page, Route::form, Route::auth, Route::webhook, Route::download, or Route::action on a webOnly: true capability)');
        }
        if ($inRoutes) {
            $this->authRoutes($file, $code);
        }
    }

    /**
     * Index of the token that closes the bracket opened at $open ((, [ or {), or the last index
     */
    private function closing(array $code, $open)
    {
        $depth = 0;
        for ($i = $open; $i < count($code); $i++) {
            $t = $code[$i]->text;
            if ($t === '(' || $t === '[' || $t === '{' || $code[$i]->id === T_CURLY_OPEN || $code[$i]->id === T_DOLLAR_OPEN_CURLY_BRACES) $depth++;
            elseif ($t === ')' || $t === ']' || $t === '}') {
                $depth--;
                if ($depth === 0) return $i;
            }
        }
        return count($code) - 1;
    }

    /**
     * The tokens of the first argument of the call whose ( is at $open
     */
    private function firstArgument(array $code, $open)
    {
        $end = $this->closing($code, $open);
        $out = array();
        $depth = 0;
        for ($i = $open + 1; $i < $end; $i++) {
            $t = $code[$i]->text;
            if ($t === '(' || $t === '[' || $t === '{') $depth++;
            elseif ($t === ')' || $t === ']' || $t === '}') $depth--;
            elseif ($t === ',' && $depth === 0) break;
            $out[] = $code[$i];
        }
        return $out;
    }

    private function hasRequestData(array $tokens)
    {
        foreach ($tokens as $i => $t) {
            if ($t->id === T_VARIABLE && in_array($t->text, self::REQUEST_VARIABLES, true)) return $t->text;
            if ($t->id === T_STRING && strtolower($t->text) === 'request' && ($tokens[$i + 1]->text ?? '') === '(') return 'request()';
        }
        return null;
    }

    /**
     * sql-from-request: Database::execute(<sql>) and all(['condition' => <sql>]) with request data written into the SQL
     */
    private function sqlFromRequest($file, array $code)
    {
        for ($i = 0; $i < count($code); $i++) {
            $sql = null;
            $what = '';
            // Database::execute( / Database::query( (first argument), ->execute( on Database only
            if ($code[$i]->text === 'Database' && ($code[$i + 1]->text ?? '') === '::' && in_array(strtolower($code[$i + 2]->text ?? ''), array('execute', 'query'), true)
                && ($code[$i + 3]->text ?? '') === '(') {
                $sql = $this->firstArgument($code, $i + 3);
                $what = 'Database::' . $code[$i + 2]->text . '()';
            } elseif ($code[$i]->id === T_CONSTANT_ENCAPSED_STRING && in_array(trim($code[$i]->text, '\'"'), array('condition', 'where'), true)
                && ($code[$i + 1]->id ?? null) === T_DOUBLE_ARROW) {
                // 'condition' => <expression>, up to the next , or ] at its level
                $sql = array();
                $depth = 0;
                for ($j = $i + 2; $j < count($code); $j++) {
                    $t = $code[$j]->text;
                    if ($t === '(' || $t === '[') $depth++;
                    elseif ($t === ')' || $t === ']') { if ($depth === 0) break; $depth--; }
                    elseif ($t === ',' && $depth === 0) break;
                    $sql[] = $code[$j];
                }
                $what = "the '" . trim($code[$i]->text, '\'"') . "' clause";
            }
            if ($sql === null) continue;
            $source = $this->hasRequestData($sql);
            if ($source !== null) {
                $this->add('sql-from-request', $file, $code[$i]->line, "$source is written into the SQL of $what",
                    "bind it: a ? in the SQL and the value in the bindings (Database::execute(\$sql, [\$value])), or the query builder (Book::where('title', \$input['title'])), which binds every value");
            }
        }
    }

    /**
     * query-in-loop: a query inside the body of a foreach, for or while
     */
    private function queryInLoop($file, array $code)
    {
        $models = $this->models();
        $reported = array();
        for ($i = 0; $i < count($code); $i++) {
            if (!in_array($code[$i]->id, array(T_FOREACH, T_FOR, T_WHILE), true)) continue;
            if (($code[$i + 1]->text ?? '') !== '(') continue;
            $head = $this->closing($code, $i + 1);
            if (($code[$head + 1]->text ?? '') !== '{') continue;   // a loop without braces is left alone
            $end = $this->closing($code, $head + 1);
            for ($j = $head + 2; $j < $end; $j++) {
                $t = $code[$j];
                $query = null;
                if ($t->id === T_STRING && ($code[$j + 1]->text ?? '') === '::' && ($code[$j + 3]->text ?? '') === '('
                    && ($t->text === 'Database' || in_array($t->text, $models, true))) {
                    $method = strtolower($code[$j + 2]->text);
                    if (in_array($method, array('find', 'where', 'query', 'table', 'execute', 'first', 'with', 'all'), true)) $query = $t->text . '::' . $code[$j + 2]->text . '()';
                } elseif ($t->id === T_OBJECT_OPERATOR && ($code[$j + 2]->text ?? '') === '(' && ($code[$j - 1]->text ?? '') !== 'lazy'
                    && in_array(strtolower($code[$j + 1]->text ?? ''), array('hasone', 'hasmany', 'belongsto', 'belongstomany'), true)) {
                    $query = '->' . $code[$j + 1]->text . '()';
                }
                if ($query !== null && ($this->writes($code, $j) || $this->batches($code, $j))) {
                    $query = null;   // a write in a loop is work to do, and whereIn() reads a batch: neither is one row at a time
                }
                if ($query !== null && !isset($reported[$t->line])) {
                    $reported[$t->line] = true;
                    $this->add('query-in-loop', $file, $t->line, "$query runs once for each turn of the loop that starts on line {$code[$i]->line}",
                        "load the related rows with the first query: Book::where(...)->with('author')->get(), then read \$book['author'] (withCount() for counts)");
                }
            }
        }
    }

    /**
     * True when the statement that holds the token at $at writes (insert, update, delete...) instead of reading
     */
    private function writes(array $code, $at)
    {
        for ($j = $at; $j < count($code) && $code[$j]->text !== ';'; $j++) {
            $t = $code[$j];
            if ($t->id === T_STRING && in_array(strtolower($t->text), array('insert', 'insertgetid', 'update', 'delete', 'upsert', 'increment', 'decrement', 'save'), true)
                && ($code[$j - 1]->id ?? null) === T_OBJECT_OPERATOR) return true;
            if ($t->id === T_CONSTANT_ENCAPSED_STRING && preg_match('/^[\'"]\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $t->text)) return true;
        }
        return false;
    }

    /**
     * True when the statement reads a batch (whereIn) or runs SQL given as a variable (a script's statements)
     */
    private function batches(array $code, $at)
    {
        if ($code[$at]->text === 'Database' && strtolower($code[$at + 2]->text ?? '') === 'execute' && ($code[$at + 4]->id ?? null) === T_VARIABLE
            && in_array($code[$at + 5]->text ?? '', array(')', ','), true)) return true;
        for ($j = $at; $j < count($code) && $code[$j]->text !== ';' && $code[$j]->text !== '{'; $j++) {
            if (strtolower($code[$j]->text) === 'wherein' && ($code[$j - 1]->id ?? null) === T_OBJECT_OPERATOR) return true;
        }
        return false;
    }

    /**
     * service-renders, human-missing (capability side) and paginate-without-page, in application/services
     */
    private function capabilityRules($file, array $code, $text)
    {
        $attribute = $this->capabilityAttribute($code);
        if ($attribute === null) return;   // a helper class of the folder, not a capability
        list($line, $args) = $attribute;
        $flag = function ($name) use ($args) { return (bool) preg_match('/\b' . $name . '\s*:\s*true\b/i', $args); };

        if (!$flag('webOnly')) {
            for ($i = 0; $i < count($code); $i++) {
                $t = $code[$i];
                $prev = $code[$i - 1]->text ?? '';
                if ($t->id === T_ECHO || $t->id === T_PRINT || $t->id === T_EXIT) {
                    $this->add('service-renders', $file, $t->line, "a capability that is not webOnly uses {$t->text}: REST, MCP and the JS client would get it in their answer",
                        'return the data from handle(); the channel renders it (a page, JSON, a tool result)');
                } elseif ($t->id === T_VARIABLE && $t->text === '$_SESSION') {
                    $this->add('service-renders', $file, $t->line, 'a capability that is not webOnly reads $_SESSION, which REST, MCP and the CLI do not have',
                        'read who calls from $context (->userId(), ->user(), ->can()); only a webOnly: true capability behind Route::action may use the session');
                } elseif ($t->id === T_STRING && in_array(strtolower($t->text), self::RENDERING_CALLS, true) && ($code[$i + 1]->text ?? '') === '('
                    && !in_array($prev, array('->', '?->', '::', 'function', 'new', 'const'), true)) {
                    $this->add('service-renders', $file, $t->line, "a capability that is not webOnly calls {$t->text}(): only the channel renders, redirects or sets headers",
                        'return data from handle() and refuse with ServiceError; for a redirect after a form use Route::form, for anything else Route::action with webOnly: true');
                }
            }
        }

        if ($flag('public') && !$flag('human') && preg_match('/\b(sendMail|Mail::|PHPMailer|mail)\s*\(|\bMail::/', $this->stripComments($text))) {
            $this->add('human-missing', $file, $line, 'a public capability that sends email without human: true: bots can make it mail strangers',
                "add human: true to #[Capability], =human() next to =csrf() in its form, and Human::once('<scope>', \$email, 3600) before sending");
        }

        // ->paginate() with no page: it reads $_GET, which REST, MCP, the CLI and jobs do not have
        for ($i = 0; $i < count($code); $i++) {
            if ($code[$i]->id !== T_OBJECT_OPERATOR || strtolower($code[$i + 1]->text ?? '') !== 'paginate' || ($code[$i + 2]->text ?? '') !== '(') continue;
            $close = $this->closing($code, $i + 2);
            $commas = 0;
            $depth = 0;
            for ($j = $i + 3; $j < $close; $j++) {
                $t = $code[$j]->text;
                if ($t === '(' || $t === '[') $depth++;
                elseif ($t === ')' || $t === ']') $depth--;
                elseif ($t === ',' && $depth === 0) $commas++;
            }
            if ($commas >= 1) continue;
            // ->input(...) earlier in the same statement gives the page
            $hasInput = false;
            for ($j = $i - 1; $j >= 0 && !in_array($code[$j]->text, array(';', '{', '}'), true); $j--) {
                if (strtolower($code[$j]->text) === 'input' && ($code[$j - 1]->id ?? null) === T_OBJECT_OPERATOR) { $hasInput = true; break; }
            }
            if (!$hasInput) {
                $this->add('paginate-without-page', $file, $code[$i]->line, 'paginate() without a page reads $_GET: REST, MCP, the CLI and jobs always get page 1',
                    "declare 'page' => 'integer' in \$rules and pass it: ->paginate(20, \$input['page'] ?? 1)");
            }
        }
    }

    /**
     * The #[Capability(...)] of the class: its line and its arguments as text, or null
     */
    private function capabilityAttribute(array $code)
    {
        for ($i = 0; $i < count($code); $i++) {
            if ($code[$i]->id !== T_ATTRIBUTE) continue;
            $name = $code[$i + 1]->text ?? '';
            if (!preg_match('/(^|\\\\)Capability$/', $name)) continue;
            if (($code[$i + 2]->text ?? '') !== '(') return array($code[$i]->line, '');
            $end = $this->closing($code, $i + 2);
            $args = '';
            for ($j = $i + 3; $j < $end; $j++) $args .= $code[$j]->text . ' ';
            return array($code[$i]->line, $args);
        }
        return null;
    }

    private function declaresClass(array $code)
    {
        foreach ($code as $i => $t) {
            if ($t->id === T_CLASS && ($code[$i - 1]->text ?? '') !== '::' && ($code[$i + 1]->id ?? null) === T_STRING) return true;
        }
        return false;
    }

    /**
     * model-outside-capability in controllers (warn: legacy code keeps working) and route files (error)
     */
    private function modelsOutside($file, array $code, $inController)
    {
        $models = $this->models();
        $reported = array();
        for ($i = 0; $i < count($code); $i++) {
            $t = $code[$i];
            $used = null;
            if ($t->id === T_NEW && in_array(ltrim($code[$i + 1]->text ?? '', '\\'), $models, true)) {
                $used = 'new ' . $code[$i + 1]->text . '()';
            } elseif ($t->id === T_STRING && ($code[$i + 1]->text ?? '') === '::' && ($code[$i - 1]->id ?? null) !== T_NEW
                && ($t->text === 'Database' || in_array($t->text, $models, true)) && ($code[$i + 3]->text ?? '') === '(') {
                $used = $t->text . '::' . $code[$i + 2]->text . '()';
            }
            if ($used === null || isset($reported[$t->line])) continue;
            $reported[$t->line] = true;
            $this->addModelFinding($file, $t->line, $used, $inController);
        }
    }

    private function addModelFinding($file, $line, $used, $inController)
    {
        if (!$this->wanted('model-outside-capability')) return;
        $where = $inController ? 'a controller' : (substr($file, -4) === '.pug' ? 'a view' : 'a route');
        $fix = 'move it into a capability (php caligrafer.php service <Folder>/<Name>) and call that: Route::page data, Route::form, $this->call() or the JS client, so pages, REST and agents share its rules';
        $this->findings[] = array('rule' => 'model-outside-capability', 'level' => $inController ? self::WARN : self::ERROR, 'gotcha' => 'G52',
            'doc' => self::doc('Declarative-Routes'), 'file' => $file, 'line' => (int) $line,
            'message' => "$used in $where: only capabilities touch models" . ($inController ? ' (an existing controller keeps working)' : ''), 'fix' => $fix);
    }

    /**
     * human-missing on the sign-up page: Route::auth() with register on and no 'human' => true
     */
    private function authRoutes($file, array $code)
    {
        for ($i = 0; $i < count($code); $i++) {
            if ($code[$i]->text !== 'Route' || ($code[$i + 1]->text ?? '') !== '::' || strtolower($code[$i + 2]->text ?? '') !== 'auth' || ($code[$i + 3]->text ?? '') !== '(') continue;
            $end = $this->closing($code, $i + 3);
            $args = '';
            for ($j = $i + 4; $j < $end; $j++) $args .= $code[$j]->text;
            if (preg_match("/['\"]register['\"]=>false/i", $args)) continue;
            if (!preg_match("/['\"]human['\"]=>true/i", $args)) {
                $this->add('human-missing', $file, $code[$i]->line, 'Route::auth() has a sign-up page without \'human\' => true: bots can create accounts and make the app mail strangers',
                    "Route::auth(['human' => true]), and =human() next to =csrf() in a register view of your own (the 2.36.0 template has it)");
            }
        }
    }

    /**
     * The model classes of application/models (short names)
     */
    private function models()
    {
        if ($this->models !== null) return $this->models;
        $this->models = array();
        foreach ($this->walk('application/models') as $file) {
            if (substr($file, -4) !== '.php') continue;
            if (preg_match_all('/^\s*(?:final\s+|abstract\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)\s+extends\s+\\\\?(?:Caligrafy\\\\)?Model\b/m', (string) @file_get_contents($this->root . '/' . $file), $m)) {
                $this->models = array_merge($this->models, $m[1]);
            }
        }
        return $this->models;
    }

    private function stripComments($php)
    {
        $out = '';
        foreach (\PhpToken::tokenize($php) as $t) {
            if ($t->id !== T_COMMENT && $t->id !== T_DOC_COMMENT) $out .= $t->text;
        }
        return $out;
    }

    // --- Pug ------------------------------------------------------------------------------------

    /**
     * The lines of a Pug file that hold code: not in a script., style. or other dot block, not comments, not piped text
     */
    private function pugCodeLines($text)
    {
        $lines = preg_split('/\R/', $text);
        $out = array();
        $blockIndent = null;
        foreach ($lines as $n => $line) {
            $indent = strlen($line) - strlen(ltrim($line));
            $trim = trim($line);
            if ($blockIndent !== null) {
                if ($trim === '' || $indent > $blockIndent) continue;
                $blockIndent = null;
            }
            if ($trim === '') continue;
            // a comment (its nested lines too) or a block of text that ends with a dot (script., style., p.)
            if (strpos($trim, '//') === 0 || preg_match('/^[\w#.:-]+(\([^)]*\))?\.$/', $trim)) {
                $blockIndent = $indent;
                continue;
            }
            if ($trim[0] === '|' || $trim[0] === '<') continue;
            $out[$n + 1] = $trim;
        }
        return $out;
    }

    private function checkPug($file, $text)
    {
        foreach ($this->pugCodeLines($text) as $line => $code) {
            if ($code[0] === '+') continue;   // a mixin call
            // only expressions: a - line, the part after a tag's =, and the attributes in parentheses
            if ($code[0] === '-') {
                $expr = substr($code, 1);
            } else {
                $expr = '';
                if (preg_match('/^[^\s(=]*(\((.*)\))?\s*!?=\s*(.*)$/', $code, $m)) $expr .= ($m[2] ?? '') . ' ' . $m[3];
                elseif (preg_match('/^[^\s(]*\((.*)\)/', $code, $m)) $expr .= $m[1];
                if (preg_match_all('/#\{([^}]*)\}/', $code, $mm)) $expr .= ' ' . implode(' ', $mm[1]);
            }
            if ($expr === '') continue;
            $plain = preg_replace('/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'/', 'S', $expr);
            if (preg_match('/S\s*\+(?![+=])|(?<![+])\+\s*S/', $plain)) {
                $this->add('pug-plus', $file, $line, '+ next to a string in a Pug expression: Caligrafy\'s Pug is PHP, where + adds numbers',
                    "join strings with a dot: a(href='/books/' . \$book['id']), or write them in one string: \"/books/{\$book['id']}\"");
            }
            if (preg_match('/\b(new|[A-Z][A-Za-z0-9_]*)\s*(::|\()/', $expr)) {
                $this->pugModels($file, $line, $expr);
            }
            $attributes = $code[0] === '-' ? '' : self::pugAttributes($code);
            $plainAttributes = preg_replace('/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'/', 'S', $attributes);
            // only a cast at the list's own level breaks it: inside a call or parentheses of its own it compiles (2.43.3)
            $casts = '/\(\s*(string|int|integer|bool|boolean|float|double|array|object)\s*\)/i';
            $level = preg_replace_callback($casts, function ($m) { return '@' . strtolower($m[1]) . '@'; }, $plainAttributes);
            do {
                $level = preg_replace('/\([^()]*\)/', '_', $level, -1, $count);
            } while ($count > 0);
            if (preg_match('/@(\w+)@/', $level, $cast)) {
                $this->add('pug-cast', $file, $line, "($cast[1]) inside a tag's attributes: Phug ends the attribute list there and the view fails to compile",
                    'call a function instead: strval($b), intval($b), !empty($b), or set a variable on a - line above');
            }
        }
    }

    /**
     * The text between the parentheses of a Pug tag's attributes (a(href=...) text): balanced, quotes skipped; '' without
     */
    private static function pugAttributes($code)
    {
        if (!preg_match('/^[\w#.:-]*\(/', $code, $m)) {
            return '';
        }
        $depth = 0;
        $quote = null;
        $start = strlen($m[0]);
        for ($i = $start - 1, $n = strlen($code); $i < $n; $i++) {
            $c = $code[$i];
            if ($quote !== null) {
                if ($c === '\\') $i++;
                elseif ($c === $quote) $quote = null;
            } elseif ($c === '"' || $c === "'") {
                $quote = $c;
            } elseif ($c === '(') {
                $depth++;
            } elseif ($c === ')' && --$depth === 0) {
                return substr($code, $start, $i - $start);
            }
        }
        return substr($code, $start);
    }

    private function pugModels($file, $line, $expr)
    {
        $models = $this->models();
        if (preg_match('/\bnew\s+\\\\?([A-Za-z_]\w*)\s*\(/', $expr, $m) && in_array($m[1], $models, true)) {
            $this->addModelFinding($file, $line, 'new ' . $m[1] . '()', false);
        } elseif (preg_match('/\b([A-Za-z_]\w*)::([A-Za-z_]\w*)\s*\(/', $expr, $m) && ($m[1] === 'Database' || in_array($m[1], $models, true))) {
            $this->addModelFinding($file, $line, $m[1] . '::' . $m[2] . '()', false);
        }
    }

    // --- layouts and client code -------------------------------------------------------------

    /**
     * importmap-missing: a layout of the project's own (a Pug file with doctype) that loads module scripts, or whose
     * pages do, without != importmap() before them; a client app's index.php that imports capabilities.js without it
     */
    /**
     * manifest-missing (2.42.0): a layout of the project's own (a view with doctype) that neither links the web app
     * manifest nor includes a file that does (../modules/metadata prints it): browsers cannot install those pages, and
     * an iPhone cannot add them to the Home Screen, where web push works (G208)
     */
    private function checkManifest()
    {
        if (!$this->wanted('manifest-missing') || !is_file($this->root . '/public/manifest.webmanifest')) return;
        $links = function ($text) { return strpos($text, 'manifest_link(') !== false || preg_match('/rel\s*=\s*[\'"]manifest[\'"]/', $text) || preg_match('#include\s+\S*modules/metadata\b#', $text); };
        foreach (array_filter($this->walk('application/views'), function ($f) { return substr($f, -4) === '.pug'; }) as $view) {
            if ($this->isTemplate($view) || !$this->inScope($view)) continue;
            $text = (string) @file_get_contents($this->root . '/' . $view);
            if (!preg_match('/^\s*doctype\b/mi', $text) || $links($text)) continue;
            $found = false;
            if (preg_match_all('/^\s*include\s+(\S+)/m', $text, $includes)) {
                foreach ($includes[1] as $include) {
                    $path = dirname($this->root . '/' . $view) . '/' . $include;
                    if (!is_file($path)) $path .= '.pug';
                    if (is_file($path) && $links((string) file_get_contents($path))) { $found = true; break; }
                }
            }
            if (!$found) {
                $this->add('manifest-missing', $view, 1,
                    'a layout of its own without the web app manifest: browsers cannot install these pages, and an iPhone cannot add them to the Home Screen, where alerts (web push) work',
                    'print != manifest_link() in its head, or include ../modules/metadata (which prints it)');
            }
        }
    }

    private function checkLayouts()
    {
        if (!$this->wanted('importmap-missing')) return;
        $views = array_values(array_filter($this->walk('application/views'), function ($f) { return substr($f, -4) === '.pug'; }));
        $moduleIn = function ($text) { return preg_match('/script\([^)]*type\s*=\s*[\'"]module[\'"]/', $text, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : null; };
        $pagesUseModules = false;
        foreach ($views as $view) {
            if ($moduleIn((string) @file_get_contents($this->root . '/' . $view)) !== null) { $pagesUseModules = true; break; }
        }
        foreach ($views as $view) {
            if ($this->isTemplate($view) || !$this->inScope($view)) continue;
            $text = (string) @file_get_contents($this->root . '/' . $view);
            if (!preg_match('/^\s*doctype\b/mi', $text)) continue;
            $module = $moduleIn($text);
            $map = strpos($text, 'importmap(');
            // the import map printed by a file it includes (include head) counts where the include stands
            if ($map === false && preg_match_all('/^\s*include\s+(\S+)/m', $text, $includes, PREG_OFFSET_CAPTURE)) {
                foreach ($includes[1] as $include) {
                    $path = dirname($this->root . '/' . $view) . '/' . $include[0];
                    if (!is_file($path)) $path .= '.pug';
                    if (is_file($path) && strpos((string) file_get_contents($path), 'importmap(') !== false) { $map = $include[1]; break; }
                }
            }
            if ($map === false && ($module !== null || $pagesUseModules)) {
                $this->add('importmap-missing', $view, $module !== null ? substr_count(substr($text, 0, $module), "\n") + 1 : 1,
                    'a layout of its own without != importmap(): after a release, pages can import an old cached capabilities.js and stop',
                    'print != importmap() in its head, before any script(type=\'module\')');
            } elseif ($map !== false && $module !== null && $module < $map) {
                $this->add('importmap-missing', $view, substr_count(substr($text, 0, $module), "\n") + 1,
                    'a module script comes before != importmap(): the browser ignores an import map that comes after it',
                    'move != importmap() up, before the first script(type=\'module\')');
            }
        }
        foreach ($this->walk('public') as $file) {
            if (!preg_match('#^public/([^/]+)/index\.php$#', $file, $m) || in_array($m[1], self::PUBLIC_SHIPPED, true) || !$this->inScope($file)) continue;
            $text = (string) @file_get_contents($this->root . '/' . $file);
            if (strpos($text, 'capabilities.js') !== false && strpos($text, 'importmap(') === false) {
                $this->add('importmap-missing', $file, 1, 'a client app that imports capabilities.js without the import map',
                    'add <?php echo importmap(); ?> in its head, before its module scripts');
            }
        }
    }

    private function inScope($file)
    {
        if (!$this->paths) return true;
        foreach ($this->paths as $p) if ($file === $p || strpos($file, $p . '/') === 0) return true;
        return false;
    }

    /**
     * secret-in-client: keys in Vite variables, or the legacy API key sent as a Bearer from a page
     */
    private function checkClient($file, $text)
    {
        $lines = preg_split('/\R/', $text);
        $isEnv = strpos(basename($file), '.env') === 0;
        foreach ($lines as $n => $line) {
            if (preg_match('/\bVITE_[A-Z0-9_]*(KEY|TOKEN|SECRET|PASSWORD)\b/', $line, $m) && ($isEnv || strpos($line, 'import.meta.env') !== false || strpos($line, 'process.env') !== false)) {
                $this->add('secret-in-client', $file, $n + 1, $m[0] . ' is built into the bundle, where anyone can read it',
                    'browser code uses the session through the generated JS client; programs and agents keep a token (php caligrafer.php token create) on their own side');
            }
            if (preg_match('/Bearer\s*[\'"`]?\s*(\+|\$\{)\s*[\w.]*(api_?key|API_?KEY|apiKey)/i', $line)) {
                $this->add('secret-in-client', $file, $n + 1, 'a page sends the legacy API key as a Bearer: it is public in the page and refused online (LEGACY_API_KEY=false)',
                    'send the session with apiHeaders() (X-CSRF-Token), or call the capability through the generated JS client');
            }
        }
    }
}
