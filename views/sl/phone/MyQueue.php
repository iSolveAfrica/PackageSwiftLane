<?php
/**
 * M-Queue: the person's own work. $d = views/sl/data/wh_phone.php sl_wpQueue(): the role's work queue
 * (helpers/sl_role_home.php) with parcels, exceptions, loads, pre-alerts and tasks, only where the person may open the page.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$tabs = ['now' => ['Now', $d['now']]];
if ($d['showAir'] && $d['air']) $tabs['air'] = ['Air', $d['air']];
if ($d['showSea'] && $d['sea']) $tabs['sea'] = ['Sea', $d['sea']];
$tabs['done'] = ['Done', $d['done']];
$list = function (array $rows): string {
    $o = '<section class="mx-card mx-list">';
    foreach ($rows as $r) $o .= '<a class="mx-row" href="' . h($r['href']) . '"><span class="mx-li"><i class="ic i-' . h($r['icon']) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r['t']) . '</b>' . ($r['s'] !== '' ? '<small>' . h($r['s']) . '</small>' : '') . '</span>' . ($r['pill'] !== '' ? '<span class="mx-rr"><span class="sl-pill ' . h($r['cls'] ?: 'plain') . '">' . h($r['pill']) . '</span></span>' : '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>') . '</a>';
    return $o . '</section>';
};
?>
<?= sl_eTop('My queue', $d['scope'], sl_route('Main'), [['icon' => 'user', 'label' => 'My workspace', 'sub' => 'Tasks, shifts and requests', 'href' => sl_route('Workspace')], ['icon' => 'refresh', 'label' => 'Refresh', 'href' => 'my_queue.php']]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="My queue" data-v2-tabs><?php foreach ($tabs as $k => [$l, $rows]): ?><button type="button" role="tab" aria-controls="q-<?= $k ?>" aria-selected="<?= $k === 'now' ? 'true' : 'false' ?>" class="<?= $k === 'now' ? 'on' : '' ?>"><?= $l ?> <?= count($rows) ?></button><?php endforeach; ?></div>
<div class="v2-rest" role="tabpanel" id="q-now">
<?php if ($d['counts']): ?>
<section class="mx-k c2">
<?= sl_eKpi('alert', 'Overdue', sl_num($d['over']), ['note' => $d['over'] ? ($d['oldest'] > 0 ? 'oldest ' . $d['oldest'] . ' day' . ($d['oldest'] === 1 ? '' : 's') : 'since today') : 'nothing is late', 'tone' => $d['over'] ? 'warn' : '']) ?>
<?= sl_eKpi('clock', 'Due today', sl_num($d['due']), ['note' => $d['due'] ? 'before the day ends' : 'nothing due today']) ?>
</section>
<?php elseif ($d['kpis']): ?>
<section class="mx-k c2"><?php foreach ($d['kpis'] as $k): ?><?= sl_eKpi($k['icon'], $k['label'], (string) $k['value'], ['note' => (string) $k['note'], 'tone' => $k['trend'], 'spark' => $k['spark']]) ?><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($d['now']): ?><?= $list($d['now']) ?><?php else: ?><?= sl_phoneState('check', 'Nothing is waiting for you', 'New work for ' . mb_strtolower($d['label']) . ' shows here as it comes in.', [], 'ok') ?><?php endif; ?>
</div>
<?php foreach (['air', 'sea'] as $k): if (!isset($tabs[$k])) continue; ?>
<div class="v2-rest" role="tabpanel" id="q-<?= $k ?>" hidden><?= $list($d[$k]) ?></div>
<?php endforeach; ?>
<div class="v2-rest" role="tabpanel" id="q-done" hidden>
<?php if ($d['done']): ?><section class="mx-card mx-list"><?php foreach ($d['done'] as $r): ?><?= sl_mxRow('check', $r['t'], $r['s'], '<span class="sl-pill delivered">Done</span>') ?><?php endforeach; ?></section>
<?php else: ?><?= sl_phoneState('clock', 'Nothing finished yet today', 'What you save today is listed here with its time.') ?><?php endif; ?>
</div>
<?= sl_mxSec('Browse') ?>
<section class="mx-card mx-list"><?php foreach ($d['browse'] as [$i, $l, $s, $u]): ?><?= sl_eGo($i, $l, $s, $u) ?><?php endforeach; ?></section>
</main>
