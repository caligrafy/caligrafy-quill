<?php
/**
 * The table of every run in results/: one line per spec and cell, with the median and the spread of each measure.
 *
 *   php qa/agent-eval/summarize.php [--markdown]
 */
$runs = array();
foreach (glob(__DIR__ . '/results/*/result.json') as $file) {
    $result = json_decode(file_get_contents($file), true);
    $spec = basename((string) ($result['spec'] ?? 'bookshelf'), '.md');
    if (is_array($result)) $runs[($spec !== 'bookshelf' ? "$spec: " : '') . $result['cell'] . ($result['model'] ? ' (' . $result['model'] . ')' : '')][] = $result;
}
if (!$runs) {
    print("No runs yet: php qa/agent-eval/run.php --cell <cell>\n");
    exit(0);
}
function median(array $values)
{
    $values = array_values(array_filter($values, 'is_numeric'));
    if (!$values) return null;
    sort($values);
    $middle = intdiv(count($values), 2);
    return count($values) % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
}
function spread(array $values)
{
    $values = array_filter($values, 'is_numeric');
    if (count($values) < 2) return '';
    return ' (' . round(min($values), 2) . '–' . round(max($values), 2) . ')';
}
$columns = array('cell', 'runs', 'acceptance', 'all passed', 'check errors', 'check warnings', 'php -l', 'minutes', 'cost $', 'turns');
$rows = array();
foreach ($runs as $cell => $list) {
    $pick = function ($f) use ($list) { return array_map($f, $list); };
    $passed = $pick(function ($r) { return $r['measures']['acceptance']['passed']; });
    $total = max($pick(function ($r) { return $r['measures']['acceptance']['total']; }));
    $rows[] = array(
        $cell,
        count($list),
        median($passed) . "/$total" . spread($passed),
        count(array_filter($list, function ($r) { return $r['measures']['acceptance']['total'] > 0 && $r['measures']['acceptance']['passed'] === $r['measures']['acceptance']['total']; })) . '/' . count($list),
        median($e = $pick(function ($r) { return $r['measures']['check_errors']; })) . spread($e),
        median($w = $pick(function ($r) { return $r['measures']['check_warnings']; })) . spread($w),
        median($l = $pick(function ($r) { return count($r['measures']['php_lint_failures']); })) . spread($l),
        round(median($m = $pick(function ($r) { return $r['agent']['seconds'] / 60; })), 1) . spread($m),
        ($c = median($cost = $pick(function ($r) { return $r['agent']['cost_usd'] ?? null; }))) === null ? '' : round($c, 2) . spread($cost),
        median($t = $pick(function ($r) { return $r['agent']['turns'] ?? null; })) . spread($t),
    );
}
if (in_array('--markdown', $argv, true)) {
    print('| ' . implode(' | ', $columns) . " |\n|" . str_repeat(' --- |', count($columns)) . "\n");
    foreach ($rows as $row) print('| ' . implode(' | ', $row) . " |\n");
} else {
    $widths = array_map(function ($i) use ($columns, $rows) { return max(array_map('mb_strlen', array_merge(array($columns[$i]), array_column($rows, $i)))); }, array_keys($columns));
    foreach (array_merge(array($columns), $rows) as $row) {
        print(implode('  ', array_map(function ($v, $w) { return $v . str_repeat(' ', $w - mb_strlen((string) $v)); }, $row, $widths)) . "\n");
    }
}
print("\nMedians, with the lowest and highest in brackets. Every run: results/<id>/result.json, the agent's changes in changes.patch.\n");
