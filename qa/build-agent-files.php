<?php
/**
 * Writes the instructions each coding agent reads, from the two sources the framework keeps: AGENTS.md (the rules) and
 * claude-plugin/skills (the knowledge and the procedures). Claude Code reads the plugin itself; the others get:
 *
 *   .agents/skills/caligrafy-quill*\/SKILL.md   Agent Skills read by Codex, Cursor and GitHub Copilot: one per plugin skill,
 *                                               each a pointer to the plugin's SKILL.md, with what to do where it
 *                                               names a feature only Claude Code has
 *   .cursor/rules/caligrafy.mdc                 Cursor: the rules, attached when it edits application/ or public/
 *   .github/copilot-instructions.md             GitHub Copilot: the rules (its agents also read AGENTS.md)
 *   GEMINI.md                                   Gemini CLI: AGENTS.md, imported
 *
 * Every file points to the sources instead of copying the knowledge, so a release changes them only when a skill is
 * added or AGENTS.md's rules change. These files reach projects (php caligrafer.php update brings them).
 *
 *   php qa/build-agent-files.php            write them
 *   php qa/build-agent-files.php --check    exit 1 when one is missing or not what the sources give (QA, release)
 *
 * Contributors only (qa/ never reaches a project). Run it after AGENTS.md or a skill's description changes.
 */

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
const GENERATED = 'Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file.';
const DESCRIPTION_MAX = 1024;   // the Agent Skills limit on description

/** The frontmatter fields of a SKILL.md (one line each) and its body */
function skill($file)
{
    $text = file_get_contents($file);
    if (!preg_match('/^---\R(.*?)\R---\R/s', $text, $m)) {
        fwrite(STDERR, "No frontmatter in $file\n");
        exit(2);
    }
    $fields = array();
    foreach (preg_split('/\R/', $m[1]) as $line) {
        if (!preg_match('/^([a-z_-]+):\s*(.*)$/', $line, $f)) continue;
        $value = trim($f[2]);
        // a value with ": " in it is written as a JSON string, which is valid YAML and parses everywhere
        if (strlen($value) > 1 && $value[0] === '"' && is_string($decoded = json_decode($value))) $value = $decoded;
        $fields[$f[1]] = $value;
    }
    return $fields;
}

/** A description of at most DESCRIPTION_MAX characters, cut at the end of a sentence or a word */
function shorten($text, $max = DESCRIPTION_MAX)
{
    if (mb_strlen($text) <= $max) return $text;
    $cut = mb_substr($text, 0, $max - 1);
    $end = max(mb_strrpos($cut, '. ') ?: 0, mb_strrpos($cut, '; ') ?: 0);
    if ($end > $max / 2) return rtrim(mb_substr($cut, 0, $end + 1), ';') . (mb_substr($cut, $end, 1) === ';' ? '.' : '');
    return rtrim(mb_substr($cut, 0, mb_strrpos($cut, ' ')), ' ,;:-') . '…';
}

