<?php
/**
 * Doctor.php
 * Read-only health check of a project and of the services it is configured for (php caligrafer.php doctor)
 * @copyright 2026
 *
*/

namespace Caligrafy;

// Framework::VERSION on the first line of the report: Framework.php is always loaded (index.php, caligrafer.php)

/**
 * Class Doctor
 * Every check is read-only: it lists, reads or connects, it never creates, charges or sends anything
 * (the only exception is Watson when its assistants cannot be listed: a session is opened and closed right away).
 * Secret values are never printed: at most a known prefix and the last 4 characters.
 *
 * Base URLs can be overridden (tests, proxies, regional endpoints): OPENAI_API_BASE, GROQ_API_BASE, AGENT_API_BASE,
 * STRIPE_API_BASE, COINBASE_API_BASE. Watson always uses WATSON_URL.
 */
class Doctor
{
    const CHECKS = ['project', 'database', 'packages', 'openai', 'groq', 'agent', 'stripe', 'coinbase', 'watson', 'mail'];
    const LABELS = ['project' => 'Project', 'database' => 'Database', 'packages' => 'Packages', 'openai' => 'OpenAI', 'groq' => 'Groq', 'agent' => 'Agent provider', 'stripe' => 'Stripe',
                    'coinbase' => 'Coinbase Business', 'watson' => 'Watson', 'mail' => 'Mail'];
    const TIMEOUT = 8;
    const AUDIT_TIMEOUT = 30;   // seconds for composer audit, which asks Packagist

    // values of framework/settings/.env.example that only mean "not configured yet"
    const PLACEHOLDERS = ['your-smtp-host', 'pk_test_1234', 'sk_test_1234', 'pk_live_1234', 'sk_live_1234'];

    // known key prefixes: a key that starts with the name but misses the separator is a copy/paste error
    const PREFIXES = ['sk-proj-', 'sk-svcacct-', 'sk-admin-', 'gsk_', 'sk_test_', 'sk_live_', 'rk_test_', 'rk_live_', 'pk_test_', 'pk_live_'];

    private $root;
    private $only;
    private $results = [];
    private $envFile;

    public function __construct($root = '.', $only = null, $envFile = '.env')
    {
        $this->root = rtrim($root, '/');
        $this->envFile = $envFile;
        $this->only = $only? array_map('trim', explode(',', strtolower($only))) : self::CHECKS;
    }

