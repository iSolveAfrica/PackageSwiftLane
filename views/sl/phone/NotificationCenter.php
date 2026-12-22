<?php
/**
 * M-NotifCtl: what customers are told, and by which channel (notification_center.php). Same catalogue as Automations
 * (views/sl/data/comms_automations.php). A row opens its text in the Notification studio; switches live in Automations.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$isAdmin = !empty($d['isAdmin']);
$chL = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];
$gIcon = ['statuses' => 'track', 'reminders' => 'clock', 'delivery' => 'truck', 'surveys' => 'star', 'account' => 'user', 'shipments' => 'box', 'payments' => 'dollar', 'pickups' => 'key', 'security' => 'lock'];
$tIcon = function (string $key, string $label, string $gid) use ($gIcon): string {
    foreach (['payment|invoice|balance|bill|money' => 'dollar', 'pickup|code|claim|locker' => 'key', 'arriv|deliver|driver|rider' => 'truck', 'reminder|storage|fee' => 'clock', 'account|welcome|sign' => 'user', 'password|login|one-time' => 'lock', 'survey' => 'star', 'document|customs' => 'file', 'status' => 'track'] as $re => $i) {
        if (preg_match('/' . $re . '/i', $key . ' ' . $label)) return $i;
    }
    return $gIcon[$gid] ?? 'box';
};
$groups = [];
foreach ((array) ($d['catalogue'] ?? []) as $g) {
    $rows = [];
    foreach ($g['triggers'] as $t) {
        if ($t['engine'] === 'custom' || !empty($t['unassigned'])) continue;
        $on = [];
        if ($t['key'] === 'status:*') {
            $n = (int) ($t['summary']['on'] ?? 0);
            $line = $n . ' of ' . (int) ($t['summary']['total'] ?? 0) . ' statuses send a message';
            $isOn = $n > 0;
            $href = $d['statusesUrl'];
        } else {
            foreach ($chL as $c => $l) if (!empty($t['rules'][$c]) && empty($t['missing'][$c]) && in_array($c, (array) $t['channels'], true)) $on[] = $l;
            $isOn = (bool) $on;
            $line = $on ? implode(' · ', $on) : 'No channel is switched on';
            $href = $t['engine'] === 'comms' ? sl_route('NotifyStudio', ['key' => $t['key']]) : sl_route('CommsAutomations') . '#other';
        }
        $rows[] = ['icon' => $tIcon((string) $t['key'], (string) $t['label'], (string) $g['id']), 'label' => $t['label'], 'line' => $line, 'on' => $isOn, 'href' => $href];
    }
    if ($rows) $groups[] = ['id' => 'nc-' . preg_replace('/[^a-z0-9]/', '', strtolower((string) $g['id'])), 'label' => preg_replace('/\s*\(old screens\)$/', '', (string) $g['label']), 'rows' => $rows];
}
$short = fn(string $l) => ['Shipment and package statuses' => 'Statuses'][$l] ?? $l;
$s = cdp_commSettings();
$qs = (string) ($s['quiet_start'] ?? '');
$qe = (string) ($s['quiet_end'] ?? '');
$hr = fn(string $t) => $t !== '' && strtotime($t) ? date(substr($t, 3, 2) === '00' ? 'g a' : 'g:i a', strtotime($t)) : '';
$quiet = $hr($qs) !== '' && $hr($qe) !== '' && $qs !== $qe;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Notification control', '', ['back' => sl_route('CommsHub')], na_more([
    ['icon' => 'bolt', 'label' => 'Automations', 'sub' => 'Switch channels on and off', 'href' => sl_route('CommsAutomations')],
    ['icon' => 'send', 'label' => 'Notification studio', 'sub' => 'Change the words', 'href' => sl_route('NotifyStudio')],
], false)) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_phoneState('alert', 'Messages are not set up yet', 'The message tables could not be created. A developer needs to give the database user the CREATE right once.', [['Communications', sl_route('CommsHub')]], 'warn') ?>
<?php else: ?>
<?php if (empty($d['master'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-pause" aria-hidden="true"></i><span>Automatic messages are paused. Status messages still go out from the shipment screens.</span></div><?php endif; ?>
<div class="mx-seg" role="tablist" aria-label="Kind of message" data-v2-tabs><?php foreach ($groups as $i => $g): ?><button type="button" role="tab" id="<?= h($g['id']) ?>-t" aria-controls="<?= h($g['id']) ?>" aria-selected="<?= $i ? 'false' : 'true' ?>" class="<?= $i ? '' : 'on' ?>"><?= h($short($g['label'])) ?></button><?php endforeach; ?></div>
<div class="mx-sec"><h2>When to tell customers</h2></div>
<?php foreach ($groups as $i => $g): ?>
<section class="mx-card mx-list" id="<?= h($g['id']) ?>" role="tabpanel" aria-labelledby="<?= h($g['id']) ?>-t"<?= $i ? ' hidden' : '' ?>>
<?php foreach ($g['rows'] as $x): ?>
<a class="mx-row" href="<?= h($x['href']) ?>"><span class="mx-li"><i class="ic i-<?= h($x['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['label']) ?></b><small><?= h($x['line']) ?></small></span><span class="mx-rr"><?= sl_pill($x['on'] ? 'On' : 'Off', $x['on'] ? 'delivered' : 'plain') ?></span></a>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
<section class="mx-card mx-list">
<<?= $isAdmin ? 'a class="mx-row" href="' . h($d['settingsUrl']) . '#rules"' : 'div class="mx-row"' ?>><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Quiet hours<?= $quiet ? ' ' . h($hr($qs) . ' – ' . $hr($qe)) : '' ?></b><small>Hold messages that are not urgent</small></span><span class="mx-rr"><?= sl_pill($quiet ? 'On' : 'Off', $quiet ? 'delivered' : 'plain') ?></span></<?= $isAdmin ? 'a' : 'div' ?>>
<a class="mx-row" href="<?= h(sl_route('CommsCustomers')) ?>"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Customers choose their channels</b><small>In their own settings. Open one customer to see or change it.</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<?php endif; ?>
</main>