/** A YAML double-quoted scalar (JSON strings are valid YAML) */
function yaml($text)
{
    return json_encode($text, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/** The "## Rules" section of AGENTS.md, without its heading */
function rules($root)
{
    $agents = file_get_contents("$root/AGENTS.md");
    if (!preg_match('/^## Rules\R(.*?)(?=^## )/ms', $agents, $m)) {
        fwrite(STDERR, "AGENTS.md has no '## Rules' section\n");
        exit(2);
    }
    return trim($m[1]);
}

$files = array();
$names = array();
foreach (glob("$root/claude-plugin/skills/*/SKILL.md") as $file) {
    $skill = basename(dirname($file));
    $fields = skill($file);
    $name = $skill === 'caligrafy' ? 'caligrafy-quill' : "caligrafy-quill-$skill";
    $names[$skill] = $name;
    // what it does and when to use it, both kept: an agent picks a skill by its description alone
    $what = str_replace(' - ', ': ', $fields['description'] ?? '');
    $when = empty($fields['when_to_use']) ? '' : ' Use when: ' . shorten(str_replace(' - ', ': ', $fields['when_to_use']), 400);
    $files[".agents/skills/$name/SKILL.md"] = array($skill, $name, shorten($what, DESCRIPTION_MAX - mb_strlen($when)) . $when);
}

$out = array();
foreach ($files as $path => list($skill, $name, $description)) {
    $source = "claude-plugin/skills/$skill/SKILL.md";
    $text = "---\nname: $name\ndescription: " . yaml($description) . "\n---\n\n"
        . "<!-- " . GENERATED . " -->\n\n"
        . "# Caligrafy Quill: $skill\n\n"
        . "This is the `$skill` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is\n"
        . "[`$source`](../../../$source), at the root of this project: read it now, in full, and follow it.\n\n"
        . ($skill === 'caligrafy'
            ? "Then read the references it lists before writing code: `claude-plugin/skills/caligrafy/reference/api-reference.md`\n"
              . "(exact signatures) and `gotchas.md` (verified pitfalls). `AGENTS.md` has the rules of every project.\n\n"
            : "")
        . "It was written for Claude Code. Where it names something only Claude Code has, do this instead:\n\n"
        . "- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.\n"
        . "- `\${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.\n"
        . "- `AskUserQuestion`, a question card or \"ask the user\" means asking in the conversation and waiting for the answer.\n"
        . "- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then\n"
        . "  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.\n"
        . "- The PHP lint hook: run `php -l` on each PHP file you change.\n";
    $out[$path] = $text;
}

$rules = rules($root);
$out['.cursor/rules/caligrafy.mdc'] = "---\n"
    . "description: Caligrafy Quill rules for a project's own code (routes, capabilities, models, Pug views, client apps)\n"
    . "globs: application/**,public/**,tests/**\n"
    . "alwaysApply: false\n"
    . "---\n\n"
    . "<!-- " . GENERATED . " -->\n\n"
    . "# Caligrafy Quill\n\n"
    . "Read `AGENTS.md` first, then the skill `.agents/skills/caligrafy-quill` and the references it lists. After you change\n"
    . "code, run `php caligrafer.php check` (the framework's rules, read from the code) and `php caligrafer.php test`.\n\n"
    . "## Rules\n\n$rules\n";

$out['.github/copilot-instructions.md'] = "<!-- " . GENERATED . " -->\n\n"
    . "# Caligrafy Quill\n\n"
    . "This is a Caligrafy Quill project, a PHP framework that bridges the server and the client: each feature is written once\n"
    . "in PHP as a capability and served to pages, REST, a JS client, phones and AI agents over MCP. `AGENTS.md` explains it,\n"
    . "and `.agents/skills/caligrafy-quill*` hold the knowledge and the procedures (a new resource, a capability, shipping).\n"
    . "After you change code, run `php caligrafer.php check` and `php caligrafer.php test`.\n\n"
    . "## Rules\n\n$rules\n";

$out['GEMINI.md'] = "<!-- " . GENERATED . " -->\n\n"
    . "# Caligrafy Quill\n\n"
    . "The instructions for every coding agent are in AGENTS.md, imported below. The knowledge and the procedures are the\n"
    . "skills in `.agents/skills/caligrafy-quill*`, each pointing to its full text in `claude-plugin/skills/`. After you change\n"
    . "code, run `php caligrafer.php check` and `php caligrafer.php test`.\n\n"
    . "@./AGENTS.md\n";

// skills of a removed plugin skill go too
$stale = array();
foreach (glob("$root/.agents/skills/caligrafy-quill*", GLOB_ONLYDIR) as $dir) {
    $path = '.agents/skills/' . basename($dir) . '/SKILL.md';
    if (!isset($out[$path])) $stale[] = $path;
}

$bad = array();
foreach ($out as $path => $text) {
    $current = @file_get_contents("$root/$path");
    if ($current === $text) continue;
    if ($check) {
        $bad[] = $current === false ? "$path (missing)" : $path;
    } else {
        @mkdir(dirname("$root/$path"), 0755, true);
        file_put_contents("$root/$path", $text);
        print("wrote $path\n");
    }
}
foreach ($stale as $path) {
    if ($check) {
        $bad[] = "$path (no plugin skill)";
    } else {
        unlink("$root/$path");
        @rmdir(dirname("$root/$path"));
        print("removed $path\n");
    }
}
if ($check) {
    if ($bad) {
        fwrite(STDERR, "Out of date (php qa/build-agent-files.php): " . implode(', ', $bad) . "\n");
        exit(1);
    }
    print("Agent files are up to date (" . count($out) . " files)\n");
}
