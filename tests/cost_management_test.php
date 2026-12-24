<?php
/**
 * Cost Management — pure-function tests (no database).
 *
 *   php tests/cost_management_test.php
 *
 * Covers the acceptance fixture: a 1,000 budget with 800 posted cost is 80 % used and the 75 % level is the
 * highest alert crossed; a revised version does not change the variance reported for the earlier approved
 * version; unbalanced or invalid input is rejected.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/helpers/cost_management.php';

$pass = 0;
$fail = 0;
function t(string $name, bool $ok, string $info = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  ok   $name\n"; }
    else { $fail++; echo "  FAIL $name" . ($info !== '' ? " — $info" : '') . "\n"; }
}

$levels = [
    ['id' => 1, 'name' => 'Half spent', 'percent' => 50, 'active' => 1],
    ['id' => 2, 'name' => 'Watch', 'percent' => 75, 'active' => 1],
    ['id' => 3, 'name' => 'Critical', 'percent' => 90, 'active' => 1],
    ['id' => 4, 'name' => 'Exhausted', 'percent' => 100, 'active' => 1],
];
$ctx = ['types' => [1 => 'Operating'], 'categories' => [10 => 'Fuel', 11 => 'Rent'], 'accounts' => [5 => '5000 Operating expenses', 6 => '5100 Bank fees'], 'roles' => [2 => 'Admin']];
$good = ['name' => 'Fleet 2027', 'type_id' => 1, 'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'currency' => 'GHS', 'total' => '1,000.00',
    'lines' => [['category_id' => 10, 'account_id' => 5, 'amount' => '600'], ['category_id' => 11, 'account_id' => 6, 'amount' => '400.00']]];

echo "Acceptance fixture\n";
$budget = cm_toMinor('1000');
$posted = cm_toMinor('800');
$v = cm_variance($budget, $posted);
t('budget 1,000 with 800 posted cost → 80 % used', $v['pct'] === 80.0, (string) $v['pct']);
t('variance is 200 and not over budget', $v['variance'] === 20000 && $v['over'] === false);
$hi = cm_highestLevel($v['pct'], $levels);
t('75 % alert level is the highest crossed', $hi && (int) $hi['id'] === 2, json_encode($hi));
t('both 50 % and 75 % fire the first time', array_column(cm_levelsToFire($v['pct'], $levels, []), 'id') === [1, 2]);
t('each threshold fires once (already sent → nothing)', cm_levelsToFire($v['pct'], $levels, [1, 2]) === []);
t('crossing 90 % later fires only the new level', array_column(cm_levelsToFire(91.5, $levels, [1, 2]), 'id') === [3]);
t('inactive level never fires', cm_levelsToFire(95, [['id' => 9, 'percent' => 50, 'active' => 0]], []) === []);

// Version 1 approved at 1,000; actual 800 when version 2 (1,200) is approved → v1 snapshot 800.
$v1 = ['version_no' => 1, 'total' => 100000, 'actual_snapshot' => null];
$before = cm_versionVariance($v1, 80000);
$v1Superseded = ['version_no' => 1, 'total' => 100000, 'actual_snapshot' => 80000];
$v2 = ['version_no' => 2, 'total' => 120000, 'actual_snapshot' => null];
$after = cm_versionVariance($v1Superseded, 95000); // spend kept growing after the revision
t('revised version does not change variance of earlier approved version', $after['variance'] === $before['variance'] && $after['variance'] === 20000 && $after['frozen']);
t('revised version reports against live actual', cm_versionVariance($v2, 95000)['variance'] === 25000);

$ok = cm_validateBudget($good, $ctx);
t('balanced valid budget accepted', $ok['ok'] && $ok['data']['total'] === 100000 && count($ok['data']['lines']) === 2, json_encode($ok['errors']));
$bad = $good; $bad['lines'][1]['amount'] = '300';
$r = cm_validateBudget($bad, $ctx);
t('unbalanced allocation rejected', !$r['ok'] && isset($r['errors']['lines']) && str_contains($r['errors']['lines'], 'unbalanced'), json_encode($r['errors']));
$bad = $good; $bad['total'] = '-5';
t('negative total rejected', !cm_validateBudget($bad, $ctx)['ok']);
$bad = $good; $bad['end_date'] = '2026-12-31';
t('end before start rejected', isset(cm_validateBudget($bad, $ctx)['errors']['end_date']));
$bad = $good; $bad['start_date'] = '2027-02-30';
t('impossible date rejected', isset(cm_validateBudget($bad, $ctx)['errors']['start_date']));
$bad = $good; $bad['lines'][0]['account_id'] = 99;
t('non-expense account rejected', isset(cm_validateBudget($bad, $ctx)['errors']['lines']));
$bad = $good; $bad['lines'][0]['amount'] = '12.345';
t('three decimals rejected', isset(cm_validateBudget($bad, $ctx)['errors']['lines']));
$bad = $good; $bad['lines'][1] = $bad['lines'][0]; $bad['lines'][1]['amount'] = '400';
t('duplicate category + account rejected', isset(cm_validateBudget($bad, $ctx)['errors']['lines']));
$bad = $good; $bad['lines'] = [];
t('budget with no allocation rejected', isset(cm_validateBudget($bad, $ctx)['errors']['lines']));
$bad = $good; $bad['currency'] = 'cedi'; $bad['type_id'] = 7; $bad['name'] = '';
$r = cm_validateBudget($bad, $ctx);
t('bad currency, type and name all reported', isset($r['errors']['currency'], $r['errors']['type_id'], $r['errors']['name']));
$bad = $good; $bad['code'] = '=CMD()';
t('unsafe budget code rejected', isset(cm_validateBudget($bad, $ctx)['errors']['code']));

echo "Money & numbering\n";
t('toMinor parses thousands separators', cm_toMinor('1,234.5') === 123450);
t('toMinor rejects text', cm_toMinor('12a') === null && cm_toMinor('') === null && cm_toMinor('-1') === null);
t('toMinor accepts ints and floats', cm_toMinor(12) === 1200 && cm_toMinor(0.1 + 0.2) === 30);
t('cm_fmt formats cedis', cm_fmt(123456) === 'GH₵ 1,234.56' && cm_fmt(-500, 'USD') === '-$ 5.00');
t('cm_compact', cm_compact(150000000) === '1.5M' && cm_compact(250000) === '2.5k');
$even = cm_allocateEvenly(100000, 3);
t('quick allocate splits exactly', array_sum($even) === 100000 && $even === [33334, 33333, 33333]);
t('zero-budget usage', cm_usagePct(0, 0) === 0.0 && cm_usagePct(5, 0) === 100.0);
t('remaining subtracts commitments outside the ledger', cm_variance(100000, 50000, 20000)['remaining'] === 30000);
t('number format: number', cm_formatNumber('BUD-', 12, 'number') === 'BUD-12');
t('number format: year', cm_formatNumber('BUD-', 12, 'year', '2026-12-02') === 'BUD-2026-0012');
t('number format: NNNNNN-YY', cm_formatNumber('B', 7, 'NNNNNN-YY', '2026-12-02') === 'B000007-26');
t('number format: NNNNNN/MM/YYYY', cm_formatNumber('', 7, 'NNNNNN/MM/YYYY', '2026-12-02') === '000007/12/2026');
t('currency conversion rounds', cm_convert(10000, 0.0833) === 833);

echo "Actuals per line\n";
$lines = [['account_id' => 5, 'amount' => 60000], ['account_id' => 5, 'amount' => 20000], ['account_id' => null, 'amount' => 20000], ['account_id' => 6, 'amount' => 0]];
$la = cm_lineActuals($lines, [5 => 40000, 6 => 999, 7 => 12345]);
t('shared account split by budget share', $la['lines'][0]['actual'] === 30000 && $la['lines'][1]['actual'] === 10000);
t('unmapped line has no actual', $la['lines'][2]['actual'] === null);
t('mapped actual ignores unmapped accounts', $la['mapped_actual'] === 40999 && $la['has_mapped']);
t('no mapped lines → company scope', cm_lineActuals([['account_id' => null, 'amount' => 1]], [5 => 10])['has_mapped'] === false);

echo "Approvals\n";
$steps = [['id' => 2, 'step_order' => 2, 'name' => 'CFO', 'approver_user_id' => 44, 'approver_role_id' => null], ['id' => 1, 'step_order' => 1, 'name' => 'Finance', 'approver_user_id' => null, 'approver_role_id' => 2]];
t('first step by order is next', cm_nextStep($steps, [])['step']['id'] === 1);
t('second step after first approved', cm_nextStep($steps, [1 => 'approved'])['step']['id'] === 2);
t('all approved', cm_nextStep($steps, [1 => 'approved', 2 => 'approved'])['state'] === 'approved');
t('rejection stops the chain', cm_nextStep($steps, [1 => 'rejected'])['state'] === 'rejected');
t('role approver', cm_canApproveStep($steps[1], 5, 2, false) && !cm_canApproveStep($steps[1], 5, 4, false));
t('named approver', cm_canApproveStep($steps[0], 44, 4, false) && !cm_canApproveStep($steps[0], 45, 2, false));
t('admin may always decide', cm_canApproveStep($steps[0], 1, 9, true));

echo "Categories & settings\n";
$tree = cm_categoryTree([['id' => 1, 'parent_id' => null, 'name' => 'Fleet'], ['id' => 2, 'parent_id' => 1, 'name' => 'Fuel'], ['id' => 3, 'parent_id' => 99, 'name' => 'Admin']]);
t('tree orders parents first with depth', array_column($tree, 'id') === [3, 1, 2] && $tree[2]['depth'] === 1 && $tree[2]['path'] === 'Fleet › Fuel');
t('cycle detected', cm_wouldCycle([1 => 0, 2 => 1, 3 => 2], 1, 3) && !cm_wouldCycle([1 => 0, 2 => 1], 2, null));
t('alert level validation', cm_validateLevel(['name' => 'Watch', 'percent' => '75']) === [] && cm_validateLevel(['name' => '', 'percent' => '-1']) !== []);
t('rate validation', cm_validateRate(['from_ccy' => 'USD', 'to_ccy' => 'GHS', 'rate' => '15.2']) === [] && cm_validateRate(['from_ccy' => 'GHS', 'to_ccy' => 'GHS', 'rate' => '0']) !== []);
t('CSV formula injection neutralised', cm_csvCell('=SUM(A1)') === "'=SUM(A1)" && cm_csvCell('-12.50') === '-12.50' && cm_csvCell(-5) === -5);
t('period months', cm_periodMonths('2026-11-15', '2027-02-01') === ['2026-11', '2026-12', '2027-01', '2027-02']);

echo "Charts\n";
defined('CDP_ROOT') || define('CDP_ROOT', dirname(__DIR__));
if (!function_exists('h')) { function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('cdp_asset')) { function cdp_asset(string $p): string { return $p; } }
if (!function_exists('sl_num')) { function sl_num($v): string { return number_format((float) $v); } }
$bars = cm_svgBars([['label' => 'Fuel <b>', 'values' => [100000, 120000]], ['label' => 'Rent', 'values' => [100000, 50000]]], [['name' => 'Budget', 'color' => '#ccc'], ['name' => 'Actual', 'color' => '#66f']], ['flagOver' => true]);
t('budget rows are squares with escaped labels, red when over', str_contains($bars, 'Fuel &lt;b&gt;') && substr_count($bars, 'sqr c5') === 1 && substr_count($bars, '<i class="f"></i>') === 30);
t('empty chart shows a message', str_contains(cm_svgBars([], []), 'No data'));
$don = cm_svgDonut([['label' => 'Spent', 'value' => 800, 'color' => '#66f'], ['label' => 'Left', 'value' => 200, 'color' => '#eee']], '80%', 'used');
t('shares are a hundred squares', substr_count($don, 'data-q="0"') === 80 && substr_count($don, 'data-q="1"') === 20);
$line = cm_svgLine(['Jan', 'Feb'], [['name' => 'Budget', 'color' => '#ccc', 'values' => [100, 200]], ['name' => 'Actual', 'color' => '#66f', 'values' => [50, null]]]);
t('a month to come has a dashed square', substr_count($line, 'data-i="') === 3 && substr_count($line, 'class="fu"') === 1);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
