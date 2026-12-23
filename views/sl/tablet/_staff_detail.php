<?php
/**
 * One staff member on a tablet: heading and tabs. Used beside the staff list (StaffRoles.php) and on the person's own page (StaffProfile.php).
 * $p = sl_staffProfileData() (already limited to what this viewer may see), $ptab = open tab, $puser = true when the pane is beside a list.
 */
require_once CDP_ROOT . '/helpers/sl_people.php';
$self = !empty($p['self']);
$emp = array_column((array) $p['empInfo'], 'v', 'l');
$editUrl = $p['isDriver'] ? 'drivers_edit.php' : 'users_edit.php'; // the edit pages have their own rules, the same as on the phone
$mayEdit = $p['isDriver'] ? $user->cdp_hasPermission('drivers_edit') && ($self || $user->cdp_is_Admin()) : ($self || ($user->cdp_hasPermission('edit_user') && $user->cdp_is_Admin()));
$editUrl = $mayEdit && $p['canEdit'] ? $editUrl . '?user=' . (int) $p['id'] : ($self ? 'my_photo.php' : '');
$tel = $p['phone'] !== '' ? preg_replace('/[^0-9+]/', '', (string) $p['phone']) : '';
$kpi = array_column((array) $p['kpis'], null, 'l');
$att = (array) $p['attSum'];
$perm = $p['canAccess'] ? 'permission_catalogue.php?user=' . (int) $p['id'] : '';
$logUrl = $p['hasLog'] && $user->cdp_hasPermission('view_activity_logs') ? 'activity_logs.php?user=' . (int) $p['id'] : '';
$dash = fn($v) => in_array(trim((string) $v), ['', '—'], true) ? '' : (string) $v;
$num = fn($x) => rtrim(rtrim(number_format((float) $x, 1), '0'), '.');
$sec = fn(string $t, string $body, array $link = []) => $body === '' ? '' : '<div><div class="ph"><h2>' . h($t) . '</h2>' . ($link && $link[1] !== '' ? '<a class="lk" href="' . h($link[1]) . '" ' . ($link[2] ?? '') . '>' . h($link[0]) . '</a>' : '') . '</div>' . $body . '</div>';
$list = fn(array $rows) => $rows ? '<div class="mg-flat">' . implode('', $rows) . '</div>' : '';
$at = fn(string $t) => '<span class="rt">' . h($t) . '</span>';
$act = fn(array $r) => mg_row(['create' => 'plus', 'update' => 'edit', 'delete' => 'trash'][$r['verb']] ?? 'activity', $r['text'], trim($r['mod'] . ($r['ref'] !== '' ? ' · ' . $r['ref'] : '')), ['tone' => 'plain', 'right' => $at(str_replace(' ago', '', $r['ago']))]);
// what a change ended in; numbers of branches and departments say nothing to people
$now = fn(string $c): string => ucfirst(implode(', ', array_filter(array_map('trim', preg_split('/,(?!\d{3})/', preg_replace('/^.*→/su', '', $c))), fn($v) => $v !== '—' && !preg_match('/ id( \d*)?$/', $v))));
$docs = array_map(fn($x) => mg_row(stripos($x['type'], 'card') !== false || stripos($x['type'], 'photo') !== false ? 'image' : 'file', $x['title'], $x['type'], ['tone' => 'plain', 'right' => in_array($x['state'], ['Valid', 'No expiry'], true) ? $at($x['state'] === 'No expiry' ? 'No end date' : 'Until ' . $x['exp']) : '<span class="sl-pill ' . h($x['cls']) . '">' . h($x['state']) . '</span>']), (array) $p['docs']);
$modIn = fn(array $m) => '<div><div class="mg-line" style="border:0;padding:8px 0 6px"><span>' . h(sl_permModuleInfo($m['n'])[0]) . '</span><b>' . (int) $m['on'] . ' of ' . (int) $m['all'] . '</b></div><div class="bar"><i class="' . ($m['on'] === $m['all'] ? 'g1' : '') . '" style="width:' . sl_pct($m['on'], $m['all']) . '%"></i></div></div>';
$removed = array_column(array_filter((array) $p['overrides'], fn($o) => !$o['on']), 'name');
$added = array_column(array_filter((array) $p['overrides'], fn($o) => $o['on']), 'name');
$last = $p['logins'][0] ?? null;

