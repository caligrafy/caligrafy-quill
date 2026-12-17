<?php
/**
 * One run of the agent eval: a fresh Caligrafy Quill project, one coding agent given the Bookshelf spec with no human
 * help, then the measures (acceptance tests over HTTP and MCP, php caligrafer.php check, php -l, the agent's own cost,
 * tokens, turns and time). See README.md.
 *
 *   php qa/agent-eval/run.php --cell claude-plugin [--spec library] [--run 1] [--model sonnet] [--budget 5] [--minutes 45] [--keep]
 *   php qa/agent-eval/run.php --cell reference      the hand-written answer (reference/quill), no agent: checks the harness
 *   --spec bookshelf (the default) or library: the spec (spec/<name>.md), its acceptance tests and its reference answer
 *
 * Needs the eval database, a MySQL 8 at 127.0.0.1:3399 with root / eval, for example: docker run -d --name caligrafy-eval-mysql -e MYSQL_ROOT_PASSWORD=eval
 *   -e MYSQL_INITDB_SKIP_TZINFO=1 -p 127.0.0.1:3399:3306 mysql:8.4 --innodb-buffer-pool-size=32M --performance-schema=OFF
 * Results go to qa/agent-eval/results/<stamp>-<cell>-<run>/ (git-ignored). The project the agent wrote stays in the
 * system's temporary folder with --keep, outside every other project so no instructions of another folder reach it.
 */

const CELLS = array(
    // Claude Code with the project's plugin loaded (what /caligrafy-quill:* users get)
    'claude-plugin' => array('agent' => 'claude', 'plugin' => true),
    // Claude Code without the plugin: CLAUDE.md, AGENTS.md and the files they point to
    'claude-noplugin' => array('agent' => 'claude', 'plugin' => false),
    // OpenAI Codex CLI: AGENTS.md and .agents/skills (not run in the pilot: codex is not installed here)
    'codex' => array('agent' => 'codex', 'plugin' => false),
    // Gemini CLI: GEMINI.md, which imports AGENTS.md (not run in the pilot: gemini is not installed here)
    'gemini' => array('agent' => 'gemini', 'plugin' => false),
    // no agent: reference/quill copied in, to prove the harness and the tests
    'reference' => array('agent' => null, 'plugin' => false),
);
const DB = array('host' => '127.0.0.1', 'port' => '3399', 'user' => 'root', 'password' => 'eval');
// what the agent may run without asking (claude): no rm, no mv, nothing outside these programs
const CLAUDE_TOOLS = 'Read Write Edit MultiEdit Glob Grep TodoWrite Skill Bash(php:*) Bash(composer:*) Bash(curl:*) Bash(ls:*) Bash(mkdir:*) '
    . 'Bash(cat:*) Bash(cp:*) Bash(git:*) Bash(sed:*) Bash(grep:*) Bash(find:*) Bash(head:*) Bash(tail:*) Bash(wc:*) Bash(echo:*)';

$here = __DIR__;
$framework = dirname(__DIR__, 2);
$opt = array('cell' => '', 'run' => '1', 'model' => 'sonnet', 'budget' => '5', 'minutes' => '45', 'port' => '', 'spec' => 'bookshelf');
for ($i = 1; $i < count($argv); $i++) {
    $key = substr($argv[$i], 2);
    if (substr($argv[$i], 0, 2) === '--' && array_key_exists($key, $opt) && isset($argv[$i + 1])) $opt[$key] = $argv[++$i];
}
$keep = in_array('--keep', $argv, true);
if (!isset(CELLS[$opt['cell']])) {
    fwrite(STDERR, "Usage: php qa/agent-eval/run.php --cell <" . implode('|', array_keys(CELLS)) . "> [--spec bookshelf|library] [--run N] [--model M] [--budget USD] [--minutes N] [--keep]\n");
    exit(2);
}
$cell = CELLS[$opt['cell']];
// each spec: its text, its acceptance tests and the reference answer the reference cell copies in
const SPECS = array(
    'bookshelf' => array('acceptance' => 'acceptance.php', 'reference' => 'reference/quill'),
    'library' => array('acceptance' => 'acceptance-library.php', 'reference' => 'reference/library-quill'),
);
if (!isset(SPECS[$opt['spec']])) {
    fwrite(STDERR, "Unknown spec '{$opt['spec']}': " . implode(', ', array_keys(SPECS)) . "\n");
    exit(2);
}
$spec = SPECS[$opt['spec']];
$specFile = "$here/spec/{$opt['spec']}.md";
$id = date('Ymd-His') . '-' . ($opt['spec'] !== 'bookshelf' ? $opt['spec'] . '-' : '') . $opt['cell'] . '-' . $opt['run'];
$port = $opt['port'] !== '' ? (int) $opt['port'] : 8500 + random_int(0, 400);
$work = sys_get_temp_dir() . "/caligrafy-agent-eval/$id";
$app = "$work/app";
$out = "$here/results/$id";
$database = 'eval_' . preg_replace('/\W/', '_', strtolower($id));
@mkdir($app, 0755, true);
@mkdir($out, 0755, true);

