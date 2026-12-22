<?php
/**
 * M-Approvals: everything waiting for this person's decision. $d: views/sl/data/phone_admin.php pa_approvals().
 * Each row opens a sheet with the facts, an optional note and two answers; dataJs/sl/phone/admin.js posts to the endpoint
 * that owns the request (staff approvals, HR, rider payouts). Those endpoints check the right to decide again.
 */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = pa_isManager() ? 'admin' : 'staff';
$slPhone['tab'] = pa_isManager() ? 'Operations' : 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/admin.js';
$items = $d['items'];
$row = function (array $i): string {
    if ($i['own']) return sl_lRow($i['icon'], $i['title'], $i['sub'], '', ['Not you', 'plain']);
    if ($i['href'] !== '') return sl_lRow($i['icon'], $i['title'], $i['sub'], $i['href']);
    return '<button type="button" class="mx-row" data-sheet="ap-' . h($i['key']) . '" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-' . h($i['icon']) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($i['title']) . '</b><small>' . h($i['sub']) . '</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>';
};
foreach ($items as $i) {
    if ($i['own'] || $i['href'] !== '') continue;
    $kv = '';
    foreach ($i['lines'] as [$ic, $l, $v]) $kv .= sl_gKv($ic, $l, h($v));
    sl_phoneSheet('ap-' . $i['key'], $i['title'], '<form class="v2-shb" data-lx-decide data-url="' . h($i['url']) . '" data-yes="' . h(json_encode($i['yes'])) . '" data-no="' . h(json_encode($i['no'])) . '" data-note="' . h($i['note']) . '"' . ($i['needNo'] ? ' data-need-no' : '') . '>'
        . '<div class="mx-card mx-kv">' . $kv . '</div>' . ($i['warn'] !== '' ? '<p class="mx-note">' . h($i['warn']) . '</p>' : '')
        . (!empty($i['more']) ? '<section class="mx-card mx-list">' . sl_lRow('list', $i['more'][1], '', $i['more'][0]) . '</section>' : '')
        . ($i['note'] !== '' ? sl_gIn($i['needNo'] ? 'Note (needed when you say no)' : 'Note (if you like)', 'note-' . $i['key'], 'area', '', 'rows="2" maxlength="250"') : '')
        . '<p class="lx-err" data-lx-err role="alert" hidden></p><div class="mx-btns"><button type="submit" class="mx-btn" value="yes">' . h($i['yesText']) . '</button><button type="submit" class="mx-btn bad" value="no">' . h($i['noText']) . '</button></div></form>');
}
$sets = ['all' => $items, 'money' => array_filter($items, fn($i) => $i['g'] === 'money'), 'people' => array_filter($items, fn($i) => $i['g'] === 'people')];
$fin = cdp_financeEnabled();
if (!$fin && !$sets['money']) unset($sets['money']);
$tab = (is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'all');
if ($tab !== 'done' && !isset($sets[$tab])) $tab = 'all';
$labels = ['all' => 'All' . ($d['n'] ? ' ' . $d['n'] : ''), 'money' => 'Money', 'people' => 'People', 'done' => 'Done'];
$ownAny = (bool) array_filter($items, fn($i) => $i['own']);
?>
<?= sl_lTop('Approvals', '', pa_isManager() ? 'admin_operations.php' : sl_route('Main'), [sl_deskPage('staffhub') !== '' ? ['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Ask for an approval', 'href' => sl_deskPage('staffhub')] : [], sl_moduleEnabled('hrm') ? ['icon' => 'calendar', 'label' => 'All leave', 'href' => 'hrm.php?view=leave'] : []]) ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="Approvals" data-v2-tabs><?php foreach (array_merge(array_keys($sets), ['done']) as $k): ?><button type="button" role="tab" id="apt-<?= $k ?>" aria-controls="app-<?= $k ?>" aria-selected="<?= $k === $tab ? 'true' : 'false' ?>"<?= $k === $tab ? ' class="on"' : '' ?>><?= h($labels[$k]) ?></button><?php endforeach; ?></div>
<?php foreach ($sets as $k => $list): ?>
<div id="app-<?= $k ?>" role="tabpanel" aria-labelledby="apt-<?= $k ?>"<?= $k === $tab ? '' : ' hidden' ?>>
<?php if ($list): ?><section class="mx-card mx-list"><?php foreach ($list as $i) echo $row($i); ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing is waiting', $k === 'money' ? 'Refunds, expenses, payouts, pay changes and payroll show here.' : ($k === 'people' ? 'Leave, hours and staff requests show here.' : 'When someone asks for something you may decide, it shows here.')) ?></section><?php endif; ?>
</div>
<?php endforeach; ?>
<div id="app-done" role="tabpanel" aria-labelledby="apt-done"<?= $tab === 'done' ? '' : ' hidden' ?>>
<?php if ($d['past']): ?><section class="mx-card mx-list"><?php foreach ($d['past'] as [$ic, $t, $at, $yes, $w]) echo sl_lRow($ic, $t, 'By you' . ' · ' . sl_ago($at), '', [$w, $yes ? 'delivered' : 'overdue']); ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('clock', 'Nothing decided yet', 'What you approve or refuse is kept here.') ?></section><?php endif; ?>
</div>
<?php if ($d['hidden']): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h(pa_n($d['hidden'], 'money request')) ?> will show again when Finance is switched on.</span></div><?php endif; ?>
<p class="mx-note">You can’t approve anything you asked for yourself.</p>
</main>
