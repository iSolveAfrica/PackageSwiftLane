<?php
/** T-DevAlerts: alerts as cards, issues as a board, and what changed. $d = sl_dinfAlertsData(); issues: sl_dplIssuesData(), for those who may open them.
 * Writes: ajax/sl/dev_infra_ajax.php and, in the issue panel, ajax/sl/dev_ajax.php, the same as on the phone. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/helpers/dev_github.php';
require_once CDP_ROOT . '/views/sl/data/dev_deploy.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Alerts';
$slPhone['scripts'][] = 'dataJs/sl/phone/dev.js';
$ajax = (string) $d['ajax'];
$ns = $d['notify'] ?? ['on' => 0, 'builtin' => 0, 'min' => 'warning', 'extra' => []];
$who = array_column($d['recipients'] ?? [], 'name');
$sev = ['critical' => ['High', 'overdue', 'red'], 'warning' => ['Medium', 'pending', ''], 'info' => ['Low', 'plain', '']];
$tab = $d['tab'];
$names = ['open' => 'Active', 'resolved' => 'Resolved', 'all' => 'All'];
$tabs = array_combine(array_keys($names), $d['tabs']);

$is = null;
$changes = [];
$canIssues = sl_ghCan($user, 'issues');
if ($canIssues) {
    $get = $_GET; // the issue list reads the same query names as the alerts
    $_GET = ['tab' => 'issues'];
    $is = sl_dplIssuesData($user, $core);
    $_GET = $get;
    if (empty($is['ready'])) $is = null;
}
if (sl_ghCan($user, 'changelog')) {
    foreach (sl_ghChangelog(['group' => 'release', 'limit' => 60])['groups'] as $g) foreach ($g['sections'] as $type => $items) foreach ($items as $c) {
        $p = sl_ghParseCommit($c['title']);
        $changes[] = ['t' => ($c['scope'] ? ucfirst($c['scope']) . ': ' : '') . ($p['type'] !== 'other' ? $p['subject'] : $c['title']), 's' => ($g['tag'] ?: substr((string) $c['sha'], 0, 7)) . ' · ' . ($c['author'] ?: '—'), 'at' => (string) $c['at'], 'icon' => $type === 'fix' ? 'check' : ($type === 'feat' ? 'spark' : 'git')];
    }
    usort($changes, fn($a, $b) => strcmp($b['at'], $a['at']));
    $changes = array_slice($changes, 0, 12);
}
$cols = [];
if ($is) {
    [$o, $p, $r, $f] = $is['cols'];
    $cols = [['Open', $o['items']], ['In progress', array_merge($p['items'], $r['items'])], ['Fixed', $f['items']]];
}
$openIssues = $is ? count($cols[0][1]) + count($cols[1][1]) : 0;

$cards = array_slice($d['alerts'], 0, 60);
foreach ($cards as $a) { // each alert has its panel
    $b = fn(string $op, string $icon, string $l, string $c) => '<button type="button" class="tbtn ' . $c . '" data-sl-action="' . h($ajax) . '" data-p-op="' . $op . '" data-p-id="' . (int) $a['id'] . '"><i class="ic i-' . $icon . '" aria-hidden="true"></i>' . $l . '</button>';
    $kv = '';
    foreach ([['Status', $a['stLabel']], ['Started', $a['first'] . ', ' . $a['firstAgo']], ['Lasted', $a['dur']], ['Where', $a['svc']], ['Measured', $a['value'] . ($a['value'] !== '' && $a['limit'] ? ', limit ' . $a['limit'] : '')], ['Found by', $a['source']], ['Taken by', preg_replace('/^Acknowledged by /', '', (string) $a['ack'])], ['Told', $a['mail']]] as [$l, $v]) if ((string) $v !== '') $kv .= '<div><small>' . $l . '</small><b>' . h($v) . '</b></div>';
    [$w, $c] = $sev[$a['sev']] ?? ['Low', 'plain'];
    sl_phoneSheet('al' . (int) $a['id'], $a['t'], '<div class="dv-sh"><div class="rowx"><span class="sl-pill ' . ($a['st'] === 'resolved' ? 'delivered">Resolved' : $c . '">' . $w) . '</span></div>' . ($a['detail'] ? '<p>' . h($a['detail']) . '</p>' : '') . '<div class="kv">' . $kv . '</div><div class="dv-bt">'
        . ($canIssues ? '<a class="tbtn" data-tb-pane href="' . h(sl_route('DevIssues', ['new' => 1, 'title' => mb_substr($a['t'], 0, 120), 'page' => mb_substr($a['svc'], 0, 60), 'log' => mb_substr((string) $a['detail'], 0, 300)])) . '"><i class="ic i-bug" aria-hidden="true"></i>Make an issue</a>' : '')
        . ($a['st'] === 'active' ? $b('alert_ack', 'user', 'I am on it', '') : '') . ($a['st'] !== 'resolved' ? $b('alert_resolve', 'check', 'Resolve', 'pri') : $b('alert_reopen', 'refresh', 'Open again', 'pri')) . '</div></div>');
}
$sw = fn(string $id, string $t, string $s, bool $on) => '<div class="rowx"><span class="tx wr"><b>' . $t . '</b><small>' . h($s) . '</small></span><button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . $t . '" data-input="#' . $id . '" data-ph-form="ph-al-notify"></button></div>';
sl_phoneSheet('who', 'Who is told', '<div class="dv-sh"><form id="ph-al-notify" action="' . h($ajax) . '" method="post" hidden><input type="hidden" name="op" value="notify_save"><input type="hidden" name="on" id="ph-al-on" value="' . (int) !empty($ns['on']) . '"><input type="hidden" name="builtin" id="ph-al-builtin" value="' . (int) !empty($ns['builtin']) . '"><input type="hidden" name="min" value="' . h((string) $ns['min']) . '"><input type="hidden" name="extra" value="' . h(implode(', ', (array) $ns['extra'])) . '"></form>'
    . $sw('ph-al-on', 'Send alerts by email', $who ? implode(', ', $who) : 'Nobody has an email address yet', !empty($ns['on'])) . $sw('ph-al-builtin', 'Include the built-in checks', 'Website, database, email and WhatsApp', !empty($ns['builtin']))
    . '<div class="kv"><div><small>From</small><b>' . (['critical' => 'High', 'warning' => 'Medium', 'info' => 'Low'][$ns['min']] ?? h((string) $ns['min'])) . ' and above</b></div>' . ($ns['extra'] ? '<div><small>Also sent to</small><b>' . h(implode(', ', (array) $ns['extra'])) . '</b></div>' : '') . '</div></div>');
$more = [['icon' => 'refresh', 'label' => 'Check everything now', 'attrs' => 'data-sl-action="' . h($ajax) . '" data-p-op="evaluate"'], ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('Notifications')]];
if ($canIssues || $changes) $more[] = ['icon' => 'bug', 'label' => 'Issues and change log', 'href' => sl_route('DevIssues')];
?>
<?= sl_tabletTop('Alerts and issues', (int) $d['openN'] . ((int) $d['openN'] === 1 ? ' alert' : ' alerts') . ' active' . ($is ? ' · ' . $openIssues . ($openIssues === 1 ? ' issue' : ' issues') . ' open' : ''), sl_phoneMore($more) . '<button class="tbtn" type="button" data-sheet="who" aria-haspopup="dialog"><i class="ic i-bell" aria-hidden="true"></i>Who is told</button>' . ($is ? '<a class="tbtn pri" data-tb-pane href="' . h(sl_route('DevIssues', ['new' => 1])) . '"><i class="ic i-plus" aria-hidden="true"></i>Report issue</a>' : '')) ?>
<main class="tc fit" data-dv-refresh<?= !empty($d['sel']) ? ' data-dv-open="al' . (int) $d['sel']['id'] . '"' : '' ?>>
<section class="dv-al<?= count($cards) > 3 ? ' many' : '' ?>" data-tb-part="alerts" aria-label="Alerts"><nav class="chips" aria-label="Which alerts"><?php foreach ($tabs as $k => $t): ?><a data-tb-swap href="<?= h(sl_url(['tab' => $k, 'alert' => null])) ?>"<?= $k === $tab ? ' class="on" aria-current="true"' : '' ?>><?= $names[$k] ?> <em><?= (int) $t['n'] ?></em></a><?php endforeach; ?></nav>
<div class="al-r"><?php foreach ($cards as $a): [$w, $c, $g] = $sev[$a['sev']] ?? ['Low', 'plain', '']; $done = $a['st'] === 'resolved'; $hot = !$done && $a['sev'] === 'critical'; ?><article class="pn<?= $hot ? ' hot' : '' ?>"><div class="rowx"><span class="gi <?= $done ? 'green' : $g ?>"><i class="ic i-<?= $done ? 'check' : 'alert' ?>" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($a['t']) ?></b></span><span class="sl-pill <?= $done ? 'delivered' : $c ?>"><?= $done ? 'Resolved' : $w ?></span></div><small><?= h($a['svc'] . ' · ' . ($done ? 'lasted ' . $a['dur'] : $a['firstAgo']) . ($a['st'] === 'acknowledged' ? ' · someone is on it' : '')) ?></small><div class="rowx"><?php if ($a['st'] === 'active'): ?><button type="button" class="tbtn" data-sl-action="<?= h($ajax) ?>" data-p-op="alert_ack" data-p-id="<?= (int) $a['id'] ?>">I am on it</button><?php endif; ?><button type="button" class="tbtn<?= $hot ? ' red' : '' ?>" data-sheet="al<?= (int) $a['id'] ?>" aria-haspopup="dialog" aria-label="Open <?= h($a['t']) ?>">Open</button></div></article><?php endforeach; ?>
<?php if (!$cards): ?><div class="pn al-0"><span class="gi green"><i class="ic i-check" aria-hidden="true"></i></span><b><?= $tab === 'open' ? 'No active alert' : 'No alert here' ?></b></div><?php endif; ?></div>
<?php if (count($d['alerts']) > count($cards)): ?><small class="al-n">Newest <?= count($cards) ?> shown</small><?php endif; ?></section>
<?php if ($is || $changes): ?><div class="dv-bd<?= $is ? '' : ' one' ?>" data-tb-part="board">
<?php foreach ($cols as [$t, $rows]): ?><section class="pn" aria-label="<?= h($t) ?>"><div class="ph"><h2><?= h($t) ?></h2><small><?= count($rows) ?></small></div><div class="in1" data-tb-scroll="<?= h($t) ?>">
<?php foreach ($rows as $i): [$w, $c] = $t === 'Fixed' ? ['Fixed', 'delivered'] : (['P1' => ['High', 'overdue'], 'P2' => ['Medium', 'pending']][$i['pri']] ?? ['Low', 'plain']); ?><a class="is" data-tb-pane href="<?= h(sl_route('DevIssues', ['id' => $i['rid']])) ?>" aria-label="<?= h($i['id'] . ' ' . $i['t']) ?>"><span class="rowx"><small class="mono"><?= h($i['id']) ?></small><span class="sl-pill push <?= $c ?>"><?= $w ?></span></span><b><?= h($i['t']) ?></b><small><?= h($i['who'] . ' · ' . strtolower($i['st'] === 'In review' ? 'in review' : $i['type']) . ' · ' . $i['age']) ?></small></a><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-<?= $t === 'Open' ? 'check' : 'bug' ?>" aria-hidden="true"></i><span>No issue here</span></div><?php endif; ?></div></section><?php endforeach; ?>
<section class="pn cl" aria-label="Change log"><div class="ph"><h2>Change log</h2><?php if (sl_phDevCan('deployments')): ?><a class="lk" href="<?= h(sl_route('DevDeployments')) ?>">Releases</a><?php endif; ?></div><div class="in1" data-tb-scroll="log"><?php if ($changes): ?><div class="stp"><?php foreach ($changes as $k => $c): ?><div class="<?= $k ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-<?= $c['icon'] ?>" aria-hidden="true"></i></i><div><b><?= h($c['t']) ?></b><small><?= h($c['s']) ?></small></div><small><?= h($c['at'] !== '' ? sl_date($c['at'], 'j M') : '') ?></small></div><?php endforeach; ?></div><?php else: ?><div class="none"><i class="ic i-git" aria-hidden="true"></i><span>No change recorded yet</span></div><?php endif; ?></div></section>
</div><?php endif; ?>
</main>