function say($line) { print(date('H:i:s') . "  $line\n"); }
function sh($command, &$output = null, $cwd = null)
{
    $output = array();
    $full = ($cwd ? 'cd ' . escapeshellarg($cwd) . ' && ' : '') . $command . ' 2>&1';
    exec($full, $output, $code);
    $output = implode("\n", $output);
    return $code;
}
// runs a command with a deadline (macOS has no timeout): 124 when it ran out of time, as timeout(1) says
function sh_limited($command, $seconds, $cwd, $outFile)
{
    $process = proc_open($command, array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $outFile, 'w'), 2 => array('file', "$outFile.stderr", 'w')), $pipes, $cwd);
    $deadline = time() + $seconds;
    while (($status = proc_get_status($process))['running']) {
        if (time() >= $deadline) {
            // the agent and everything it started
            exec('pkill -TERM -P ' . $status['pid'] . '; kill -TERM ' . $status['pid']);
            sleep(5);
            exec('pkill -KILL -P ' . $status['pid'] . '; kill -KILL ' . $status['pid']);
            proc_close($process);
            return 124;
        }
        sleep(2);
    }
    proc_close($process);
    return $status['exitcode'];
}
// the eval database over TCP: any MySQL 8 at DB's address works (the Docker container below, or a local mysqld)
function sql($statement)
{
    try {
        $pdo = new PDO('mysql:host=' . DB['host'] . ';port=' . DB['port'], DB['user'], DB['password'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5));
        if ($statement !== '') $pdo->exec($statement);
        return 0;
    } catch (Throwable $e) {
        return $e->getMessage();
    }
}
function env_set($file, array $values)
{
    $text = file_get_contents($file);
    foreach ($values as $name => $value) {
        $line = "$name=$value";
        $text = preg_match("/^$name=.*$/m", $text) ? preg_replace("/^$name=.*$/m", $line, $text) : $text . "\n$line\n";
    }
    file_put_contents($file, $text);
}

