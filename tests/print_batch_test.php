<?php
// php tests/print_batch_test.php — pure checks for batch print item parsing (no database).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__));
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/views/sl/data/print_batch.php';
$pass = $fail = 0;
function ok($c, $m) { global $pass, $fail; if ($c) $pass++; else { $fail++; echo "FAIL: $m\n"; } }
$i = sl_printItems('a12,p5,a12, p7 ,x9,a0,a-3,p5');
ok($i['air'] === [12], 'air ids parsed and deduped');
ok($i['sea'] === [5, 7], 'sea ids parsed, trimmed, deduped');
ok(count($i['order']) === 3, 'order keeps 3 unique items');
ok($i['order'][0] === ['air', 12] && $i['order'][1] === ['sea', 5], 'order kept as picked');
ok(sl_printItemsQuery($i) === 'a12,p5,p7', 'query round-trip');
$j = sl_printItems(['p1', 'a2', ['bad'], 'a2; DROP', 'p3']);
ok(sl_printItemsQuery($j) === 'p1,a2,p3', 'array input, junk rejected');
$many = array_map(fn($n) => 'a' . $n, range(1, 250));
ok(count(sl_printItems($many)['order']) === SL_PRINT_BATCH_MAX, 'capped at the batch max');
ok(sl_printItems('')['order'] === [] && sl_printItems(null)['order'] === [], 'empty input');
ok(sl_printItems('a99999999999')['order'] === [], 'over-long id rejected');
echo "$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
