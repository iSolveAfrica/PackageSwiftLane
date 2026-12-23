<?php
/** T-ActLogs: who did what. $d = views/sl/data/activity_logs.php (?filter=, ?q=, ?page=); the file is the page's own ?export=csv. */
require_once __DIR__ . '/_mg.php';
$slPhone['nav'] = 'staff';
$more = mg_more([sl_navAllowed(['view_activity_logs', 'view_system_logs', 'view_message_logs', 'view_staff_productivity'], []) ? ['icon' => 'terminal', 'label' => 'Logs', 'sub' => 'Search with fields', 'href' => sl_route('LogCenter')] : null, sl_navAllowed('view_recycle_bin', []) ? ['icon' => 'trash', 'label' => 'Bin', 'sub' => 'Restore what was deleted', 'href' => sl_route('RecycleBin')] : null]);
$export = !empty($d['canExport']) && !empty($d['ready']) ? '<a class="tbtn" href="' . h(sl_url(['export' => 'csv', 'page' => null])) . '" download><i class="ic i-download" aria-hidden="true"></i>Download</a>' : '';
$when = fn(string $t) => preg_replace('/^(\d\d:\d\d):\d\d$/', '$1', $t);
?>
<?= mg_css() ?>
<?= mg_top('Who did what', $d['ready'] ? sl_num($d['count']) . ((int) $d['count'] === 1 ? ' event' : ' events') : '', $more . $export) ?>
<main class="tc fit"><section class="pn tl" aria-label="Events" data-tb-part="list">
<?php if (!$d['ready']): ?><?= mg_none('clock', 'The activity log is not set up', 'Run the database upgrade to start recording.') ?>
<?php else: ?><div class="top mg-bar"><?= mg_chips(array_map(fn($x) => [$x['label'], sl_url(['filter' => $x['f'], 'page' => null]), $x['f'] === $d['filter'], null], $d['filters']), 'Filter') ?><?= mg_search('activity_logs.php', 'Name, action or number', $d['q'], ['filter' => $d['filter']]) ?></div>
<div class="rows mg-body mg-tb" data-tb-scroll="rows"><?php if ($d['rows']): ?><table class="tbl"><thead><tr><th>Person</th><th>What</th><th class="mg-tel">Part</th><th>When</th></tr></thead><tbody>
<?php foreach ($d['rows'] as $r): $sys = $r['u'] === 'Unknown' || !$r['uid']; ?><tr><td><span class="who"><?= $sys ? '<span class="gi plain"><i class="ic i-bolt" aria-hidden="true"></i></span>' : '<span class="av" aria-hidden="true">' . h($r['ini']) . '</span>' ?><b><?= h($sys ? 'The system' : $r['u']) ?></b></span></td><td class="mg-what"><b><?= h($r['a']) ?></b><small><?= h(trim($r['summary'] . ($r['tg'] !== '—' && strpos((string) $r['summary'], (string) $r['tg']) === false ? ' · ' . $r['tg'] : ''), ' ·')) ?></small></td><td class="mg-tel"><?= $r['b'] === 'warn' ? '<span class="sl-pill overdue">' . h($r['module']) . '</span>' : h($r['module']) ?></td><td class="mg-nw"><?= h($when((string) $r['t'])) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><?= mg_none('clock', 'Nothing matches', '', '<a class="tbtn" href="activity_logs.php">Show all</a>') ?><?php endif; ?></div><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?><?php endif; ?>
</section></main>
