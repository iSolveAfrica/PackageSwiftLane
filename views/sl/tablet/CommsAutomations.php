<?php
/**
 * T-Automatic (comms_automations.php): everything that sends a message by itself, one beside the list with its channels, its text and its last sends.
 * $d = views/sl/data/comms_automations.php sl_commsAutomationsData(); ?key= the open one, ?ch= its channel, ?show= the group.
 */
include __DIR__ . '/_care.php';
include __DIR__ . '/_care_msg.php';
$can = !empty($d['canEdit']);
$admin = !empty($d['isAdmin']);
$chs = ['whatsapp', 'sms', 'email'];
$sends = function (array $t): bool {
    if ($t['key'] === 'status:*') return (int) ($t['summary']['on'] ?? 0) > 0;
    foreach ((array) $t['rules'] as $c => $v) if ($v && empty($t['missing'][$c])) return true;
    return false;
};
$all = []; $groups = [];
foreach ((array) ($d['catalogue'] ?? []) as $g) foreach ($g['triggers'] as $t) if ($t['engine'] !== 'custom') { $t['group'] = $g['id']; $t['sends'] = empty($t['unassigned']) && $sends($t); $all[] = $t; $groups[$g['id']] = [$g['label'], ($groups[$g['id']][1] ?? 0) + 1]; }
$onN = count(array_filter($all, fn($t) => $t['sends']));
$sent = array_sum(array_column($all, 'sent'));
$show = (string) ($_GET['show'] ?? 'all');
if ($show !== 'on' && !isset($groups[$show])) $show = 'all';
$list = array_values(array_filter($all, fn($t) => $show === 'all' || ($show === 'on' ? $t['sends'] : $t['group'] === $show)));
$key = (string) ($_GET['key'] ?? ($d['edit'] ?: ($list[0]['key'] ?? '')));
$open = null;
foreach ($all as $t) if ($t['key'] === $key) $open = $t;
$swAll = '<label class="ca-all2">All automatic<button type="button" class="sw' . (!empty($d['master']) ? ' on' : '') . '" role="switch" aria-checked="' . (!empty($d['master']) ? 'true' : 'false') . '" aria-label="All automatic messages" ' . ($admin ? 'data-ca-save="ajax/comms/automation_ajax.php" data-p-action="master" data-ca-again' : 'disabled') . '></button></label>';
ca_msgMore('CommsAutomations', sl_phoneMayOpen(sl_route('Automations')) ? [['icon' => 'layers', 'label' => 'All automations', 'sub' => 'Rules that do more than send', 'href' => sl_route('Automations')]] : []);
$chip = [['all', 'All', count($all)], ['on', 'On', $onN]];
foreach ($groups as $id => [$l, $n]) $chip[] = [$id, $l, $n];
?>
<?= sl_tabletTop('Automatic', sl_num($sent) . ' message' . ((int) $sent === 1 ? '' : 's') . ' this month', '<span data-tb-part="master">' . $swAll . '</span>' . sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><?php if (!$all): ?><section class="pn"><?= ca_none('bolt', 'Automatic messages are not set up here') ?></section></main><?php return; endif; ?>
<div class="sp3"><section class="pn tl" data-tb-part="list" aria-label="What sends a message"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a message" placeholder="Find a message" autocomplete="off" data-ca-filter></label><?= ca_chips($chip, 'show', $show, 'Which messages', ['key', 'ch'], 'all') ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($list as $t): $on = $t['key'] === $key; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap data-ca-row href="<?= h(sl_url(['key' => $t['key'], 'ch' => null, 'edit' => null])) ?>"><span class="tx"><b><?= h($t['label']) ?></b><small><?= h($t['desc']) ?></small></span><span class="rt"><?= !empty($t['unassigned']) ? '<span class="sl-pill plain">Old</span>' : (!empty($t['locked']) ? '<span class="sl-pill plain">Always on</span>' : '<span class="sl-pill ' . ($t['sends'] ? 'delivered">On' : 'plain">Off') . '</span>') ?><span><?= (int) $t['sent'] ? sl_num((int) $t['sent']) : '' ?></span></span></a><?php endforeach; ?></div></section>
<?php if (!$open): ?><section class="pn clip" data-tb-part="detail"><?= ca_none('bolt', 'No message chosen') ?></section><section class="pn hid" data-tb-part="side"></section></div></main><?php return; endif;
$legacy = strpos($key, 'legacy:') === 0;
$isStatus = $key === 'status:*';
$has = array_values(array_filter($chs, fn($c) => in_array($c, (array) $open['channels'], true) || (!empty($open['unassigned']) && isset($open['templates'][$c]))));
$ch = in_array($_GET['ch'] ?? '', $has, true) ? $_GET['ch'] : ($has[0] ?? 'whatsapp');
$text = null;
if ($open['editable'] && $has) {
    $web = sl_url(['view' => 'web', 'edit' => $key, 'key' => null, 'show' => null]);
    if ($legacy) {
        $tp = sl_caLegacyTemplates(substr($key, 7))[$ch] ?? [];
        $pick = null;
        foreach ($tp as $r) if ((int) $r['id'] === (int) ($_GET['tpl'] ?? 0)) $pick = $r;
        $pick = $pick ?? ($tp[0] ?? null);
        if ($pick) $text = ['key' => $key, 'ch' => $ch, 'label' => $open['label'], 'body' => $pick['body'], 'subject' => $pick['subject'], 'vars' => array_values((array) $open['tags']), 'own' => false, 'on' => true, 'legacy' => [$pick['table'], $pick['id']], 'web' => $web];
    } elseif (!$isStatus) {
        $v = sl_caTemplateValues($key, 'en');
        $text = ['key' => $key, 'ch' => $ch, 'label' => $open['label'], 'body' => $ch === 'email' ? (string) (cdp_commTriggerTemplate($key, 'email', 'en')['body'] ?? '') : (string) ($v['values'][$ch]['body'] ?? ''), 'subject' => (string) ($v['values']['email']['subject'] ?? ''), 'vars' => array_keys((array) ($v['tags'][$ch] ?? [])), 'own' => ($v['sources'][$ch] ?? '') === 'saved', 'on' => true, 'web' => $web];
    }
}
$src = $isStatus ? 'comms_status_' : ($legacy ? substr($key, 7) : cdp_commTriggerSource($key));
$log = sl_tableExists('cdb_message_log') && empty($open['unassigned']);
$where = $isStatus ? 'LEFT(source, 13) = :s' : 'source = :s';
$last = $log ? sl_rows("SELECT id, recipient_name, recipient_to, status, channel, entity_label, created_at FROM cdb_message_log WHERE $where ORDER BY id DESC LIMIT 8", [':s' => $src]) : [];
$spark = $log && $last ? array_values(sl_ca_days("SELECT DATE(created_at) d, COUNT(*) n FROM cdb_message_log WHERE $where AND created_at >= :from AND status <> 'skipped' GROUP BY d", [':s' => $src])) : [];
/** The last twelve days of a count by day. */
function sl_ca_days(string $sql, array $bind): array
{
    $o = [];
    for ($i = 11; $i >= 0; $i--) $o[date('Y-m-d', strtotime("-$i days"))] = 0;
    foreach (sl_rows($sql, $bind + [':from' => array_key_first($o)]) as $r) $o[$r->d] = (int) $r->n;
    return $o;
}
?>
<section class="pn scr" data-tb-part="detail" aria-label="<?= h($open['label']) ?>"><div class="ca-h" style="border:0;padding-bottom:8px"><?= ca_up() ?><div class="ca-ht"><h2><?= h($open['label']) ?></h2></div><?php if (!empty($open['locked'])): ?><span class="sl-pill plain">Always on</span><?php endif; ?></div><div class="ca-sd" style="gap:0">
<div class="ca-st"><small><i class="ic ic-sm i-bolt" aria-hidden="true"></i>When</small><p><?= h($isStatus ? 'A package or shipment gets a new status' : ($open['desc'] !== '' ? $open['desc'] : $open['label'])) ?></p></div>
<div class="ca-st"><small><i class="ic ic-sm i-send" aria-hidden="true"></i><?= $isStatus ? "Then send" : "Then send by" ?></small>
<?php if ($isStatus): ?><?php foreach (sl_caStatusRows() as $r): $on = array_filter(ca_msgChannels(), fn($c) => !empty($r['cells'][$c]['on']), ARRAY_FILTER_USE_KEY); ?><a class="lr" href="<?= h(sl_route('CommsHub', ['status' => (int) $r['id']])) ?>"><span class="tx"><b><?= h($r['label']) ?></b><small><?= h($on ? implode(', ', array_column($on, 1)) : 'Off') ?></small></span><span class="rt"><?= (int) $r['sent'] ? sl_num((int) $r['sent']) : '' ?></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endforeach; ?>
<?php elseif (!empty($open['unassigned'])): ?><p>Nothing sends these by itself. An older screen may still use one.</p>
<?php else: foreach ($chs as $c): [$ic, $l] = ca_msgChannels()[$c]; $may = in_array($c, (array) $open['channels'], true); ?><div class="lr"><span class="gi<?= $may ? '' : ' plain' ?>"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="tx"><b><?= $l ?></b><small><?= !$may ? 'Not sent this way' : (!empty($open['missing'][$c]) ? 'No text yet' : (!empty($open['builtin'][$c]) ? 'Fixed text' : (!empty($open['rules'][$c]) || !empty($open['locked']) ? 'On' : 'Off'))) ?></small></span><?= $may && empty($open['missing'][$c]) ? ca_msgSwitch($key, $c, !empty($open['rules'][$c]) || !empty($open['locked']), $open['label'], $can && empty($open['locked'])) : '' ?></div><?php endforeach; endif; ?></div>
<?php if ($has && $open['editable']): ?><div class="ca-st"><small><i class="ic ic-sm i-edit" aria-hidden="true"></i>With this text</small><?= count($has) > 1 ? ca_msgTabs($has, $ch) : '' ?>
<?php if ($legacy && count($tp ?? []) > 1): ?><select class="ca-sel" data-tb-goto aria-label="Which text"><?php foreach ($tp as $r): ?><option value="<?= h(sl_url(['tpl' => $r['id']])) ?>"<?= $pick === $r ? ' selected' : '' ?>><?= h($r['name'] !== '' ? $r['name'] : 'Text ' . $r['id']) ?></option><?php endforeach; ?></select><?php endif; ?>
<?= $text ? ca_msgText($text, $can) : '<p>This text is part of the screen that sends it</p>' ?></div>
<?php elseif ($open['link'] !== '' && !$isStatus && ($u = ca_open((string) $open['link']))): ?><a class="tbtn wide" href="<?= h($u) ?>">Open its screen</a><?php endif; ?></div></section>
<section class="pn scr" data-tb-part="side" aria-label="Last sends"><div class="ph in"><h2>Last sends</h2><?php if (!$isStatus && $last): ?><a class="lk" href="<?= h(sl_route('CommsOutbox', ['source' => $src])) ?>">Outbox</a><?php endif; ?></div><div class="ca-sd" style="gap:6px"><?php if ($last): ?><div class="rowx" style="align-items:flex-end;gap:16px"><div><b class="ca-big"><?= sl_num((int) $open['sent']) ?></b><small class="ca-to">this month</small></div><div style="flex:1;min-width:0;height:48px;display:flex;align-items:flex-end"><?= array_sum($spark) ? sl_tabletSpark($spark) : '' ?></div></div>
<?php foreach ($last as $r): ?><a class="lr" href="<?= h(sl_route('CommsOutbox', ['open' => 'log-' . (int) $r->id])) ?>"><span class="tx"><b><?= h($r->recipient_name ?: $r->recipient_to) ?></b><small><?= h(implode(', ', array_filter([(string) $r->entity_label, str_replace(' ago', '', sl_ago($r->created_at))]))) ?></small></span><span class="sl-pill <?= ['sent' => 'delivered', 'failed' => 'overdue'][$r->status] ?? 'plain' ?>"><?= ['sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Not sent'][$r->status] ?? h(ucfirst($r->status)) ?></span></a><?php endforeach; ?>
<?php else: echo ca_none('clock', !empty($open['unassigned']) ? 'Not counted here' : 'Nothing sent yet'); endif; ?></div></section></div></main>