$job = ['Employee no.', 'Job title', 'Department', 'Branch / office', 'Line manager', 'Contract', 'Hired', 'Contract ends', 'Work location'];
$own = array_diff(array_keys($emp), $job);
$left30 = array_filter([
    ['Days in the office', (string) (int) ($att['days'] ?? 0), 'Checked in'], ['Late', (string) (int) ($att['late'] ?? 0), 'After the start time'],
    isset($kpi['Active time']) ? ['Active', (string) $kpi['Active time']['v'], (string) $kpi['Active time']['s']] : null,
    $p['leave'] ? [$p['leave'][0]['name'] . ' left', $num($p['leave'][0]['balance']) . ' days', 'Of ' . $num($p['leave'][0]['entitlement'] + $p['leave'][0]['adjustments'])] : null,
]);
$tabs = [];
$tabs['overview'] = ['Overview', '<div class="mg-c">'
    . $sec('Contact', mg_kv([['Phone', $p['phone'], $tel !== '' ? '<a href="tel:' . h($tel) . '">' . h($p['phone']) . '</a>' : h('Not given')], ['Email', $p['email'], $p['email'] ? '<a href="mailto:' . h($p['email']) . '" style="overflow-wrap:anywhere">' . h($p['email']) . '</a>' : null], ['Office', $dash($p['branch'])], ['Ghana Card', $emp['Ghana Card'] ?? '']], 'c1'))
    . $sec('Job', mg_kv([['Number', $dash($p['empNo'])], ['Job', $dash($p['title']) ?: $p['role']], ['Since', $emp['Hired'] ?? $dash($p['joined'])], ['Line manager', $emp['Line manager'] ?? ''], ['Contract', trim(($emp['Contract'] ?? '') . (($emp['Contract ends'] ?? '') !== '' ? ', ends ' . $emp['Contract ends'] : ''))]], 'c1'))
    . $sec('Lately', $p['recent'] ? $list(array_map($act, array_slice($p['recent'], 0, 4))) : mg_none('activity', 'Nothing in the last 30 days'), ['All', $logUrl, 'data-tb-pane'])
    . $sec('Last 30 days', '<div class="mg-flat">' . implode('', array_map(fn($r) => '<div class="lr still"><span class="tx"><b>' . h($r[0]) . '</b><small>' . h($r[2]) . '</small></span><span class="rt"><b>' . h($r[1]) . '</b></span></div>', $left30)) . '</div>', ['Attendance', sl_route('Attendance') . ($self ? '?view=me' : '?view=daily&staff=' . (int) $p['id']), 'data-tb-pane'])
    . '</div>'];
$tabs['work'] = ['Work', '<div class="mg-kp">' . implode('', array_map(fn($k) => sl_tabletTile([substr($k['i'], 2), $k['l'], (string) $k['v'], 'note' => (string) $k['s']], true), array_slice((array) $p['kpis'], 0, 6))) . '</div><div class="mg-c">'
    . $sec('What stands out', $list(array_map(fn($i) => mg_row(substr($i['i'], 2), $i['t'], $i['d'], ['tone' => 'plain', 'wrap' => 1]), (array) $p['ins'])))
    . $sec('What they work on', $p['mods'] ? sl_phoneSquareRows(array_map(fn($m) => [$m['n'], $m['c'], '', 1], array_slice($p['mods'], 0, 6))) : '')
    . $sec('Reviews', $list(array_map(fn($a) => mg_row('star', $a['cycle'], $a['rating'], ['tone' => 'plain', 'right' => $at($a['score'] !== null ? (string) $a['score'] : $a['status'])]), (array) $p['appraisals'])))
    . $sec('Training', $list(array_map(fn($t) => mg_row('book', $t['title'], trim($t['when'] . ($t['cert'] !== '' ? ' · certificate to ' . $t['cert'] : '')), ['tone' => 'plain', 'pill' => [$t['status'], 'plain']]), (array) $p['training'])))
    . '</div>'];
