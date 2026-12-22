<?php
/**
 * M-ActLogs: who did what. Same $d as the web page (views/sl/data/activity_logs.php): the segmented
 * filter is the web ?filter=, search is ?q=, pages are ?page=. Export stays on the web page's ?export=csv.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$pages = max(1, (int) ceil(($d['count'] ?? 0) / max(1, $d['per'])));
$export = !empty($d['canExport']) && !empty($d['ready']) ? [['icon' => 'download', 'label' => 'Export the log', 'sub' => 'CSV file of this filter', 'href' => sl_url(['export' => 'csv', 'page' => null])]] : [];
$deeper = array_filter([
    sl_navAllowed(['view_activity_logs', 'view_system_logs', 'view_message_logs', 'view_staff_productivity'], []) ? ['terminal', 'Log centre', 'Search with fields and charts', sl_route('LogCenter')] : null,
    sl_navAllowed('view_recycle_bin', []) ? ['trash', 'Recycle bin', 'Restore what was deleted', sl_route('RecycleBin')] : null,
]);
// "Created shipment" reads as a sentence after a name; "Security · Updated" stays as it is
$say = fn(string $who, string $a) => strpos($a, '·') === false ? $who . ' ' . mb_strtolower(mb_substr($a, 0, 1)) . mb_substr($a, 1) : $who . ' · ' . $a;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<?= sl_phoneTop('Activity logs', $d['ready'] ? sl_num($d['count']) . ' events' : '', ['back' => 'menu.php'], sl_phSetMore('Open the full page', '', $export)) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?>
<section class="mx-card"><?= sl_mxEmpty('clock', 'Activity log not installed', 'Run the database upgrade to start recording actions.') ?></section>
<?php else: ?>
<form method="get" role="search"><div class="mx-srch"><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Search activity" placeholder="Search action, user or tracking number"></label></div></form>
<nav class="mx-seg" aria-label="Filter"><?php foreach ($d['filters'] as $x): $on = $x['f'] === $d['filter']; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $x['f'], 'page' => null])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= h($x['label']) ?></a><?php endforeach; ?></nav>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $sys = $r['u'] === 'Unknown' || !$r['uid']; ?>
<div class="mx-row"><?php if ($sys): ?><span class="mx-li"><i class="ic i-bolt" aria-hidden="true"></i></span><?php else: ?><span class="mx-ava"><?= h($r['ini']) ?></span><?php endif; ?><span class="mx-rm"><b><?= h($say($sys ? 'System' : explode(' ', $r['u'])[0], $r['a'])) ?></b><small><?= h(trim(($r['summary'] ?: $r['module']) . ($r['tg'] !== '—' ? ' · ' . $r['tg'] : ''))) ?></small></span><span class="mx-rr"><?php if ($r['b'] === 'warn'): ?><span class="sl-pill overdue"><?= h($r['module']) ?></span><?php endif; ?><small><?= h(preg_replace('/^(\d\d:\d\d):\d\d$/', '$1', $r['t'])) ?></small></span></div>
<?php endforeach; ?>
<?php if (!$d['rows']): ?><?= sl_mxEmpty('clock', 'No events', 'Nothing matches this filter.') ?><?php endif; ?>
</section>
<?php if ($pages > 1): ?>
<div class="ph-pager"><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>"<?= $d['page'] <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Newer</a><span>Page <?= (int) $d['page'] ?> of <?= (int) $pages ?></span><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>"<?= $d['page'] >= $pages ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Older</a></div>
<?php endif; ?>
<?php endif; ?>
<?php if ($deeper): ?>
<div class="mx-sec"><h2>Go deeper</h2></div>
<section class="mx-card mx-list"><?php foreach ($deeper as [$ic, $t, $s, $u]): ?><a class="mx-row" href="<?= h($u) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($s) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
</main>