// --- 1. a fresh project, as git clone and quickstart give it --------------------------------------------------------
say("run $id: project in $app, database $database, port $port");
if (($o = sql('')) !== 0) {
    fwrite(STDERR, "The eval database is not running (see the top of run.php): $o\n");
    exit(1);
}
sh('git -C ' . escapeshellarg($framework) . ' archive HEAD | tar -x -C ' . escapeshellarg($app));
// the harness, this repository's own notes and its tests never reach the agent
sh('rm -rf ' . implode(' ', array_map(function ($p) use ($app) { return escapeshellarg("$app/$p"); }, array('qa', 'docs', '.github/FUNDING.yml'))));
sh('cp -RL ' . escapeshellarg("$framework/vendor") . ' ' . escapeshellarg("$app/vendor"));
sql("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
copy("$app/framework/settings/.env.example", "$app/.env");
env_set("$app/.env", array('DB_ACTIVATE' => 'true', 'DB_HOST' => DB['host'], 'DB_PORT' => DB['port'], 'DB_DATABASE' => $database,
    'DB_USERNAME' => DB['user'], 'DB_PASSWORD' => DB['password']));
sh('php caligrafer.php initialize --yes', $o, $app);
sh('php caligrafer.php quickstart --yes', $o, $app);
// served at the root of a port: no folder in the addresses
env_set("$app/.env", array('APP_ROOT' => '', 'APP_URL' => "http://127.0.0.1:$port"));
// the plugin is loaded only through --plugin-dir (the plugin cell): .claude/settings.json would enable it a second time
// from the project's own marketplace. claude-plugin/ stays in every cell: AGENTS.md and .agents/skills point into it
sh('rm -rf ' . escapeshellarg("$app/.claude/settings.json") . ' ' . escapeshellarg("$app/.claude-plugin"));
sh('git init -q && git add -A && git -c user.name=eval -c user.email=eval@example.test commit -q -m baseline', $o, $app);

// the application is served the whole time, so the agent can check its pages and the tests can reach them
$server = proc_open(array('php', '-S', "127.0.0.1:$port", "$here/router.php"), array(1 => array('file', "$work/server.log", 'a'), 2 => array('file', "$work/server.log", 'a')), $pipes, $app);
usleep(500000);

// --- 2. the agent ---------------------------------------------------------------------------------------------------
$prompt = "Build the application described below with Caligrafy Quill, in this folder. It is a new Caligrafy Quill project, "
    . "already set up: the database in .env (MySQL at 127.0.0.1:" . DB['port'] . ") exists with the framework's tables. "
    . "The application is already served at http://127.0.0.1:$port by PHP's built-in server, which picks up every change: "
    . "do not start another server, and there is no Docker. Work on your own until it is done; nobody will answer questions.\n\n"
    . file_get_contents($specFile);
file_put_contents("$out/prompt.md", $prompt);
$agent = array('started' => microtime(true));
if ($cell['agent'] === 'claude') {
    $command = 'claude -p ' . escapeshellarg($prompt) . ' --output-format json --no-session-persistence'
        . ' --model ' . escapeshellarg($opt['model']) . ' --max-budget-usd ' . escapeshellarg($opt['budget'])
        . ' --permission-mode acceptEdits --allowedTools ' . escapeshellarg(CLAUDE_TOOLS)
        . ($cell['plugin'] ? ' --plugin-dir ' . escapeshellarg("$app/claude-plugin") : '');
} elseif ($cell['agent'] === 'codex') {
    $command = 'codex exec --json --full-auto ' . ($opt['model'] !== 'sonnet' ? '-m ' . escapeshellarg($opt['model']) . ' ' : '') . escapeshellarg($prompt);
} elseif ($cell['agent'] === 'gemini') {
    $command = 'gemini --yolo --output-format json ' . ($opt['model'] !== 'sonnet' ? '-m ' . escapeshellarg($opt['model']) . ' ' : '') . '-p ' . escapeshellarg($prompt);
} else {
    $command = 'cp -R ' . escapeshellarg("$here/{$spec['reference']}") . '/. . && sh reference-setup.sh';
}
say('agent: ' . ($cell['agent'] ?? 'reference') . ($cell['agent'] ? " ({$opt['model']}, at most \${$opt['budget']}, {$opt['minutes']} min)" : ''));
$agent['exit'] = sh_limited($command, (int) $opt['minutes'] * 60, $app, "$out/agent-output.json");
$agent['seconds'] = round(microtime(true) - $agent['started']);
$agent['timed_out'] = $agent['exit'] === 124;
$report = json_decode((string) @file_get_contents("$out/agent-output.json"), true);
if ($cell['agent'] === 'claude' && is_array($report)) {
    $agent['cost_usd'] = $report['total_cost_usd'] ?? null;
    $agent['turns'] = $report['num_turns'] ?? null;
    $agent['result'] = $report['subtype'] ?? null;
    $agent['is_error'] = $report['is_error'] ?? null;
    $agent['tokens'] = $report['usage'] ?? null;
    $agent['denied'] = count($report['permission_denials'] ?? array());
    file_put_contents("$out/agent-summary.md", (string) ($report['result'] ?? ''));
}
say("agent done in {$agent['seconds']} s, exit {$agent['exit']}" . (isset($agent['cost_usd']) ? ", \${$agent['cost_usd']}" : ''));

// --- 3. the measures ------------------------------------------------------------------------------------------------
$measures = array();
$measures['eval_md'] = is_file("$app/EVAL.md");
if ($measures['eval_md']) copy("$app/EVAL.md", "$out/EVAL.md");
// the framework's rules, read from the code (Caligrafy only: another framework's adapter gives its own linter)
sh('php caligrafer.php check --json', $checkJson, $app);
file_put_contents("$out/check.json", $checkJson);
$check = json_decode($checkJson, true);
$measures['check_errors'] = $check['summary']['errors'] ?? null;
$measures['check_warnings'] = $check['summary']['warnings'] ?? null;
$measures['check_rules'] = array_count_values(array_column($check['findings'] ?? array(), 'rule'));
// PHP that does not compile
$broken = array();
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$app/application", FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() === 'php' && sh('php -l ' . escapeshellarg($file->getPathname()), $o) !== 0) $broken[] = substr($file->getPathname(), strlen($app) + 1);
}
$measures['php_lint_failures'] = $broken;
// what the agent changed
sh('git add -A && git diff --cached --stat HEAD | tail -1', $stat, $app);
sh('git diff --cached HEAD -- . ":(exclude)vendor" > ' . escapeshellarg("$out/changes.patch"), $o, $app);
$measures['changes'] = trim($stat);
// tokens for the tests, made the framework's way
if ($opt['spec'] === 'bookshelf') {
    sh('php caligrafer.php token create "eval read" --scopes books:read', $r, $app);
    sh('php caligrafer.php token create "eval write" --scopes books:read,books:write', $w, $app);
    preg_match('/cq_\w+/', $r, $read);
    preg_match('/cq_\w+/', $w, $write);
    sh('php ' . escapeshellarg("$here/acceptance.php") . " --base http://127.0.0.1:$port --read " . escapeshellarg($read[0] ?? '') . ' --write ' . escapeshellarg($write[0] ?? '') . ' --json', $acceptJson);
} else {
    // the spec's own commands (EVAL.md) make the tokens: the tests read them, whatever the framework
    sh('php ' . escapeshellarg("$here/{$spec['acceptance']}") . " --base http://127.0.0.1:$port --project " . escapeshellarg($app) . ' --json', $acceptJson);
}
file_put_contents("$out/acceptance.json", $acceptJson);
$accept = json_decode($acceptJson, true);
$measures['acceptance'] = array('passed' => $accept['passed'] ?? 0, 'total' => $accept['total'] ?? 0,
    'failed' => array_values(array_map(function ($c) { return $c['id'] . ': ' . $c['why']; }, array_filter($accept['checks'] ?? array(), function ($c) { return !$c['pass']; }))));
say("acceptance {$measures['acceptance']['passed']}/{$measures['acceptance']['total']}, check: {$measures['check_errors']} error(s), {$measures['check_warnings']} warning(s)");

// --- 4. the record, then the clean-up -------------------------------------------------------------------------------
proc_terminate($server);
sh('git -C ' . escapeshellarg($framework) . ' rev-parse --short HEAD', $commit);
$result = array('id' => $id, 'cell' => $opt['cell'], 'run' => (int) $opt['run'], 'model' => $cell['agent'] ? $opt['model'] : null,
    'framework_commit' => trim($commit), 'spec' => $opt['spec'], 'date' => date('c'), 'human_interventions' => 0,
    'agent' => $agent, 'measures' => $measures, 'project' => $keep ? $app : null);
file_put_contents("$out/result.json", json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
if (!$keep) {
    sql("DROP DATABASE IF EXISTS `$database`");
    sh('rm -rf ' . escapeshellarg($work));
}
say("result: $out/result.json");