$days = '';
foreach ((array) $p['att'] as $a) $days .= '<tr><td>' . h($a['date']) . '</td><td>' . h($a['branch']) . '</td><td class="n">' . h($dash($a['in']) ?: 'None') . '</td><td class="n">' . h($dash($a['out']) ?: 'None') . '</td><td class="n">' . h($dash($a['mins']) ?: '') . '</td><td>' . ($a['late'] ? '<span class="sl-pill pending">Late</span>' : '<span class="sl-pill delivered">On time</span>') . '</td></tr>';
if ($days . implode('', array_column((array) $p['leave'], 'name')) !== '' || $p['leaveReq']) $tabs['time'] = ['Time', '<div class="mg-c">'
    . $sec('Leave', implode('', array_map(function ($l) use ($num) { $of = (float) ($l['entitlement'] + $l['adjustments']); return '<div class="mg-line" style="border:0;padding:8px 0 6px"><span>' . h($l['name']) . '</span><b>' . h($num($l['balance']) . ' of ' . $num($of) . ' days left') . '</b></div><div class="bar"><i style="width:' . ($of > 0 ? max(0, min(100, (int) round($l['balance'] / $of * 100))) : 0) . '%"></i></div>'; }, (array) $p['leave'])))
    . $sec('Leave asked for', $list(array_map(fn($r) => mg_row('calendar', $r['type'] . ', ' . $r['days'] . ' day' . ($r['days'] === '1' ? '' : 's'), $r['when'], ['tone' => 'plain', 'pill' => [$r['status'], $r['cls']]]), (array) $p['leaveReq'])))
    . '</div>' . ($days !== '' ? $sec('Days', '<div class="mg-x"><table class="tbl"><thead><tr><th>Day</th><th>Office</th><th class="n">In</th><th class="n">Out</th><th class="n">Time</th><th>State</th></tr></thead><tbody>' . $days . '</tbody></table></div>') : '')];
if ($p['paySee'] && ($p['slips'] || $p['loans'] || $p['salary'])) $tabs['pay'] = ['Pay', '<div class="mg-c">'
    . $sec('Payslips', $list(array_map(fn($s) => mg_row('receipt', sl_date($s['period'] . '-01', 'F Y'), 'Gross ' . $s['gross'], ['href' => 'ajax/hrm/hrm_ajax.php?action=payslip_pdf&id=' . (int) $s['id'], 'attrs' => 'target="_blank" rel="noopener"', 'right' => '<span class="rt"><b>' . h($s['net']) . '</b>' . h($s['run'] === 'Locked' ? $s['paid'] : $s['run']) . '</span>']), (array) $p['slips'])), ['Payroll', $self ? 'my_hr.php' : (mg_may('hrm.php') !== '' ? 'hrm.php?view=payroll' : '')])
    . $sec('How they are paid', mg_kv(array_merge($p['salary'] ? [['Type', $p['salary']['type']], ['Basic', $dash($p['salary']['basic'])], ['By the hour', $dash($p['salary']['hourly'])], ['By the day', $dash($p['salary']['daily'])]] : [], [['Paid by', $emp['Pay'] ?? ''], ['Bank', $emp['Bank'] ?? ''], ['Mobile money', $emp['Mobile money'] ?? '']]), 'c1'))
    . $sec('Loans and advances', $list(array_map(fn($l) => mg_row('dollar', $l->kind === 'advance' ? 'Salary advance' : 'Staff loan', ucfirst((string) $l->status), ['tone' => 'plain', 'right' => '<span class="rt"><b>' . h(hr_money((int) ($l->status === 'pending' ? $l->principal : ($l->status === 'settled' ? 0 : $l->balance)))) . '</b></span>']), (array) $p['loans'])))
    . '</div>'];
if ($p['hrSee'] || $p['cases']) $tabs['papers'] = ['Papers', '<div class="mg-c">'
    . $sec('Documents', $list($docs) ?: mg_none('file', 'No documents on file'), ['Open in HR', $p['canHr'] && empty($inHr) ? 'hrm.php?view=employees&sel=' . (int) $p['id'] : ''])
    . $sec('More details', mg_kv(array_map(fn($k) => [$k, $emp[$k]], array_values(array_diff($own, ['Pay', 'Bank', 'Mobile money', 'Ghana Card']))), 'c1'))
    . $sec('History', $list(array_map(fn($x) => mg_row('activity', $x['kind'], trim($now($x['change']) . ($x['note'] !== '' ? ' · ' . $x['note'] : ''), ' ·'), ['tone' => 'plain', 'wrap' => 1, 'right' => $at($x['when'])]), (array) $p['history'])))
    . $sec('Cases', $list(array_map(fn($c) => mg_row('flag', $c['title'], $c['kind'] . ' · ' . $c['sev'] . ' · ' . $c['when'], ['tone' => 'plain', 'pill' => [$c['status'], 'plain']]), (array) $p['cases'])))
    . '</div>'];
