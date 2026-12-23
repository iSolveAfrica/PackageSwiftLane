<?php
/** T-DevTools: every developer page this person may open (sl_phdMoreData), beside the chosen one. The Shield is drawn here, the others are their own pages in the pane. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone_more.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Tools';
$rail = array_merge(array_diff(array_column(sl_tabletDevPlaces(), 2), ['dev_more.php']), ['dev_traces.php', 'dev_performance.php', 'dev_release.php', 'dev_infrastructure.php', 'ai_center.php', 'iso_readiness.php', 'security_center.php', 'module_controller.php']); // pages with their own tablet screen open whole
$shield = sl_phDevCan('overview');
$sh = $shield ? sl_phdShieldData($user, $core) : null;
$here = $other = [];
foreach ($d['groups'] as $g => $rows) foreach ($rows as $r) {
    if ($r['href'] === 'dev_console.php') continue;
    foreach (['t', 's'] as $f) $r[$f] = preg_replace('/\bAI\b/', cdp_kingName(), (string) $r[$f]);
    if (in_array($r['href'], $rail, true)) $other[] = $r; else $here[$g][] = $r;
}
$score = $sh && $sh['chk'] ? (int) floor($sh['pass'] / count($sh['chk']) * 100) : null;
$first = $here ? reset($here)[0] : null;
$row = fn(array $r, string $a) => sl_tdvRow($r['icon'], $r['t'], $r['s'], '', $r['href'], $a . ' data-words="' . h($r['w']) . '"');
?>
<?= sl_tabletTop('Tools', 'Only for developers', sl_phoneMore([]) . '<a class="tbtn" href="' . h(sl_route('Main')) . '"><i class="ic i-logout" aria-hidden="true"></i>Leave developer mode</a>') ?>
<main class="tc fit"><div class="sp2 dv-tl">
<section class="pn tl" aria-label="Tools"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a tool" placeholder="Find a tool" autocomplete="off" data-dv-find="#dv-tools"></label></div>
<div class="rows" id="dv-tools">
<?php if ($shield): ?><button type="button" class="lr on" aria-current="true" data-dv-shield data-words="security posture checks"><span class="gi"><i class="ic i-shield" aria-hidden="true"></i></span><span class="tx"><b>Shield</b><small>How safe the app is</small></span><?php if ($score !== null): ?><span class="rt"><b><?= $score ?></b></span><?php endif; ?></button><?php endif; ?>
<?php foreach ($here as $g => $rows): ?><div data-dv-group><h3><?= h($g) ?></h3><?php foreach ($rows as $r) echo $row($r, 'data-tb-frame="tool"'); ?></div><?php endforeach; ?>
<?php if ($other): ?><div data-dv-group><h3>Other pages</h3><?php foreach ($other as $r) echo $row($r, ''); ?></div><?php endif; ?>
<div class="none" data-dv-none hidden><i class="ic i-search" aria-hidden="true"></i><b>No tool found</b></div></div></section>
<section class="pn clip dv-tp" aria-label="Chosen tool"><button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All tools</button>
<?php if ($shield): ?><div class="dv-sd" id="dv-shield"><?php require __DIR__ . '/_dev_shield.php'; ?></div><?php endif; ?>
<div id="dv-tool"<?= $shield ? ' hidden' : '' ?>><?= sl_tabletFrame('tool', !$shield && $first ? $first['href'] : '', $first['t'] ?? 'Tool') ?></div></section>
</div></main>