    /**
     * Runs the checks and prints the report
     * @return int exit code: 0 without FAIL, 1 otherwise
     */
    public function run($json = false)
    {
        $unknown = array_diff($this->only, self::CHECKS);
        if ($unknown) {
            fwrite(STDERR, "Unknown check(s): " . implode(', ', $unknown) . ". Available: " . implode(', ', self::CHECKS) . "\n");
            return 1;
        }
        foreach (self::CHECKS as $check) {
            if (!in_array($check, $this->only)) continue;
            try {
                $this->$check();
            } catch (\Throwable $e) {
                $this->add($check, ucfirst($check), 'FAIL', $this->scrub($e->getMessage()), 'unexpected error while checking');
            }
        }
        $counts = array_count_values(array_column($this->results, 'status')) + ['OK' => 0, 'WARN' => 0, 'FAIL' => 0, 'SKIP' => 0];
        if ($json) {
            print(json_encode(['version' => Framework::VERSION, 'results' => $this->results, 'summary' => $counts], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        } else {
            print("\nCaligrafy doctor (read-only): Caligrafy Quill " . Framework::VERSION . "\n");
            $section = null;
            foreach ($this->results as $r) {
                if ($r['check'] !== $section) {
                    $section = $r['check'];
                    print("\n " . self::LABELS[$section] . "\n");
                }
                printf("  %-4s  %s: %s\n", $r['status'], $r['name'], $r['message']);
                if ($r['fix']) print("        -> " . $r['fix'] . "\n");
            }
            printf("\n %d OK, %d WARN, %d FAIL, %d SKIP\n\n", $counts['OK'], $counts['WARN'], $counts['FAIL'], $counts['SKIP']);
        }
        return $counts['FAIL'] > 0? 1 : 0;
    }

    public function results()
    {
        return $this->results;
    }

    // --- checks ---------------------------------------------------------------------------------

    private function project()
    {
        $php = PHP_VERSION;
        version_compare($php, '8.3.0', '>=')? $this->add('project', 'PHP', 'OK', $php)
            : $this->add('project', 'PHP', 'FAIL', "$php is too old", 'Caligrafy Quill needs PHP 8.3 or later');

        $required = ['curl', 'json', 'mbstring', 'openssl', 'pdo'];
        $optional = ['gd' => 'image uploads and resizing', 'sodium' => 'Coinbase Ed25519 keys', 'intl' => 'localization', 'zip' => 'Composer'];
        $missing = array_filter($required, function ($e) { return !extension_loaded($e); });
        $missing? $this->add('project', 'Extensions', 'FAIL', 'missing ' . implode(', ', $missing), 'install the PHP extensions (the Docker image has them all)')
            : $this->add('project', 'Extensions', 'OK', implode(', ', $required));
        $missingOptional = array_filter(array_keys($optional), function ($e) { return !extension_loaded($e); });
        if ($missingOptional) {
            $this->add('project', 'Optional extensions', 'WARN', implode(', ', array_map(function ($e) use ($optional) { return "$e ({$optional[$e]})"; }, $missingOptional)) . ' not loaded',
                'install them if you use these features');
        }

        is_file($this->root . '/vendor/autoload.php')? $this->add('project', 'vendor/', 'OK', 'Composer dependencies installed')
            : $this->add('project', 'vendor/', 'FAIL', 'vendor/autoload.php not found', 'run composer install');
        is_file($this->envFile)? $this->add('project', $this->envFile, 'OK', 'present')
            : $this->add('project', $this->envFile, 'FAIL', 'missing', 'cp framework/settings/.env.example .env, then php caligrafer.php initialize');

        foreach (['APP_KEY', 'API_KEY'] as $key) {
            $value = $this->env($key);
            if ($value === '') $this->add('project', $key, 'FAIL', 'not set', 'php caligrafer.php generatekeys (or initialize) and put the keys in .env');
            else $this->secret('project', $key, $value);
        }

        $legacy = strtolower(trim((string) $this->env('LEGACY_API_KEY')));
        in_array($legacy, ['false', '0', 'off', 'no'], true) ? $this->add('project', 'Legacy API key', 'OK', 'off: API clients use personal access tokens')
            : $this->add('project', 'Legacy API key', 'OK', 'allowed (every generated key is the same key: full access, no revocation); set LEGACY_API_KEY=false once clients use tokens');
        // pages that send the legacy key break where it is off (Caligrafy Cloud turns it off): they use apiHeaders()
        $senders = array();
        foreach (glob($this->root . '/public/*/scripts/*.js') ?: array() as $script) {
            if (preg_match('/Bearer\s*[\'"]?\s*\+\s*apiKey/', (string) @file_get_contents($script))) {
                $senders[] = substr($script, strlen($this->root) + 1);
            }
        }
        if ($senders) {
            $this->add('project', 'Pages and the API key', 'WARN', implode(', ', $senders) . ' send the legacy API key: public in the page, and refused where LEGACY_API_KEY=false (Caligrafy Cloud)',
                "send { headers: apiHeaders() } instead: the session and its X-CSRF-Token (public/js/services/app.js)");
        }
        // the Claude Code plugin: its own source name (a shared "caligrafy" gives every project the first one's plugin)
        $source = class_exists('Caligrafy\\PluginSource') ? PluginSource::name($this->root) : null;
        $frameworkRepository = PluginSource::isFramework($this->root);   // the source people add from GitHub keeps its name
        if ($source === PluginSource::SHARED && $frameworkRepository) {
            // the framework's own repository is never updated: its plugin changes with every release, so compare too;
            // and a clone opened in Claude Code may have taken the name "caligrafy" for its own folder
            $installed = PluginSource::installedVersion($source, $this->root);
            $version = PluginSource::projectVersion($this->root);
            $where = PluginSource::registeredPath($source);
            if ($where !== null && realpath($where) !== realpath($this->root)) {
                $this->add('project', 'Claude Code plugin', 'WARN', "caligrafy-quill@caligrafy is read from $where, not this repository: another clone of the framework took the name",
                    'php caligrafer.php plugin (registers this repository again), then restart claude here');
            } elseif ($installed !== null && $version !== null && $installed !== $version) {
                $this->add('project', 'Claude Code plugin', 'WARN', "Claude Code runs caligrafy-quill $installed, this repository has $version: its newer skills are missing",
                    'php caligrafer.php plugin (refreshes Claude Code\'s copy), then restart claude here');
            } else {
                $this->add('project', 'Claude Code plugin', 'OK', 'caligrafy-quill@caligrafy: the framework\'s own repository' . ($installed !== null ? " $installed" : ''));
            }
        } elseif ($source === PluginSource::SHARED && is_dir($this->root . '/application')) {
            $this->add('project', 'Claude Code plugin', 'WARN', 'its source is named "caligrafy", like every other project: Claude Code may load another project\'s plugin, or none',
                'php caligrafer.php plugin (gives it its own name and registers it)');
        } elseif ($source === PluginSource::SHARED) {
            // a plain clone of the framework: opened in Claude Code, it takes the name of the framework's own source
            $this->add('project', 'Claude Code plugin', 'WARN', 'a clone of the framework whose plugin source is still "caligrafy": Claude Code reads every project\'s caligrafy-quill@caligrafy from here',
                'php caligrafer.php plugin (gives it its own name); in the framework\'s own repository: php caligrafer.php plugin --framework');
        } elseif ($source !== null && $source !== PluginSource::SHARED) {
            $where = PluginSource::registeredPath($source);
            if ($where !== null && realpath($where) !== realpath($this->root)) {
                $this->add('project', 'Claude Code plugin', 'WARN', "$source is read from $where, not this folder", 'php caligrafer.php plugin');
            } elseif ($where !== null && ($installed = PluginSource::installedVersion($source, $this->root)) !== null
                && ($version = PluginSource::projectVersion($this->root)) !== null && $installed !== $version) {
                // Claude Code runs its own copy of the plugin, made at install time: the project's newer skills are missing
                $this->add('project', 'Claude Code plugin', 'WARN', "Claude Code runs caligrafy-quill $installed, this project has $version: its newer skills are missing",
                    'php caligrafer.php plugin (refreshes Claude Code\'s copy), then restart claude here');
            } else {
                $this->add('project', 'Claude Code plugin', 'OK', "caligrafy-quill@$source" . ($where === null ? ' (not registered yet: php caligrafer.php plugin, or start claude here)'
                    : (($v = PluginSource::installedVersion($source, $this->root)) !== null ? " $v" : '')));
            }
        }
        // a form handled by a script and sent with no method falls back to GET when the script does not run: its fields,
        // passwords included, end up in the address, the browser history and the server logs
        $forms = self::formsWithoutMethod($this->root);
        if ($forms) {
            $this->add('project', 'Forms', 'WARN', 'no method on a form with an email or a password: ' . implode(', ', $forms) . ' (sent as a GET, in the address, when its script does not run)',
                "add method='POST' to the form (its script still sends it; without the script it is never a GET)");
        }
        // scheduled jobs: an invalid application/config/schedule.php fails schedule list and the deploy on Caligrafy Cloud
        if (is_file($this->root . '/' . Scheduler::FILE)) {
            try {
                $jobs = (new Scheduler($this->root))->jobs(class_exists(Capabilities::class) && is_dir($this->root . '/application/services'));
                $this->add('project', 'Schedule', 'OK', count($jobs) . ' job(s): ' . implode(', ', array_map(function ($j) { return $j['name']; }, $jobs)));
            } catch (\Throwable $e) {
                $this->add('project', 'Schedule', 'FAIL', str_replace("\n", ' ', $e->getMessage()), 'fix ' . Scheduler::FILE . ' (php caligrafer.php schedule list)');
            }
        }
        $this->tokenScopes();
        // notifications: the web push keys come as a set (php caligrafer.php notify keys); half a set sends nothing
        $vapid = array_filter(array('VAPID_PUBLIC_KEY', 'VAPID_PRIVATE_KEY', 'VAPID_SUBJECT'), function ($k) { return trim((string) $this->env($k)) !== ''; });
        if (count($vapid) === 3) {
            $this->add('project', 'Notifications', 'OK', 'web push keys set');
        } elseif ($vapid) {
            $this->add('project', 'Notifications', 'WARN', 'only ' . implode(', ', $vapid) . ' of the web push keys is set: push sends nothing',
                'set all three, or empty them and run php caligrafer.php notify keys');
        }
        $this->optionalFeatures();
        // two Pug mistakes that do not show until the page renders: a $ before digits is read as a variable and vanishes
        // ($40 shows as nothing), and code on the same line as a one-line - if / - foreach does not compile
        $pug = self::pugPitfalls($this->root);
        if ($pug) {
            $this->add('project', 'Pug', 'WARN', implode(', ', array_slice($pug, 0, 6)) . (count($pug) > 6 ? ' and ' . (count($pug) - 6) . ' more' : ''),
                "write &#36; for a dollar sign before digits; put the code of - if / - foreach on the lines under it (or use an expression)");
        }
        // error details are for development: on a site served over HTTPS they show file paths and SQL to visitors
        $debug = in_array(strtolower(trim((string) $this->env('APP_DEBUG'))), ['true', '1', 'on', 'yes'], true);
        if ($debug && strtolower(trim((string) $this->env('APP_PROTOCOL'))) === 'https') {
            $this->add('project', 'APP_DEBUG', 'WARN', 'true on a site served over HTTPS: visitors see error details', 'set APP_DEBUG=false in .env');
        }
        $leftover = array_values(array_filter(defined('FRAMEWORK_MOVED_FILES') ? FRAMEWORK_MOVED_FILES : array(), function ($file) { return is_file($this->root . '/framework/' . $file); }));
        if ($leftover) {
            $this->add('project', 'Framework files', 'WARN', 'old copies of files that moved to framework/interfaces in 2.1.2: framework/' . implode(', framework/', $leftover) . ' (never loaded)',
                'delete them: rm ' . implode(' ', array_map(function ($f) { return 'framework/' . $f; }, $leftover)));
        }
        $uploads = $this->root . '/public/uploads';
        if (!is_dir($uploads)) $this->add('project', 'public/uploads', 'WARN', 'missing', 'mkdir -p public/uploads && chmod -R 777 public/uploads');
        elseif (!is_writable($uploads)) $this->add('project', 'public/uploads', 'WARN', 'not writable by ' . get_current_user(), 'chmod -R 777 public/uploads');
        else $this->add('project', 'public/uploads', 'OK', 'writable');

        $this->webApp();
        $this->languages();
        $this->processes();
        $this->settingsTraps();
        $this->mobileApps();

        // DESIGN_STYLE: the selected design style and its override stylesheet (php caligrafer.php design)
        list($status, $message, $fix) = Designs::status($this->root);
        $this->add('project', 'Design style', $status, $message, $fix);

        if (!is_dir($this->root . '/application')) {
            $this->add('project', 'Templates', 'FAIL', 'application/ not found', 'php caligrafer.php initialize');
            return;
        }
        $plan = (new Upgrader($this->root))->plan();
        $statuses = array_count_values(array_column($plan, 'status'));
        $updatable = ($statuses['outdated'] ?? 0) + ($statuses['missing'] ?? 0);
        $manifest = is_file($this->root . '/application/' . Upgrader::MANIFEST);
        if ($updatable) {
            $this->add('project', 'Templates', 'WARN', "$updatable template file(s) older than this framework version" . ($manifest? '' : ' (no upgrade manifest: older project)'),
                'php caligrafer.php upgrade (dry run), then php caligrafer.php upgrade --apply');
        } else {
            $this->add('project', 'Templates', 'OK', 'application/ is up to date with the framework templates' . (isset($statuses['customized'])? " ({$statuses['customized']} customized)" : ''));
        }
    }

    /**
     * PHP processes of the production image (2.26.0, docker/production/start.sh): PHP_PROCESSES, by default 2 per CPU
     * (at least 4), or 6 per CPU (at least 16) when an AI key is set. A request that waits on an outside service holds
     * its process, so an app that calls an AI service needs more processes than requests waiting at the same time.
     */
    private function processes()
    {
        $set = trim((string) $this->env('PHP_PROCESSES'));
        $ai = array_values(array_filter(['OPEN_AI_KEY', 'GROQ_API_KEY', 'ANTHROPIC_API_KEY', 'AGENT_API_KEY', 'TOGETHER_API_KEY', 'FIREWORKS_API_KEY', 'OPENROUTER_API_KEY', 'WATSON_API_KEY'], function ($k) {
            $v = trim((string) $this->env($k));
            return $v !== '' && !in_array($v, self::PLACEHOLDERS, true);
        }));
        if ($set === '') {
            $this->add('project', 'PHP processes', 'OK', 'PHP_PROCESSES not set: the production image runs '
                . ($ai ? '6 per CPU, at least 16 (this app calls an AI service: ' . implode(', ', $ai) . ')' : '2 per CPU, at least 4 (no AI key is set)'));
            return;
        }
        if (!ctype_digit($set) || (int) $set < 1) {
            $this->add('project', 'PHP processes', 'WARN', "PHP_PROCESSES=$set is not a positive number: the image uses its default", 'PHP_PROCESSES=16 (or remove it)');
            return;
        }
        if ($ai && (int) $set < 16) {
            $this->add('project', 'PHP processes', 'WARN', "PHP_PROCESSES=$set and this app calls an AI service (" . implode(', ', $ai) . '): '
                . "$set requests waiting on it at once leave no process for other pages", 'PHP_PROCESSES=24 or more (each process uses about 3 MB when idle)');
            return;
        }
        $this->add('project', 'PHP processes', 'OK', "PHP_PROCESSES=$set");
    }

    /**
     * Settings that silently do nothing (2.26.2), reported only when one is wrong: a SESSION_NAME PHP refuses (the cookie
     * stays PHPSESSID), and a Google tag that can never print (a Universal Analytics id, or APP_ENV is not production)
     */
    private function settingsTraps()
    {
        $session = $this->env('SESSION_NAME');
        if ($session !== '' && !preg_match('/^(?=.*[A-Za-z])[A-Za-z0-9_]{1,64}$/', $session)) {
            $this->add('project', 'Session cookie', 'WARN', "SESSION_NAME=$session is not a cookie name PHP accepts: the session cookie stays PHPSESSID",
                'letters, digits and underscores, with at least one letter, like SESSION_NAME=myapp_session');
        }
        $domain = $this->env('SESSION_DOMAIN');
        require_once dirname(__DIR__) . '/helpers/session.php';
        if ($domain !== '' && caligrafySessionDomain($domain, trim($domain, '.')) === '') {
            $this->add('project', 'Session cookie', 'WARN', "SESSION_DOMAIN=$domain is not a domain name: the session cookie stays on each host",
                'a domain name without a scheme or a path, like SESSION_DOMAIN=example.com');
        }
        $tag = $this->env('GOOGLE_ANALYTICS_ID');
        if ($tag === '') return;
        if (stripos($tag, 'UA-') === 0) {
            $this->add('project', 'Google tag', 'WARN', "GOOGLE_ANALYTICS_ID=$tag is a Universal Analytics id: Google stopped collecting them in 2023",
                'GOOGLE_ANALYTICS_ID=G-... (the measurement id of a Google Analytics 4 web stream), or empty');
        } elseif (strtolower($this->env('APP_ENV')) !== 'production') {
            $this->add('project', 'Google tag', 'WARN', 'GOOGLE_ANALYTICS_ID is set, but the layout prints the tag only when APP_ENV=production (now ' . ($this->env('APP_ENV') ?: 'empty') . ')',
                'nothing to do on a computer used for development; on the live server, APP_ENV=production');
        }
    }

    /**
     * The phone apps (2.27.0, php caligrafer.php mobile): each public/<name>/capacitor.config.json has a Route::mobile
     * whose scheme is its appId (else its sign-in has nowhere to come back), Route::capabilities (what it calls), and
     * its store builds call https. Reported only when the project has one
     */
    private function mobileApps()
    {
        $web = (string) @file_get_contents($this->root . '/application/config/routing/web.php');
        $active = preg_replace('#^\s*(//|\#).*$#m', '', $web);   // commented-out lines declare nothing
        foreach (glob($this->root . '/public/*/capacitor.config.json') ?: array() as $file) {
            $folder = 'public/' . basename(dirname($file));
            $config = json_decode((string) file_get_contents($file), true);
            $id = strtolower((string) ($config['appId'] ?? ''));
            if ($id === '') {
                $this->add('project', "Phone app $folder", 'WARN', 'capacitor.config.json has no appId', 'php caligrafer.php mobile <name> writes it: the app id, such as com.example.books');
                continue;
            }
            if (!preg_match('/Route::mobile\s*\(/', $active)) {
                $this->add('project', "Phone app $folder", 'WARN', "no Route::mobile in web.php: the app ($id) cannot sign anyone in",
                    "after Route::auth(): Route::mobile(['scheme' => '$id']);");
                continue;
            }
            if (stripos($active, "'$id'") === false && stripos($active, "\"$id\"") === false) {
                $this->add('project', "Phone app $folder", 'WARN', "Route::mobile does not name $id: the sign-in page refuses this app",
                    "Route::mobile(['scheme' => '$id']) (or a list with it)");
                continue;
            }
            if (!preg_match('/Route::capabilities\s*\(/', $active)) {
                $this->add('project', "Phone app $folder", 'WARN', 'no Route::capabilities in web.php: the app has nothing to call', "Route::capabilities('/capabilities');");
                continue;
            }
            $production = (string) @file_get_contents(dirname($file) . '/.env.production');
            if (preg_match('/^VITE_API_ROUTE=(.*)$/m', $production, $m) && !preg_match('#^https://#', trim($m[1]))) {
                $this->add('project', "Phone app $folder", 'WARN', 'its store builds call ' . (trim($m[1]) ?: 'no address') . ': Apple and Google refuse plain http',
                    "VITE_API_ROUTE=https://<the site online> in $folder/.env.production");
                continue;
            }
            $this->add('project', "Phone app $folder", 'OK', "$id signs in through Route::mobile");
        }
    }

    /**
     * The languages (2.28.0, Caligrafy\Lang): each code of APP_LOCALES has a valid application/lang/<code>.json, and
     * the words of APP_LOCALE's file are in the others
     */
    private function languages()
    {
        $setting = trim((string) $this->env('APP_LOCALES'));
        if ($setting === '') {
            return;
        }
        $codes = array_values(array_unique(array_filter(array_map(function ($c) { return strtolower(str_replace('_', '-', trim($c))); }, explode(',', $setting)))));
        $default = strtolower(str_replace('_', '-', trim((string) $this->env('APP_LOCALE')))) ?: $codes[0];
        if (!in_array($default, $codes, true) && in_array(explode('-', $default)[0], $codes, true)) {
            $default = explode('-', $default)[0];   // en_US is en
        }
        if (!in_array($default, $codes, true)) {
            $this->add('project', 'Languages', 'WARN', "APP_LOCALE=$default is not in APP_LOCALES ($setting): " . $codes[0] . ' is used', 'set APP_LOCALE to one of APP_LOCALES, or empty');
            $default = $codes[0];
        }
        $words = array();
        $problems = array();
        foreach ($codes as $code) {
            $file = 'application/lang/' . $code . '.json';
            if (!is_file($this->root . '/' . $file)) {
                $problems[] = "$file is missing";
                continue;
            }
            $data = json_decode((string) file_get_contents($this->root . '/' . $file), true);
            if (!is_array($data)) {
                $problems[] = "$file is not valid JSON (" . json_last_error_msg() . ')';
                continue;
            }
            $flat = array();
            $walk = function ($node, $prefix) use (&$walk, &$flat) {
                foreach ($node as $k => $v) {
                    if (is_array($v) && $v && array_keys($v) !== range(0, count($v) - 1)) $walk($v, $prefix . $k . '.');
                    elseif (is_scalar($v)) $flat[$prefix . $k] = true;
                }
            };
            $walk($data, '');
            $words[$code] = $flat;
        }
        if ($problems) {
            $this->add('project', 'Languages', 'WARN', implode('; ', $problems), 'pages fall back to ' . $default . ' and then show the keys themselves');
            return;
        }
        $gaps = array();
        foreach ($codes as $code) {
            if ($code === $default) continue;
            $missing = array_diff_key($words[$default], $words[$code]);
            if ($missing) $gaps[] = $code . ' lacks ' . count($missing) . ' (' . implode(', ', array_slice(array_keys($missing), 0, 3)) . (count($missing) > 3 ? '...' : '') . ')';
        }
        $gaps ? $this->add('project', 'Languages', 'WARN', implode('; ', $gaps), 'those words show in ' . $default . ' until they are translated')
            : $this->add('project', 'Languages', 'OK', implode(', ', $codes) . ': ' . count($words[$default]) . ' words each, ' . $default . ' by default');
    }

    /**
     * Install to home screen: public/manifest.webmanifest is valid and its icons exist (paths are relative to public/),
     * and the optional service worker (PWA_SERVICE_WORKER) has its files and HTTPS in production
     */
    private function webApp()
    {
        $this->cardViews();
        $public = $this->root . '/public/';
        $name = 'public/manifest.webmanifest';
        if (!is_file($public . 'manifest.webmanifest')) {
            $this->add('project', $name, 'WARN', 'missing: browsers will not offer to install the app', 'copy public/manifest.webmanifest from the framework');
        } else {
            $manifest = json_decode((string)file_get_contents($public . 'manifest.webmanifest'), true);
            if (!is_array($manifest)) {
                $this->add('project', $name, 'WARN', 'not valid JSON: ' . json_last_error_msg(), 'fix the JSON (compare with the framework copy)');
            } else {
                $missing = [];
                $sizes = [];
                foreach (is_array($manifest['icons'] ?? null)? $manifest['icons'] : [] as $icon) {
                    $src = (string)($icon['src'] ?? '');
                    if ($src === '' || preg_match('#^/|^\w+:#', $src)) continue; // absolute URLs are not checked
                    if (is_file($public . parse_url($src, PHP_URL_PATH))) $sizes = array_merge($sizes, explode(' ', (string)($icon['sizes'] ?? '')));
                    else $missing[] = $src;
                }
                $absent = array_diff(['name', 'start_url'], array_keys(array_filter($manifest)));
                $sizesMissing = array_diff(['192x192', '512x512'], $sizes);
                if ($missing) $this->add('project', $name, 'WARN', 'icon(s) not found: ' . implode(', ', array_unique($missing)), 'icon paths are relative to public/');
                elseif ($absent) $this->add('project', $name, 'WARN', 'no ' . implode(', ', $absent), 'browsers need a name and a start_url to install the app');
                elseif ($sizesMissing) $this->add('project', $name, 'WARN', 'no ' . implode(' or ', $sizesMissing) . ' icon', 'Chrome needs a 192x192 and a 512x512 icon to install the app');
                else $this->add('project', $name, 'OK', count($manifest['icons']) . ' icon(s) found');
            }
        }

        if (!filter_var($this->env('PWA_SERVICE_WORKER'), FILTER_VALIDATE_BOOLEAN)) return;
        $absentFiles = array_filter(['sw.js', 'offline.html'], function ($f) use ($public) { return !is_file($public . $f); });
        if ($absentFiles) {
            $this->add('project', 'Service worker', 'WARN', 'PWA_SERVICE_WORKER=true but public/' . implode(', public/', $absentFiles) . ' missing', 'copy them from the framework');
        } elseif (strtolower($this->env('APP_ENV')) === 'production' && strtolower($this->env('APP_PROTOCOL')) !== 'https') {
            $this->add('project', 'Service worker', 'WARN', 'browsers only register service workers over HTTPS (or on localhost)', 'APP_PROTOCOL=https in production');
        } else {
            $this->add('project', 'Service worker', 'OK', 'public/sw.js registered by the layout (offline page only)');
        }
    }

    private function database()
    {
        $active = strtolower($this->env('DB_ACTIVATE'));
        if (!in_array($active, ['true', '1', 'yes', 'on'])) {
            $this->add('database', 'Database', 'SKIP', 'DB_ACTIVATE is not true');
            return;
        }
        $driver = $this->env('DB_CONNECTION') ?: 'mysql';
        if (!extension_loaded("pdo_$driver")) {
            $this->add('database', 'Database', 'FAIL', "the pdo_$driver extension is not loaded", "install pdo_$driver or use the Docker server (php caligrafer.php server start)");
            return;
        }
        $host = $this->env('DB_HOST');
        $where = "$driver://" . $host . ($this->env('DB_PORT')? ':' . $this->env('DB_PORT') : '') . '/' . $this->env('DB_DATABASE');
        try {
            $pdo = new \PDO(\Caligrafy\Database::dsn($driver, $host, $this->env('DB_DATABASE'), $this->env('DB_PORT') ?: null),
                $this->env('DB_USERNAME'), $this->env('DB_PASSWORD'), [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $this->add('database', 'Database', 'OK', "connected to $where (server " . $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION) . ')');
            $missing = [];
            $tables = ['caligrafy_tokens', 'caligrafy_audit', 'caligrafy_job_runs', 'caligrafy_jobs', 'caligrafy_cache', 'caligrafy_migrations'];
            foreach ($tables as $table) {
                try { $pdo->query("SELECT 1 FROM $table LIMIT 1"); } catch (\PDOException $e) { $missing[] = $table; }
            }
            $missing ? $this->add('database', 'Framework tables', 'SKIP', implode(', ', $missing) . ' not installed (tokens, the audit log, MCP, scheduled and background jobs, the cache, migrations need them)', 'php caligrafer.php platform install')
                : $this->add('database', 'Framework tables', 'OK', 'tokens, audit log, job runs, jobs, cache and migrations installed');
            $this->migrations($pdo);
            $this->connections($pdo, $driver);
            // Snap (2.23.0): its tables matter only to an app that declares Route::snap()
            $routes = is_file($this->root . '/application/config/routing/web.php') ? (string) file_get_contents($this->root . '/application/config/routing/web.php') : '';
            if (preg_match('/Route::snap\s*\(/', $routes)) {
                try {
                    $pdo->query('SELECT 1 FROM caligrafy_snap_turns LIMIT 1');
                    $this->add('database', 'Snap', 'OK', 'Route::snap() and its tables (caligrafy_snap_*)');
                } catch (\PDOException $e) {
                    $this->add('database', 'Snap', 'FAIL', 'Route::snap() is declared but its tables are missing: /assistant says "Snap is almost ready"', 'php caligrafer.php snap install');
                }
            }
        } catch (\PDOException $e) {
            $message = $this->scrub($e->getMessage());
            $fix = 'check the DB_* values in .env';
            if (stripos($message, 'getaddrinfo') !== false || stripos($message, 'Name or service not known') !== false) {
                $fix = $host === 'mysql'? "DB_HOST=mysql only resolves inside Docker: run the command in the container (docker compose exec dev-box php caligrafer.php doctor) or use 127.0.0.1"
                    : 'DB_HOST cannot be resolved: use mysql inside Docker, localhost or 127.0.0.1 otherwise';
            } elseif (stripos($message, 'refused') !== false || stripos($message, 'No such file') !== false) {
                $fix = 'the database server is not running or not on this host/port (php caligrafer.php server start)';
            } elseif (stripos($message, 'Access denied') !== false) {
                $fix = 'wrong DB_USERNAME / DB_PASSWORD';
            } elseif (stripos($message, 'Unknown database') !== false) {
                $fix = 'create the database ' . $this->env('DB_DATABASE') . ' (phpMyAdmin on http://localhost:' . \Caligrafy\Quickstart::dockerPort($this->root, 'phpmyadmin') . ' with Docker)';
            }
            $this->add('database', 'Database', 'FAIL', "$where: $message", $fix);
        }
    }

    /**
     * Persistent connections (2.26.0): each PHP process of the web server keeps one open, so the database must allow
     * at least as many connections as processes, with room for the command line, the queue and other apps
     */
    private function connections(\PDO $pdo, $driver)
    {
        $persistent = !in_array(strtolower(trim((string) $this->env('DB_PERSISTENT'))), ['false', '0', 'no', 'off'], true);
        if (!$persistent || $driver !== 'mysql') {
            $this->add('database', 'Connections', 'OK', $persistent ? "persistent connections are for MySQL and PostgreSQL" : 'DB_PERSISTENT=false: one connection per request');
            return;
        }
        $max = (int) $pdo->query('SELECT @@max_connections')->fetchColumn();
        $set = trim((string) $this->env('PHP_PROCESSES'));
        $processes = ctype_digit($set) && (int) $set > 0 ? (int) $set : null;
        $need = $processes !== null ? $processes + 10 : 34;   // the default for an AI app on 4 CPUs is 24 processes
        if ($max > 0 && $max < $need) {
            $this->add('database', 'Connections', 'WARN', "the database allows $max connections; persistent connections keep one per PHP process ("
                . ($processes !== null ? "PHP_PROCESSES=$processes" : 'by default 2 per CPU, 6 for an app that calls AI') . ') plus the command line and the queue',
                'raise max_connections, lower PHP_PROCESSES, or set DB_PERSISTENT=false');
            return;
        }
        $this->add('database', 'Connections', 'OK', "persistent, one per PHP process (the database allows $max)");
    }

    private function openai()
    {
        $key = $this->env('OPEN_AI_KEY', false);
        if (trim($key) === '') { $this->add('openai', 'OpenAI', 'SKIP', 'OPEN_AI_KEY is not set'); return; }
        $keyOk = $this->secret('openai', 'OPEN_AI_KEY', $key);
        $base = rtrim($this->env('OPENAI_API_BASE') ?: 'https://api.openai.com/v1', '/');
        $r = $this->http("$base/models", ['Authorization: Bearer ' . $key]);
        if (!$this->reachable('openai', 'OpenAI', $r)) return;
        if ($r['status'] === 401) {
            $this->add('openai', 'OpenAI', 'FAIL', 'the API key was rejected (401)' . ($keyOk? '' : ': see the key format warning above'),
                'create a key on https://platform.openai.com/api-keys and paste it as OPEN_AI_KEY=sk-proj-... without spaces');
            return;
        }
        if ($r['status'] !== 200 || !isset($r['json']['data'])) {
            $this->add('openai', 'OpenAI', 'FAIL', 'GET /models answered ' . $r['status'] . ': ' . $this->apiError($r), 'check the key permissions (Models: Read) on https://platform.openai.com/api-keys');
            return;
        }
        $models = array_column($r['json']['data'], 'id');
        $this->add('openai', 'OpenAI', 'OK', 'key accepted, ' . count($models) . ' models available. Billing and credits cannot be checked read-only',
            'a 429 "insufficient_quota" on the first request means no credits: https://platform.openai.com/settings/organization/billing');
        $chat = array_values(array_filter($models, function ($m) { return preg_match('/^(gpt-|o\d|chatgpt)/', $m) && !preg_match('/image|audio|realtime|transcribe|tts|embedding|search/', $m); }));
        $image = array_values(array_filter($models, function ($m) { return preg_match('/image|dall-e/', $m); }));
        $this->models('openai', 'OPEN_AI_MODEL', defined('OPENAI_DEFAULT_MODEL')? OPENAI_DEFAULT_MODEL : ($this->env('OPEN_AI_MODEL') ?: 'gpt-6-luna'), $models, $chat,
            'the project of this key does not allow it (Project settings > Limits > Model usage) or it was retired');
        $this->models('openai', 'OPEN_AI_IMAGE_MODEL', defined('OPENAI_DEFAULT_IMAGE_MODEL')? OPENAI_DEFAULT_IMAGE_MODEL : ($this->env('OPEN_AI_IMAGE_MODEL') ?: 'gpt-image-2'), $models, $image,
            'the project of this key does not allow it, or the organization is not verified for image models');
    }

    private function groq()
    {
        // AGENT_* settings apply to Groq when it is the Agent provider (AGENT_PROVIDER empty or groq)
        $agent = in_array(strtolower($this->env('AGENT_PROVIDER')), ['', 'groq'], true);
        $keyName = 'GROQ_API_KEY';
        $key = $this->env('GROQ_API_KEY', false);
        if (trim($key) === '' && $agent && $this->env('AGENT_API_KEY') !== '') { $keyName = 'AGENT_API_KEY'; $key = $this->env('AGENT_API_KEY', false); }
        if (trim($key) === '') { $this->add('groq', 'Groq', 'SKIP', 'GROQ_API_KEY is not set'); return; }
        $this->secret('groq', $keyName, $key);
        $base = rtrim(($agent? $this->env('AGENT_API_BASE') : '') ?: $this->env('GROQ_API_BASE') ?: 'https://api.groq.com/openai/v1', '/');
        $r = $this->http("$base/models", ['Authorization: Bearer ' . trim($key)]);
        if (!$this->reachable('groq', 'Groq', $r)) return;
        if ($r['status'] === 401) {
            $this->add('groq', 'Groq', 'FAIL', 'the API key was rejected (401)', "create a key on https://console.groq.com/keys and paste it as $keyName=gsk_... without spaces");
            return;
        }
        if ($r['status'] !== 200 || !isset($r['json']['data'])) {
            $this->add('groq', 'Groq', 'FAIL', 'GET /models answered ' . $r['status'] . ': ' . $this->apiError($r), 'check https://console.groq.com and GROQ_API_BASE');
            return;
        }
        $models = array_column(array_filter($r['json']['data'], function ($m) { return $m['active'] ?? true; }), 'id');
        $this->add('groq', 'Groq', 'OK', 'key accepted, ' . count($models) . ' models available');
        $chat = array_values(array_filter($models, function ($m) { return !preg_match('/whisper|guard|tts|orpheus|playai|distil/', $m); }));
        $retired = 'Groq retires models regularly (its Llama chat models are gone since August 2026): pick a current one on https://console.groq.com/docs/models';
        foreach (['AGENT_MODEL' => ['GROQ_MODEL', 'GROQ_DEFAULT_MODEL', 'openai/gpt-oss-120b'], 'AGENT_VISION_MODEL' => ['GROQ_VISION_MODEL', 'GROQ_DEFAULT_VISION_MODEL', 'qwen/qwen3.8-27b']] as $agentSetting => [$setting, $constant, $default]) {
            if ($agent && $this->env($agentSetting) !== '') { $this->models('groq', $agentSetting, $this->env($agentSetting), $models, $chat, $retired); continue; }
            $this->models('groq', $setting, defined($constant)? constant($constant) : ($this->env($setting) ?: $default), $models, $chat, $retired);
        }
    }

    /**
     * Provider of Caligrafy\Agent (AGENT_PROVIDER): Groq is checked by groq(), the others here (key, models, default models;
     * Ollama: server reachable and models pulled)
     */
    private function agent()
    {
        try {
            $s = Agent::settings(function ($name) { return $this->env($name); });
        } catch (\Exception $e) {
            $this->add('agent', 'AGENT_PROVIDER', 'FAIL', $e->getMessage(), 'fix AGENT_PROVIDER in .env (empty means groq)');
            return;
        }
        $provider = $s['provider'];
        $p = Agent::PROVIDERS[$provider];
        if ($provider === 'groq') {
            $this->add('agent', 'AGENT_PROVIDER', 'OK', ($this->env('AGENT_PROVIDER') === ''? 'not set: groq (default)' : 'groq') . ', see the Groq check');
            if (!in_array('groq', $this->only, true)) $this->groq();
            return;
        }
        if ($s['base'] === '') {
            $this->add('agent', 'AGENT_API_BASE', 'FAIL', 'AGENT_PROVIDER=custom needs AGENT_API_BASE', 'set AGENT_API_BASE=https://<your endpoint>/v1 (an OpenAI-compatible API)');
            return;
        }
        $this->add('agent', 'AGENT_PROVIDER', 'OK', "$provider ({$s['label']}), " . $s['base']);
        $label = $s['label'];
        $headers = ['Accept: application/json'];
        if ($provider !== 'ollama' && !($provider === 'custom' && $s['key'] === '')) { // custom endpoints may need no key
            $keyName = $this->env($s['keyName']) !== ''? $s['keyName'] : 'AGENT_API_KEY';
            if ($s['key'] === '') {
                $this->add('agent', $label, 'FAIL', "{$s['keyName']} is not set", "add {$s['keyName']}=<your key> (or AGENT_API_KEY) to .env" . ($p['keys']? ': create one on ' . $p['keys'] : ''));
                return;
            }
            $this->secret('agent', $keyName, $this->env($keyName, false));
            $headers[] = 'Authorization: Bearer ' . $s['key'];
        }
        $local = preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])[:/]#i', $s['base'] . '/');
        $r = $this->http($s['base'] . '/models', $headers);
        if ($provider === 'ollama' && ($r['error'] !== null || $r['status'] === 0)) {
            $docker = is_file('/.dockerenv');
            $this->add('agent', $label, 'FAIL', 'the Ollama server does not answer on ' . $s['base'] . ': ' . $this->scrub($r['error'] ?: 'no answer'),
                ($docker && $local? 'inside Docker localhost is the container itself: set AGENT_API_BASE=http://host.docker.internal:11434/v1 (Linux: add extra_hosts "host.docker.internal:host-gateway" and start Ollama with OLLAMA_HOST=0.0.0.0)'
                    : 'start Ollama (ollama serve, or open the Ollama app) and check the port' . ($local? '' : '; from Docker use http://host.docker.internal:11434/v1')));
            return;
        }
        if (!$this->reachable('agent', $label, $r)) return;
        $fixKey = "create a key on {$p['keys']} and paste it as " . ($keyName ?? '') . '=<key> without spaces';
        if (in_array($r['status'], [401, 403], true)) {
            $this->add('agent', $label, 'FAIL', 'the API key was rejected (' . $r['status'] . ')', $provider === 'custom'? 'check AGENT_API_KEY' : $fixKey);
            return;
        }
        $models = $r['status'] === 200? Agent::modelIds($r['json']) : null;
        if ($models === null) {
            $this->add('agent', $label, 'FAIL', 'GET /models answered ' . $r['status'] . ': ' . $this->apiError($r), 'check AGENT_API_BASE' . ($p['docs']? ' and ' . $p['docs'] : ''));
            return;
        }
        if ($provider === 'openrouter') {
            // OpenRouter lists its models without a key: GET /key checks it (and shows the remaining credit)
            $k = $this->http($s['base'] . '/key', $headers);
            if (!$this->reachable('agent', $label, $k)) return;
            if ($k['status'] !== 200) {
                $this->add('agent', $label, 'FAIL', 'the API key was rejected (' . $k['status'] . '): ' . $this->apiError($k), $fixKey);
                return;
            }
            $d = $k['json']['data'] ?? [];
            $credit = !empty($d['is_free_tier'])? ', free tier (":free" models only, daily request limit)'
                : (isset($d['limit_remaining'])? ', ' . $d['limit_remaining'] . ' USD left on the key limit' : '');
            $this->add('agent', $label, 'OK', 'key accepted, ' . count($models) . ' models available' . $credit);
        } elseif ($provider === 'ollama') {
            if (!$models) {
                $this->add('agent', $label, 'WARN', 'the server answers but no model is pulled', 'ollama pull ' . ($s['model'] ?: 'llama3.2'));
                return;
            }
            $this->add('agent', $label, 'OK', 'server answers, ' . count($models) . ' model(s) pulled');
        } else {
            $this->add('agent', $label, 'OK', 'key accepted, ' . count($models) . ' models available');
        }
        foreach (['AGENT_MODEL' => $s['model'], 'AGENT_VISION_MODEL' => $s['vision']] as $setting => $model) {
            if ($model === '') {
                if ($setting === 'AGENT_MODEL') $this->add('agent', $setting, 'WARN', 'not set and ' . $label . ' has no default', 'set AGENT_MODEL=<a model of the list> in .env');
                continue;
            }
            if ($provider === 'ollama') {
                $tagged = strpos($model, ':') === false? "$model:latest" : $model;
                $model = in_array($tagged, $models, true)? $tagged : $model;
                $this->models('agent', $setting, $model, $models, $models, "pull it where Ollama runs: ollama pull " . preg_replace('/:latest$/', '', $model), 'on this Ollama server');
            } else {
                $this->models('agent', $setting, $model, $models, $models, 'pick a current model' . ($p['docs']? ' on ' . $p['docs'] : ''));
            }
        }
    }

    private function stripe()
    {
        $live = strtolower($this->env('APP_ENV')) === 'production';
        $suffix = $live? 'PRODUCTION' : 'TEST';
        $secret = $this->env("PAY_PRIVATE_KEY_$suffix", false);
        $public = $this->env("PAY_PUBLIC_KEY_$suffix", false);
        if (trim($secret) === '' || in_array(trim($secret), self::PLACEHOLDERS)) {
            $this->add('stripe', 'Stripe', 'SKIP', "PAY_PRIVATE_KEY_$suffix is not set (APP_ENV=" . ($this->env('APP_ENV') ?: 'local') . ')');
            return;
        }
        $this->secret('stripe', "PAY_PRIVATE_KEY_$suffix", $secret);
        if (trim($public) !== '' && !in_array(trim($public), self::PLACEHOLDERS)) $this->secret('stripe', "PAY_PUBLIC_KEY_$suffix", $public);
        $mode = preg_match('/^(sk|rk)_live_/', trim($secret))? 'live' : (preg_match('/^(sk|rk)_test_/', trim($secret))? 'test' : 'unknown');
        if ($live && $mode === 'test') $this->add('stripe', 'Mode', 'WARN', 'APP_ENV=production uses a test key: no real payment will be collected', 'put the sk_live_ key in PAY_PRIVATE_KEY_PRODUCTION');
        if (!$live && $mode === 'live') $this->add('stripe', 'Mode', 'WARN', 'a live key is used outside production: payments will be real', 'use a sk_test_ key in PAY_PRIVATE_KEY_TEST');
        if (trim($public) !== '' && !in_array(trim($public), self::PLACEHOLDERS) && strpos(trim($public), 'pk_' . $mode . '_') !== 0) {
            $this->add('stripe', 'Mode', 'WARN', "PAY_PUBLIC_KEY_$suffix is not a pk_{$mode}_ key: public and secret keys come from different modes", 'copy both keys from the same mode in the Stripe dashboard');
        }
        if (!class_exists('\Stripe\StripeClient')) { $this->add('stripe', 'Stripe', 'FAIL', 'stripe/stripe-php is not installed (optional since 2.26.0)', 'php caligrafer.php add payments'); return; }
        $options = ['api_key' => trim($secret)];
        if ($this->env('STRIPE_API_BASE')) $options['api_base'] = rtrim($this->env('STRIPE_API_BASE'), '/');
        $client = new \Stripe\HttpClient\CurlClient();
        $client->setTimeout(self::TIMEOUT);
        $client->setConnectTimeout(5);
        \Stripe\ApiRequestor::setHttpClient($client);
        try {
            $balance = (new \Stripe\StripeClient($options))->balance->retrieve();
            $available = array_map(function ($b) { return number_format($b->amount / 100, 2) . ' ' . strtoupper($b->currency); }, $balance->available ?? []);
            $this->add('stripe', 'Stripe', 'OK', "key accepted ($mode mode" . ($balance->livemode? ', livemode' : '') . ')' . ($available? ', available balance ' . implode(', ', array_slice($available, 0, 3)) : ''));
        } catch (\Stripe\Exception\AuthenticationException $e) {
            $this->add('stripe', 'Stripe', 'FAIL', 'the secret key was rejected', 'copy the secret key from https://dashboard.stripe.com/apikeys into PAY_PRIVATE_KEY_' . $suffix);
        } catch (\Stripe\Exception\PermissionException $e) {
            $this->add('stripe', 'Stripe', 'WARN', 'the key is valid but cannot read the balance (restricted key)', 'give the restricted key Balance: Read, or ignore if Checkout works');
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            $this->network('stripe', 'Stripe', $e->getMessage());
        } catch (\Stripe\Exception\ApiErrorException $e) {
            $this->add('stripe', 'Stripe', 'FAIL', $this->scrub($e->getMessage()), 'check the Stripe dashboard');
        }
    }

    private function coinbase()
    {
        $name = $this->env('COINBASE_API_KEY_NAME', false);
        $secret = $this->env('COINBASE_API_KEY_SECRET', false);
        if (trim((string) $this->env('CRYPTO_PAY_KEY', false)) !== '') {
            $this->add('coinbase', 'CRYPTO_PAY_KEY', 'WARN', 'Coinbase Commerce closed on March 31, 2026: this key no longer works',
                'create a Coinbase Business key (COINBASE_API_KEY_NAME and COINBASE_API_KEY_SECRET) on https://portal.cdp.coinbase.com, then remove CRYPTO_PAY_KEY');
        }
        if (trim($name) === '' && trim($secret) === '') { $this->add('coinbase', 'Coinbase', 'SKIP', 'COINBASE_API_KEY_NAME is not set'); return; }
        if (trim($name) === '' || trim($secret) === '') {
            $this->add('coinbase', 'Coinbase', 'FAIL', 'set both COINBASE_API_KEY_NAME and COINBASE_API_KEY_SECRET', 'create a Secret API key on https://portal.cdp.coinbase.com');
            return;
        }
        if (!preg_match('#^organizations/[^/]+/apiKeys/[^/]+$#', trim($name)) && !preg_match('/^[0-9a-f-]{36}$/i', trim($name))) {
            $this->add('coinbase', 'COINBASE_API_KEY_NAME', 'WARN', 'not in the organizations/<org_id>/apiKeys/<key_id> (or key id) form', 'copy the key name from the CDP portal');
        }
        if ($name !== trim($name) || $secret !== trim($secret)) {
            $this->add('coinbase', 'Key format', 'WARN', 'the key name or secret has leading/trailing spaces', 'remove the spaces in .env');
        }
        try {
            $jwt = (new CryptoPayment(trim($name), str_replace('\n', "\n", trim($secret))))->jwt('GET', '/api/v1/checkouts');
        } catch (\Throwable $e) {
            $this->add('coinbase', 'Coinbase', 'FAIL', 'the secret cannot sign a request: ' . $this->scrub($e->getMessage()), 'paste the whole secret (Ed25519 base64, or the EC PEM with \n) as COINBASE_API_KEY_SECRET');
            return;
        }
        $base = rtrim($this->env('COINBASE_API_BASE') ?: 'https://business.coinbase.com', '/');
        $r = $this->http("$base/api/v1/checkouts?pageSize=1", ['Authorization: Bearer ' . $jwt, 'Accept: application/json']);
        if (!$this->reachable('coinbase', 'Coinbase', $r)) return;
        if ($r['status'] === 401) {
            $this->add('coinbase', 'Coinbase', 'FAIL', 'the key was rejected (401)', 'use a CDP Secret API key of the organization that has Coinbase Business');
        } elseif ($r['status'] === 403) {
            $this->add('coinbase', 'Coinbase', 'FAIL', 'the key is not allowed to read checkouts (403)', 'Coinbase Business must be enabled for this organization (supported countries only)');
        } elseif ($r['status'] !== 200) {
            $this->add('coinbase', 'Coinbase', 'FAIL', 'GET /api/v1/checkouts answered ' . $r['status'] . ': ' . $this->apiError($r), 'check the key in the CDP portal');
        } else {
            $this->add('coinbase', 'Coinbase', 'OK', 'key accepted (checkouts list readable)');
        }
    }

    private function watson()
    {
        $key = $this->env('WATSON_API_KEY', false);
        if (trim($key) === '') { $this->add('watson', 'Watson', 'SKIP', 'WATSON_API_KEY is not set'); return; }
        $this->secret('watson', 'WATSON_API_KEY', $key);
        $url = rtrim($this->env('WATSON_URL'), '/');
        $local = preg_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?/#', $url . '/');
        if (!preg_match('#^https://api\.[a-z0-9-]+\.assistant\.watson\.cloud\.ibm\.com/instances/[A-Za-z0-9-]+$#', $url) && !$local) {
            $this->add('watson', 'WATSON_URL', 'FAIL', $url === ''? 'not set' : "'$url' is not an instance URL",
                'copy the URL from IBM Cloud > your watsonx Assistant > Manage: https://api.<region>.assistant.watson.cloud.ibm.com/instances/<instance_id> (without /v2)');
            return;
        }
        $this->add('watson', 'WATSON_URL', 'OK', $url);
        $version = '?version=' . ($this->env('WATSON_API_VERSION') ?: '2024-08-25');
        $assistant = $this->env('WATSON_ASSISTANT_ID');
        $r = $this->http("$url/v2/assistants$version", [], 'GET', null, 'apikey:' . trim($key));
        if (!$this->reachable('watson', 'Watson', $r)) return;
        if ($r['status'] === 401) {
            $this->add('watson', 'Watson', 'FAIL', 'the API key was rejected (401)', 'copy the API key of this instance (IBM Cloud > Manage > Credentials) into WATSON_API_KEY');
            return;
        }
        if ($r['status'] === 200 && isset($r['json']['assistants'])) {
            $ids = array_column($r['json']['assistants'], 'assistant_id');
            if ($assistant !== '' && !in_array($assistant, $ids)) {
                $this->add('watson', 'Watson', 'WARN', "key accepted but WATSON_ASSISTANT_ID is not one of the " . count($ids) . " assistants of this instance", 'copy the id from Assistant settings > API details');
            } else {
                $this->add('watson', 'Watson', 'OK', 'key accepted, ' . count($ids) . ' assistant(s) on this instance');
            }
            return;
        }
        // listing assistants is not allowed on every plan: prove the credentials with a session that is closed right away
        if ($assistant === '') {
            $this->add('watson', 'Watson', 'WARN', 'the assistants cannot be listed with this plan (' . $r['status'] . ')', 'set WATSON_ASSISTANT_ID so that doctor can verify the key with a session');
            return;
        }
        $env = $this->env('WATSON_ENVIRONMENT_ID');
        $sessions = "$url/v2/assistants/" . rawurlencode($assistant) . ($env? '/environments/' . rawurlencode($env) : '') . '/sessions';
        $s = $this->http($sessions . $version, ['Content-Type: application/json'], 'POST', '{}', 'apikey:' . trim($key));
        if (isset($s['json']['session_id'])) {
            $this->http("$sessions/" . rawurlencode($s['json']['session_id']) . $version, [], 'DELETE', null, 'apikey:' . trim($key));
            $this->add('watson', 'Watson', 'OK', 'key and assistant accepted (a test session was opened and closed: assistants cannot be listed with this plan)');
        } else {
            $this->add('watson', 'Watson', 'FAIL', 'the session could not be opened (' . $s['status'] . '): ' . $this->apiError($s), 'check WATSON_ASSISTANT_ID and WATSON_ENVIRONMENT_ID (Environment settings > API details)');
        }
    }

    /**
     * The libraries of composer.lock against the security advisories Packagist knows (composer audit, 2.35.0): a WARN
     * names each package that has one, with the command that updates it. caligrafer update only updates the packages
     * a release changes, so a package the project added (web push, payments, AI SDKs) is kept current here.
     */
    private function packages()
    {
        if (!is_file($this->root . '/composer.lock')) { $this->add('packages', 'Security advisories', 'SKIP', 'no composer.lock'); return; }
        $composer = $this->which('composer');
        if ($composer === null) { $this->add('packages', 'Security advisories', 'SKIP', 'composer is not installed here', 'run php caligrafer.php doctor where composer is, or composer audit'); return; }
        $process = @proc_open([$composer, 'audit', '--locked', '--format=json', '--no-interaction', '--abandoned=ignore', '--working-dir=' . $this->root],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) { $this->add('packages', 'Security advisories', 'SKIP', 'composer audit could not start'); return; }
        stream_set_blocking($pipes[1], false);
        $out = '';
        $until = microtime(true) + self::AUDIT_TIMEOUT;
        while (microtime(true) < $until) {
            $out .= (string) stream_get_contents($pipes[1]);
            if (!proc_get_status($process)['running']) { $out .= (string) stream_get_contents($pipes[1]); break; }
            usleep(100000);
        }
        $running = proc_get_status($process)['running'];
        if ($running) proc_terminate($process);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
        $report = json_decode(trim($out), true);
        if ($running || !is_array($report)) {
            $this->add('packages', 'Security advisories', 'SKIP', $running ? 'composer audit took longer than ' . self::AUDIT_TIMEOUT . ' s' : 'composer audit gave no answer (offline?)', 'composer audit');
            return;
        }
        $found = array();
        foreach ((array) ($report['advisories'] ?? array()) as $package => $list) {
            if (count((array) $list)) $found[$package] = count((array) $list);
        }
        if (!$found) {
            $this->add('packages', 'Security advisories', 'OK', 'none in composer.lock');
            return;
        }
        ksort($found);
        $this->add('packages', 'Security advisories', 'WARN', array_sum($found) . ' in ' . implode(', ', array_map(function ($p) use ($found) { return "$p ({$found[$p]})"; }, array_keys($found))),
            'composer update ' . implode(' ', array_keys($found)) . ' --with-dependencies, then commit composer.lock and deploy (composer audit lists each advisory)');
    }

    /** The path of a command on the PATH, or null */
    private function which($command)
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
            foreach (PHP_OS_FAMILY === 'Windows' ? array("$dir/$command.bat", "$dir/$command.exe", "$dir/$command") : array("$dir/$command") as $file) {
                if ($dir !== '' && is_file($file) && is_executable($file)) return $file;
            }
        }
        return null;
    }

    private function mail()
    {
        $host = trim($this->env('MAIL_HOST'));
        if ($host === '' || in_array($host, self::PLACEHOLDERS)) { $this->add('mail', 'Mail', 'SKIP', 'MAIL_HOST is not set'); return; }
        $port = (int)($this->env('MAIL_PORT') ?: 587);
        $context = stream_context_create(['ssl' => ['peer_name' => $host]]);
        $errno = 0; $error = '';
        $socket = @stream_socket_client(($port === 465? 'ssl' : 'tcp') . "://$host:$port", $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            $this->network('mail', 'Mail', $error ?: (error_get_last()['message'] ?? 'connection failed'), "$host:$port");
            return;
        }
        stream_set_timeout($socket, 5);
        $banner = $this->smtp($socket);
        if (substr($banner, 0, 3) !== '220') {
            fclose($socket);
            $this->add('mail', 'Mail', 'FAIL', "$host:$port is not an SMTP server (" . trim(strtok($banner, "\n")) . ')', 'check MAIL_HOST and MAIL_PORT (587 STARTTLS or 465 SSL)');
            return;
        }
        $ehlo = $this->smtp($socket, 'EHLO caligrafy-doctor');
        $tls = $port === 465? 'SSL' : 'no TLS';
        if ($port !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
            $this->smtp($socket, 'STARTTLS');
            set_error_handler(function ($n, $m) use (&$error) { $error = $m; return true; });
            $ok = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            restore_error_handler();
            if (!$ok) {
                fclose($socket);
                $this->network('mail', 'Mail', $error ?: 'TLS handshake failed', "$host:$port");
                return;
            }
            $tls = 'STARTTLS';
            $ehlo = $this->smtp($socket, 'EHLO caligrafy-doctor');
        }
        $this->smtp($socket, 'QUIT');
        fclose($socket);
        $auth = preg_match('/AUTH[ =]([^\r\n]+)/i', $ehlo, $m)? 'AUTH ' . trim($m[1]) : 'no AUTH advertised';
        $this->add('mail', 'Mail', 'OK', "$host:$port answers EHLO ($tls, $auth). No mail sent: credentials are only checked when sending");
    }

    // --- helpers ----------------------------------------------------------------------------------

    // Snap card views (2.25.0): each names the page it was made from and that page's fingerprint; a page that changed
    // since makes it stale
    private function cardViews()
    {
        $views = $this->root . '/application/views/';
        $files = glob($views . 'snap/*.pug') ?: [];
        if (!$files) return;
        $stale = [];
        foreach ($files as $file) {
            $line = (string)strtok((string)file_get_contents($file), "\n");
            if (!preg_match('#from\s+([\w./-]+?)(?:\.pug)?\s+([0-9a-f]{8})\b#', $line, $m)) continue;
            $page = $views . $m[1] . '.pug';
            if (!is_file($page) || substr(sha1_file($page), 0, 8) !== $m[2]) $stale[] = basename($file, '.pug');
        }
        $stale
            ? $this->add('project', 'Snap card views', 'WARN', count($stale) . ' of ' . count($files) . ' made from a page that changed since: ' . implode(', ', $stale), 'write them again (/caligrafy-quill:assistant), php caligrafer.php snap views')
            : $this->add('project', 'Snap card views', 'OK', count($files) . ' in application/views/snap, each up to date with its page');
    }

    // write capabilities of the application declared without a scope (2.26.0): a token needs the scope named after each
    // (or *); the framework's own (notify_*, snap_*) serve signed-in pages, which need no scope
    private function tokenScopes()
    {
        if (!class_exists(Capabilities::class) || !is_dir($this->root . '/application/services')) return;
        $framework = dirname(__DIR__) . DIRECTORY_SEPARATOR;
        $unscoped = [];
        try {
            foreach (Capabilities::unscopedWrites() as $name => $scope) {
                $file = (string)(new \ReflectionClass(Capabilities::get($name)['class']))->getFileName();
                if (strpos($file, $framework) !== 0) $unscoped[] = "$name (scope $scope)";
            }
        } catch (\Throwable $e) {
            return;   // a capability that does not load: php caligrafer.php capabilities says why
        }
        if (!$unscoped) {
            $this->add('project', 'Token scopes', 'OK', 'every write capability declares its scope');
        } elseif (in_array(strtolower($this->env('TOKEN_DEFAULT_SCOPES')), ['false', '0', 'off', 'no'], true)) {
            $this->add('project', 'Token scopes', 'WARN', 'TOKEN_DEFAULT_SCOPES=false (deprecated): any token may call ' . count($unscoped) . ' write capability(ies) declared without a scope: ' . implode(', ', $unscoped),
                "declare scope: '<resource>:write' on each (or give the tokens the scopes shown), then remove TOKEN_DEFAULT_SCOPES from .env");
        } else {
            $this->add('project', 'Token scopes', 'WARN', count($unscoped) . ' write capability(ies) declared without a scope: a token now needs the scope named after each, or *: ' . implode(', ', $unscoped),
                "declare scope: '<resource>:write' on each, or give the tokens that call them these scopes (php caligrafer.php token create <name> --scopes <scopes>); signed-in pages and the CLI are not affected");
        }
    }

    // the optional features (2.26.0): configured in .env or used in application/ while their SDK is not installed, and
    // FaceDetect apps without the face-api models
    private function optionalFeatures()
    {
        if (!class_exists('Caligrafy\\Features')) require_once __DIR__ . '/Features.php';
        foreach (Features::used($this->root, function ($name) { return $this->env($name); }) as $feature => $reasons) {
            $missing = Features::missing($feature);
            if (!$missing) continue;
            $this->add('project', 'Optional SDK', $feature === 'snap' ? 'WARN' : 'FAIL', Features::FEATURES[$feature]['title'] . ': ' . implode(', ', array_keys($missing))
                . ' not installed (' . implode('; ', array_slice($reasons, 0, 2)) . ')' . ($feature === 'snap' ? ': the assistant answers from the cards\' names' : ''),
                'php caligrafer.php add ' . $feature);
        }
        $apps = array_filter(glob($this->root . '/public/*/{index.php,index.html,scripts/main.js}', GLOB_BRACE) ?: [], function ($file) {
            $source = (string) @file_get_contents($file);
            return strpos($source, 'new FaceDetector') !== false || strpos($source, 'face-api.min.js') !== false;
        });
        if ($apps && !Features::facedetectReady($this->root)) {
            $names = array_unique(array_map(function ($file) { return preg_replace('#^.*/public/([^/]+)/.*$#', '$1', $file); }, $apps));
            $this->add('project', 'FaceDetect models', 'FAIL', 'public/' . implode(', public/', $names) . ' use face-api, but ' . Features::MODELS_DIR . ' lacks its models (not in the release since 2.26.0)',
                'php caligrafer.php add facedetect');
        }
    }

    private function add($check, $name, $status, $message, $fix = '')
    {
        $this->results[] = ['check' => $check, 'name' => $name, 'status' => $status, 'message' => $message, 'fix' => $fix];
    }

    /**
     * Value of a setting as loaded from .env (constants first, as the framework reads them)
     */
    private function env($name, $trim = true)
    {
        $value = defined($name)? constant($name) : ($_ENV[$name] ?? getenv($name));
        $value = is_bool($value)? ($value? 'true' : '') : (string)$value;
        return $trim? trim($value) : $value;
    }

    /**
     * Masks a secret: known prefix + last 4 characters, never more than a quarter of the value
     */
    /**
     * The forms of application/views (Pug) with an email or a password field and no method: "file:line" each
     */
    public static function formsWithoutMethod($root)
    {
        $found = array();
        $views = $root . '/application/views';
        if (!is_dir($views)) return $found;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (substr($file->getFilename(), -4) !== '.pug') continue;
            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: array();
            foreach ($lines as $i => $line) {
                if (!preg_match('/^(\s*)form(?=[#.(\s]|$)/', $line, $m) || preg_match('/\bmethod\s*=/i', $line)) continue;
                $indent = strlen($m[1]);
                // the form's own lines: those indented under it
                for ($j = $i + 1; $j < count($lines); $j++) {
                    if (trim($lines[$j]) === '') continue;
                    if (strlen($lines[$j]) - strlen(ltrim($lines[$j])) <= $indent) break;
                    if (preg_match('/type\s*=\s*[\'"](password|email)[\'"]|name\s*=\s*[\'"](password|passcode|email)[\'"]/i', $lines[$j])) {
                        $found[] = substr($file->getPathname(), strlen($root) + 1) . ':' . ($i + 1);
                        break;
                    }
                }
            }
        }
        sort($found);
        return $found;
    }

    /**
     * Pug mistakes of application/views that only show when the page renders: "file:line $digits" for a dollar sign
     * before digits (outside comments), "file:line - if" for code on the same line as a one-line - if / - foreach
     */
    public static function pugPitfalls($root)
    {
        $found = array();
        $views = $root . '/application/views';
        if (!is_dir($views)) return $found;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (substr($file->getFilename(), -4) !== '.pug') continue;
            $where = substr($file->getPathname(), strlen($root) + 1);
            foreach (file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: array() as $i => $line) {
                if (preg_match('#^\s*//#', $line)) continue;
                if (preg_match('/(?<![\\\w])\$\d/', $line)) $found[] = "$where:" . ($i + 1) . ' $digits';
                if (preg_match('/^\s*-\s*(if|elseif|foreach|for|while)\s*\(/', $line, $m)) {
                    // what follows the condition's closing parenthesis: nothing, { or : is fine
                    $depth = 0;
                    for ($k = strlen($m[0]) - 1; $k < strlen($line); $k++) {
                        if ($line[$k] === '(') $depth++;
                        if ($line[$k] === ')' && --$depth === 0) break;
                    }
                    if (!in_array(trim(substr($line, $k + 1)), array('', '{', ':'), true)) $found[] = "$where:" . ($i + 1) . ' one-line - ' . $m[1];
                }
            }
        }
        sort($found);
        return $found;
    }

    public static function mask($value)
    {
        $value = trim((string)$value);
        $length = strlen($value);
        if ($length < 16) return "($length chars)";
        $prefix = '';
        foreach (self::PREFIXES as $p) if (strpos($value, $p) === 0) { $prefix = $p; break; }
        return $prefix . '…' . substr($value, -4) . " ($length chars)";
    }

    /**
     * Reports a key as OK (masked) or WARN when it has spaces or a known prefix without its separator
     * @return bool true when the format looks right
     */
    private function secret($check, $name, $value)
    {
        $problems = [];
        if ($value !== trim($value)) $problems[] = 'it has leading or trailing spaces';
        $clean = trim($value);
        foreach (self::PREFIXES as $p) {
            $bare = substr($p, 0, -1);
            if (strpos($clean, $bare) === 0 && strpos($clean, $p) !== 0 && !$this->startsWithAny($clean)) {
                $problems[] = "it starts with '$bare' but not '$p' (missing '" . substr($p, -1) . "')";
                break;
            }
        }
        if (preg_match('/^(["\']).*\1$/', $clean)) $problems[] = 'it is wrapped in quotes twice';
        if ($problems) {
            $this->add($check, $name, 'WARN', self::mask($value) . ': ' . implode('; ', $problems), "fix the value in .env: $name=<the key exactly as copied, no spaces>");
            return false;
        }
        $this->add($check, $name, 'OK', 'set ' . self::mask($value));
        return true;
    }

    private function startsWithAny($value)
    {
        foreach (self::PREFIXES as $p) if (strpos($value, $p) === 0) return true;
        return false;
    }

    /**
     * Configured model present in the list of the key, otherwise WARN with a few alternatives
     */
    private function models($check, $setting, $model, $available, $suggestions, $reason, $where = 'for this key')
    {
        if (in_array($model, $available, true)) {
            $this->add($check, $setting, 'OK', "$model is available");
            return;
        }
        $some = array_slice($suggestions, 0, 6);
        $this->add($check, $setting, 'WARN', "$model is not available $where" . ($some? ' (available: ' . implode(', ', $some) . ')' : ''),
            "$reason; or set $setting=<an available model> in .env");
    }

    /**
     * GET (or other method) with short timeouts; returns status, decoded JSON and the cURL error if any
     */
    private function http($url, $headers = [], $method = 'GET', $body = null, $userpwd = null)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => self::TIMEOUT,
        ]);
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        if ($userpwd) curl_setopt($curl, CURLOPT_USERPWD, $userpwd);
        $response = curl_exec($curl);
        $result = ['status' => (int)curl_getinfo($curl, CURLINFO_HTTP_CODE), 'error' => curl_errno($curl)? curl_error($curl) : null,
                   'json' => is_string($response)? json_decode($response, true) : null, 'body' => is_string($response)? substr($response, 0, 300) : ''];
        return $result;
    }

    /**
     * false (and a FAIL with a network hint) when the request did not get an HTTP answer
     */
    private function reachable($check, $name, $r)
    {
        if ($r['error'] === null && $r['status'] > 0) return true;
        $this->network($check, $name, $r['error'] ?: 'no answer');
        return false;
    }

    private function network($check, $name, $error, $where = '')
    {
        $error = $this->scrub($error);
        $message = ($where? "$where: " : '') . $error;
        if (preg_match('/self[- ]signed certificate|unable to get local issuer|certificate verify failed|SSL certificate problem/i', $error)) {
            $fix = 'a TLS inspection proxy (corporate network: Zscaler, Netskope...) re-signs HTTPS. Give PHP the corporate root CA '
                . '(Claude plugin, server skill: "self-signed certificate in certificate chain" from PHP in Docker) or use another network';
        } elseif (preg_match('/resolve host|getaddrinfo|Name or service not known|nodename nor servname|php_network_getaddresses/i', $error)) {
            $fix = 'DNS: the host cannot be resolved. Check the URL, your network or VPN, and Docker DNS (docker compose exec dev-box getent hosts <host>)';
        } elseif (preg_match('/timed out|timeout/i', $error)) {
            $fix = 'timeout: a firewall or proxy blocks the port, or the service is down. Try curl from the same machine/container';
        } elseif (preg_match('/refused/i', $error)) {
            $fix = 'connection refused: wrong port or the service is not running';
        } elseif (preg_match('/SSL|TLS/i', $error)) {
            $fix = 'TLS handshake failed: check the port (SMTP: 587 STARTTLS, 465 SSL) or a proxy that intercepts HTTPS';
        } else {
            $fix = 'network error: check the URL and connectivity from where the app runs (inside Docker if you use it)';
        }
        $this->add($check, $name, 'FAIL', $message, $fix);
    }

    private function apiError($r)
    {
        $j = $r['json'];
        $message = is_array($j)? ($j['error']['message'] ?? $j['error'] ?? $j['errorMessage'] ?? $j['message'] ?? null) : null;
        return $this->scrub(is_string($message)? $message : trim(strip_tags($r['body'])));
    }

    /**
     * The migrations of application/migrations (2.18.0): pending ones, and ones edited after they ran (read-only)
     */
    private function migrations(\PDO $pdo)
    {
        try {
            $files = (new Migrations($this->root))->files();
        } catch (\InvalidArgumentException $e) {
            $this->add('database', 'Migrations', 'FAIL', $e->getMessage(), 'rename the file: <number>_<name>.sql');
            return;
        }
        if (!$files) {
            return;
        }
        $ran = array();
        try {
            foreach ($pdo->query('SELECT `name`, `sha256` FROM `' . Migrations::TABLE . '`')->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $ran[$row['name']] = $row['sha256'];
            }
        } catch (\PDOException $e) {
            // never migrated: every file is pending
        }
        $pending = $changed = array();
        foreach ($files as $name => $path) {
            if (!isset($ran[$name])) {
                $pending[] = $name;
            } elseif ($ran[$name] !== hash('sha256', (string) file_get_contents($this->root . '/' . $path))) {
                $changed[] = $name;
            }
        }
        if ($changed) {
            $this->add('database', 'Migrations', 'WARN', implode(', ', $changed) . ' changed after it ran: it will not run again', 'put the change in a new migration (php caligrafer.php migrate make <name>) and restore the file');
        }
        $pending ? $this->add('database', 'Migrations', 'WARN', count($pending) . ' pending: ' . implode(', ', $pending), 'php caligrafer.php migrate')
            : (!$changed ? $this->add('database', 'Migrations', 'OK', count($files) . ' ran, none pending') : null);
    }

    /**
     * Removes anything that looks like a key from messages that come back from services
     */
    private function scrub($text)
    {
        $text = (string)$text;
        foreach (['OPEN_AI_KEY', 'GROQ_API_KEY', 'AGENT_API_KEY', 'TOGETHER_API_KEY', 'FIREWORKS_API_KEY', 'OPENROUTER_API_KEY', 'PAY_PRIVATE_KEY_TEST', 'PAY_PRIVATE_KEY_PRODUCTION', 'COINBASE_API_KEY_SECRET', 'WATSON_API_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'APP_KEY', 'API_KEY'] as $name) {
            $value = $this->env($name);
            if (strlen($value) >= 6) $text = str_replace($value, self::mask($value), $text);
        }
        return preg_replace('/\b(sk-[A-Za-z0-9_-]{8,}|gsk_[A-Za-z0-9]{8,}|fw_[A-Za-z0-9]{8,}|[sr]k_(test|live)_[A-Za-z0-9]{8,})/', '[key]', $text);
    }

    private function smtp($socket, $command = null)
    {
        if ($command !== null) fwrite($socket, "$command\r\n");
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $response;
    }
}