$tabs['access'] = ['Access', '<div class="mg-c">'
    . $sec('What they may do', mg_kv([['Role', $p['role']], ['Allowed', $p['wild'] ? 'All ' . sl_num($p['permTotal']) . ' actions' : sl_num($p['permCount']) . ' of ' . sl_num($p['permTotal']) . ' actions'], ['Money', $p['money'] ? 'Can see amounts' : 'Amounts are hidden'], ['Added for ' . $p['first'], implode(', ', array_slice($added, 0, 6))], ['Taken away', implode(', ', array_slice($removed, 0, 6))]], 'c1'), ['Change', $perm, 'data-tb-pane'])
    . $sec('Sign-ins', mg_kv([['Last', $p['lastLogin'] . ($last && $last['ip'] ? ' · ' . strtolower($last['dev']) . ' · ' . $last['ip'] : '')], ['Password changed', $p['pwChanged']], ['Remembered devices', (string) (int) $p['devices']]], 'c1') . $list(array_map(fn($l) => mg_row($l['ok'] ? 'lock' : 'alert', $l['ok'] ? 'Signed in' : 'Wrong password', $l['dev'] . ($l['ip'] ? ' · ' . $l['ip'] : ''), ['tone' => $l['ok'] ? 'plain' : 'red', 'right' => $at($l['at'])]), array_slice((array) $p['logins'], 0, 6))))
    . '</div>' . $sec('Parts of the app', '<div class="mg-c">' . implode('', array_map($modIn, array_values(array_filter((array) $p['byModule'], fn($m) => $m['all'])))) . '</div>')];
if ($p['recent']) $tabs['did'] = ['Activity', $list(array_map($act, array_slice($p['recent'], 0, 30)))];
$ptab = isset($tabs[$ptab]) ? $ptab : (['performance' => 'work', 'attendance' => 'time', 'records' => 'papers', 'activity' => 'did'][$ptab] ?? 'overview');
if (!isset($tabs[$ptab])) $ptab = 'overview';
?>
<div class="mg-h"><?= $puser ? mg_up() : '' ?><span class="av lg" aria-hidden="true"><?= h($p['ini']) ?><?= $p['online'] ? '<i class="dot"></i>' : '' ?></span><div><h2><?= h($p['name']) ?></h2><small><?= h(implode(' · ', array_filter([$dash($p['title']) ?: $p['role'], $dash($p['branch']), $p['seen']]))) ?></small></div>
<?php if ($p['status'][0] !== 'Active'): ?><span class="sl-pill <?= h($p['status'][1]) ?>"><?= h($p['status'][0]) ?></span><?php endif; ?>
<?php if ($tel !== '' && !$self) echo '<span class="mg-tel">' . sl_tabletIcon('phone', 'Call', 'tel:' . $tel) . '</span>' . sl_tabletIcon('whatsapp', 'WhatsApp', 'https://wa.me/' . ltrim($tel, '+'), 'target="_blank" rel="noopener"'); ?>
<?php if ($editUrl !== '') echo sl_tabletIcon('edit', $mayEdit ? 'Edit account' : 'Photo and name', $editUrl, 'data-tb-pane'); ?></div>
<div class="chips mg-tabs" data-tb-tabs role="group" aria-label="About <?= h($p['name']) ?>"><?php foreach ($tabs as $k => $t): ?><button type="button" aria-controls="sp-<?= $k ?>" aria-pressed="<?= $k === $ptab ? 'true' : 'false' ?>"<?= $k === $ptab ? ' class="on"' : '' ?>><?= h($t[0]) ?></button><?php endforeach; ?></div>
<div class="mg-body"><?php foreach ($tabs as $k => $t): ?><div id="sp-<?= $k ?>" class="mg-pane"<?= $k === $ptab ? '' : ' hidden' ?>><?= $t[1] ?></div><?php endforeach; ?></div>
