<?php
/** M-IsoReady: ISO/IEC 27001 readiness on a phone (iso_readiness.php). The Shield's policy register (helpers/dev_shield.php): readiness, never a claim of certification unless an administrator recorded one. ?control=5.30 shows one control. Writes: ajax/sl/dev_shield_ajax.php (section "Shield: edit compliance"; prices "Billing & pricing"). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$A = 'ajax/sl/dev_shield_ajax.php';
$edit = $d['can']['compliance'] && !$d['demo'];
$bill = $d['can']['billing'] && !$d['demo'];
$k = $d['counts'];
$m = $d['policy']['meta'];
$annex = $d['annex'];
$owners = function (int $sel = 0) use ($d): string {
    $o = '<option value="0">Nobody yet</option>';
    foreach ($d['admins'] as $a) $o .= '<option value="' . (int) $a['id'] . '"' . ($a['id'] === $sel ? ' selected' : '') . '>' . h($a['n']) . '</option>';
    return $o;
};
$evRow = function (array $e, string $id) use ($A, $edit): string {
    $href = $e['url'] !== '' && preg_match('#^https://#i', $e['url']) ? $e['url'] : ($e['file'] !== '' ? $A . '?op=file&id=' . (int) $e['id'] : '');
    $tag = $href !== '' ? 'a' : 'div';
    return '<div class="mx-row"><' . $tag . ' class="v2-ra"' . ($href !== '' ? ' href="' . h($href) . '"' . ($e['url'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : ' download') : '') . '><span class="mx-li"><i class="ic i-' . ($e['url'] !== '' ? 'link' : 'file') . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($e['t']) . '</b><small>' . h('A.' . $id . ', ' . $e['by'] . ', ' . $e['date']) . '</small></span></' . $tag . '>'
        . ($edit ? '<button type="button" class="v2-pin" data-sheet="ev' . (int) $e['id'] . '" aria-haspopup="dialog" aria-label="' . h('Remove ' . $e['t']) . '"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button>' : '') . '</div>';
};
$evDrop = function (array $e) use ($A): void {
    sl_phoneSheet('ev' . (int) $e['id'], 'Remove this evidence?', '<div class="v2-shb ndp"><p class="mx-note">' . h($e['t']) . ' leaves the register. The record of who added and removed it stays in the audit trail.</p><button type="button" class="mx-btn bad" data-sl-action="' . $A . '" data-p-op="evidence_delete" data-p-id="' . (int) $e['id'] . '" data-sl-reload>Remove</button></div>');
};
$evForm = function (string $one = '') use ($A, $annex): string {
    $o = '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="evidence_add"><input type="hidden" name="fw" value="iso">';
    if ($one !== '') $o .= '<input type="hidden" name="id" value="' . h($one) . '">';
    else {
        $o .= '<label class="mx-f"><small>Control</small><select class="mx-in" name="id" required><option value="">Choose a control</option>';
        foreach ($annex as $id => $a) $o .= '<option value="' . h((string) $id) . '">' . h('A.' . $id . ' ' . $a['t']) . '</option>';
        $o .= '</select></label>';
    }
    return $o . '<label class="mx-f"><small>What it is</small><input class="mx-in" name="title" maxlength="190" required></label><label class="mx-f"><small>Secure link (https)</small><input class="mx-in" type="url" name="url" maxlength="1000" inputmode="url" placeholder="https://"></label><label class="mx-f"><small>Or a file, up to 10 MB</small><input class="mx-in" type="file" name="file" accept=".' . h(implode(',.', SL_SHIELD_UPLOAD_EXT)) . '"></label><label class="mx-f"><small>Note (optional)</small><input class="mx-in" name="note" maxlength="500"></label><button type="submit" class="mx-btn">Save evidence</button></form></div>';
};
$ctlRow = function (string $id) use ($annex, $d): string {
    $c = $d['controls'][$id] ?? null;
    [$word, $cls] = sl_phdIsoState($c);
    $n = count($d['evidence'][$id] ?? []);
    $sub = $c && $c['notes'] !== '' ? mb_strimwidth($c['notes'], 0, 80, '…') : ($n ? $n . ($n === 1 ? ' piece of evidence' : ' pieces of evidence') : 'No evidence yet');
    return '<a class="mx-row" href="iso_readiness.php?control=' . h(rawurlencode($id)) . '" data-mx-menu-item><span class="mx-li"><i class="ic i-' . ($cls === 'delivered' ? 'check' : ($cls === 'overdue' ? 'alert' : 'file')) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h('A.' . $id . ' ' . $annex[$id]['t']) . '</b><small>' . h($sub) . '</small></span><span class="mx-rr"><span class="sl-pill ' . $cls . '">' . h($word) . '</span></span></a>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?php if ($d['one'] !== ''): $id = $d['one']; $a = $annex[$id]; $c = $d['controls'][$id] ?? null; [$word, $cls] = sl_phdIsoState($c); $sigs = array_filter(explode(',', (string) $a['sig'])); $led = $d['ledger'][$id] ?? null; $iss = array_values(array_filter($d['issues'], fn($i) => $i['ctl'] === $id)); ?>
<?= sl_phoneTop('A.' . $id, 'ISO readiness', ['back' => 'iso_readiness.php'], sl_phDevMore('Open the full Shield')) ?>
<main class="mx-body ndp">
<section class="mx-card mx-intro"><b><?= h($a['t']) ?></b><p><?= h($a['how'] !== '' ? $a['how'] : 'How this platform meets the control is not written down yet.') ?></p></section>
<?= sl_phdKv([['shield', 'Status', $word], ['user', 'Owner', $c && $c['ownName'] !== '' ? $c['ownName'] : 'Nobody yet'], ['calendar', 'Next review', $c && $c['review'] !== '' ? sl_date($c['review'], 'j M Y') : 'Not planned'], ['clock', 'Last changed', $c ? $c['at'] . ($c['by'] !== '' ? ', ' . $c['by'] : '') : 'Never']]) ?>
<?php if ($c && $c['notes'] !== ''): ?><section class="mx-card"><div class="ph-in" style="padding-top:14px"><small>Notes</small><p style="white-space:pre-line"><?= h($c['notes']) ?></p></div></section><?php endif; ?>
<?php $live = array_filter(array_map(fn($s) => $d['policy']['signals'][trim($s)] ?? null, $sigs), fn($s) => $s && $s['st'] !== 'off'); if ($live): ?><?= sl_mxSec('Seen on this server now') ?><section class="mx-card"><?php foreach ($live as $s): ?><?= sl_phdChk($s['st'] === 'ok' ? 'check' : 'alert', $s['st'] === 'ok' ? 'add' : ($s['st'] === 'bad' ? 'del' : ''), $s['l'], $s['st'] === 'ok' ? 'In place' : 'Needs a look') ?><?php endforeach; ?></section><?php endif; ?>
<?= sl_mxSec('Evidence') ?>
<section class="mx-card mx-list"><?php foreach ($d['evidence'][$id] ?? [] as $e) { echo $evRow($e, $id); if ($edit) $evDrop($e); } ?><?php if (empty($d['evidence'][$id])): ?><?= sl_mxEmpty('file', 'No evidence yet', $led ? 'The control centre holds an earlier record: ' . str_replace('_', ' ', $led['st']) . '.' : 'Add a link or a file an auditor can check.') ?><?php endif; ?></section>
<?php if ($iss): ?><?= sl_mxSec('Issues') ?><section class="mx-card mx-list"><?php foreach ($iss as $i): ?><div class="mx-row"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($i['t']) ?></b><small><?= h($i['typeLabel'] . ($i['due'] ? ', due ' . sl_date($i['due'], 'j M Y') : '')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $i['st'] === 'closed' ? 'plain' : (in_array($i['sev'], ['high', 'critical'], true) ? 'overdue' : 'pending') ?>"><?= h($i['st'] === 'closed' ? 'Closed' : ucfirst($i['sev'])) ?></span></span></div><?php endforeach; ?></section><?php endif; ?>
<?php if ($a['pages']): ?><?= sl_mxSec('Where to look') ?><div class="mx-chips"><?php foreach ($a['pages'] as $pg): ?><a href="<?= h($pg['href']) ?>"><?= h($pg['l']) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($edit): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="ctl" aria-haspopup="dialog">Update this control</button><button type="button" class="mx-btn sec" data-sheet="evidence" aria-haspopup="dialog">Add evidence</button></div>
<?php sl_phoneSheet('evidence', 'Evidence for A.' . $id, $evForm($id));
    $opts = ''; foreach (SL_SHIELD_ISO_STATUS as $sk => $sl) $opts .= '<option value="' . $sk . '"' . ($c && $c['st'] === $sk ? ' selected' : '') . '>' . h($sl) . '</option>';
    sl_phoneSheet('ctl', 'Update A.' . $id, '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="control_save"><input type="hidden" name="fw" value="iso"><input type="hidden" name="id" value="' . h($id) . '"><label class="mx-f"><small>Status</small><select class="mx-in" name="status" required>' . ($c ? '' : '<option value="">Choose a status</option>') . $opts . '</select></label><label class="mx-f"><small>Owner</small><select class="mx-in" name="owner_id">' . $owners($c ? $c['own'] : 0) . '</select></label><label class="mx-f"><small>Next review</small><input class="mx-in" type="date" name="review_on" value="' . h($c['review'] ?? '') . '"></label><label class="mx-f"><small>Notes</small><textarea class="mx-in" name="notes" maxlength="4000">' . h($c['notes'] ?? '') . '</textarea></label><button type="submit" class="mx-btn">Save</button></form></div>'); ?>
<?php else: ?><p class="mx-note">You can read this. The console owner gives out the right to change it.</p><?php endif; ?>
</main>
<?php return; endif; ?>
<?= sl_phoneTop('ISO readiness', 'Shield', ['back' => 'dev_console.php'], sl_phDevMore('Open the full Shield')) ?>
<main class="mx-body ndp" data-mx-scope>
<?php if ($d['missing']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>That control is not in Annex A. Here is the whole register.</span></div><?php endif; ?>
<section class="mx-k c2">
<?php foreach ([['shield', 'Ready for audit', $k['pct'] . '%', $k['ready'] . ' of ' . $k['applies'] . ' controls', $k['ready'] ? 'up' : ''], ['alert', 'Open gaps', sl_num($k['gaps']), $k['high'] ? $k['high'] . ' high' : ($k['gaps'] ? 'none high' : 'none recorded'), $k['gaps'] ? 'warn' : ''], ['file', 'Evidence items', sl_num($k['ev']), $k['evWeek'] . ' this week', $k['evWeek'] ? 'up' : ''], ['clock', 'Review overdue', sl_num($k['overdue']), $k['overdue'] === 1 ? 'control' : 'controls', $k['overdue'] ? 'down' : '']] as [$i, $t, $v, $n, $cl]): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></div><b><?= h($v) ?></b><em class="<?= $cl ?>"><?= h($n) ?></em></div>
<?php endforeach; ?>
</section>
<section class="mx-card mx-intro"><b>ISO/IEC 27001:2022, this platform only</b><p>Shows how this platform meets each Annex A control: the policy, the evidence and who owns it. It is a readiness view, not a certificate<?= $d['policy']['certified'] ? '. The certificate below was recorded by an administrator.' : ', until an administrator records one.' ?></p></section>
<?= sl_mxSec('Certification status') ?>
<?= sl_phdKv(array_values(array_filter([
    ['shield', 'Certificate', $d['policy']['certified'] ? 'Recorded: ' . ($m['certificate number'] ?? $m['certificate'] ?? '') : 'Not certified'],
    $d['policy']['certified'] && ($m['certification body'] ?? '') !== '' ? ['users', 'Issued by', $m['certification body']] : null,
    $d['policy']['certified'] && ($m['valid until'] ?? '') !== '' ? ['clock', 'Valid until', $m['valid until']] : null,
    ['calendar', 'Planned audit', ($m['stage 1 audit'] ?? '') !== '' ? $m['stage 1 audit'] : 'Not recorded yet'],
    ['user', 'Owner', ($m['owner'] ?? '') !== '' ? $m['owner'] : 'Not recorded yet'],
]))) ?>
<?= sl_mxSec('Annex A by theme') ?>
<section class="mx-card mx-mts"><?php foreach ($k['themes'] as $n => $t): $ap = max(1, $t['total'] - $t['na']); $p = (int) round($t['ready'] / $ap * 100); ?><div class="mx-mt"><div><span>A.<?= h((string) $n) ?> <?= h($t['name']) ?> (<?= (int) $t['total'] ?>)</span><b><?= (int) $t['ready'] ?> ready</b></div><span class="mx-trk"><i class="<?= $p >= 80 ? 'ok' : 'warn' ?>" style="width:<?= $p ?>%"></i></span></div><?php endforeach; ?></section>
<?= sl_mxSec('Controls', sl_phDevCan('security') ? 'Full register' : '', sl_route('DevSecurity')) ?>
<?php if ($d['attention']): ?><section class="mx-card mx-list"><?php foreach (array_slice($d['attention'], 0, 6) as $id) echo $ctlRow((string) $id); ?></section>
<?php else: ?><p class="mx-note"><?= $k['assessed'] ? 'No recorded control needs work.' : 'No control has been assessed yet. Open one below to start.' ?></p><?php endif; ?>
<details class="mx-card ph-more" id="all"><summary class="mx-row"><span class="mx-li"><i class="ic i-layers" aria-hidden="true"></i></span><span class="mx-rm"><b>All <?= (int) $k['total'] ?> controls</b><small><?= (int) $k['assessed'] ?> assessed, <?= (int) $k['na'] ?> do not apply</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary>
<div class="ph-in"><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a control" placeholder="Find a control" data-mx-menu-q></label></div></div>
<div class="mx-list" data-mx-menu-group><?php foreach ($annex as $id => $a) echo $ctlRow((string) $id); ?></div></details>
<div class="mx-seg" data-mx-seg role="group" aria-label="Show"><?php foreach (['policy' => 'Policy register', 'evidence' => 'Evidence', 'admins' => 'Admins', 'billing' => 'Billing and pricing'] as $n => $t): ?><button type="button" class="<?= $n === 'policy' ? 'on' : '' ?>" aria-pressed="<?= $n === 'policy' ? 'true' : 'false' ?>" data-mx-panel="<?= $n ?>"><?= h($t) ?></button><?php endforeach; ?></div>
<div class="v2-rest" data-mx-panel-of="policy"><?= sl_mxSec('Policies') ?>
<section class="mx-card mx-list"><?php $pol = array_filter($annex, fn($a) => $a['how'] !== '' && isset($d['controls'][$a['id']])); foreach (array_slice($pol, 0, 12, true) as $id => $a): $c = $d['controls'][$id]; $late = $c['review'] !== '' && $c['review'] < date('Y-m-d'); ?><a class="mx-row" href="iso_readiness.php?control=<?= h((string) $id) ?>"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['t']) ?></b><small><?= h(($c['review'] === '' ? 'No review planned' : ($late ? 'Review overdue since ' : 'Next review ') . sl_date($c['review'], 'j M Y')) . ($c['ownName'] !== '' ? ', ' . $c['ownName'] : '')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $late ? 'overdue' : ($c['review'] === '' ? 'plain' : 'delivered') ?>"><?= $late ? 'Overdue' : ($c['review'] === '' ? 'No date' : 'Current') ?></span></span></a><?php endforeach; ?>
<?php if (!$pol): ?><?= sl_mxEmpty('file', 'No policy reviewed yet', 'A policy shows here once its control has a status and a review date.') ?><?php endif; ?></section></div>
<div class="v2-rest" data-mx-panel-of="evidence" hidden><?= sl_mxSec('Evidence') ?>
<section class="mx-card mx-list"><?php $all = []; foreach ($d['evidence'] as $id => $l) foreach ($l as $e) $all[] = [$e, (string) $id]; usort($all, fn($x, $y) => $y[0]['id'] <=> $x[0]['id']); foreach (array_slice($all, 0, 20) as [$e, $id]) { echo $evRow($e, $id); if ($edit) $evDrop($e); } ?><?php if (!$all): ?><?= sl_mxEmpty('file', 'No evidence yet', 'Add a link or a file an auditor can check.') ?><?php endif; ?></section>
<?php if (count($all) > 20): ?><p class="mx-note">The newest 20 of <?= count($all) ?>. Open a control to see all of its evidence.</p><?php endif; ?></div>
<div class="v2-rest" data-mx-panel-of="admins" hidden><?= sl_mxSec('Administrators') ?>
<section class="mx-card mx-list"><?php foreach ($d['admins'] as $a): ?><div class="mx-row"><span class="mx-ava" aria-hidden="true"><?= h($a['ini']) ?></span><span class="mx-rm"><b><?= h($a['n']) ?></b><small><?= h($a['role']) ?></small></span></div><?php endforeach; ?></section>
<?php if (sl_phDevCan('access')): ?><a class="mx-btn sec" href="<?= h(sl_route('DevAccess')) ?>">Developer access</a><?php endif; ?></div>
<div class="v2-rest" data-mx-panel-of="billing" hidden><?php $b = $d['billing']; ?><?= sl_mxSec('Message prices') ?>
<section class="mx-card mx-list"><?php foreach ($b['channels'] as $c): $in = '<span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($c['n']) . '</b><small>' . h(sl_num($c['sent']) . ' sent this month, ' . $c['cur'] . ' ' . number_format($c['spend'], 2)) . '</small></span><span class="mx-rr"><b>' . h($c['cur'] . ' ' . rtrim(rtrim(number_format($c['rate'], 5), '0'), '.')) . '</b></span>'; ?>
<?php if ($bill): ?><button type="button" class="mx-row ph-rb" data-sheet="rate-<?= h($c['ch']) ?>" aria-haspopup="dialog"><?= $in ?></button><?php sl_phoneSheet('rate-' . $c['ch'], $c['n'] . ' price', '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="rate_save"><input type="hidden" name="channel" value="' . h($c['ch']) . '"><label class="mx-f"><small>Price in ' . h($c['cur'] . ' ' . $c['unit']) . '</small><input class="mx-in" name="rate" inputmode="decimal" value="' . h(rtrim(rtrim(number_format($c['rate'], 6, '.', ''), '0'), '.')) . '" required></label><p class="mx-note">Used from today. Earlier days keep their price.</p><button type="submit" class="mx-btn">Save price</button></form></div>'); ?><?php else: ?><div class="mx-row"><?= $in ?></div><?php endif; ?>
<?php endforeach; ?><?php if (!$b['channels']): ?><?= sl_mxEmpty('message', 'No prices set') ?><?php endif; ?></section>
<?php if ($b['fixed']): ?><?= sl_mxSec('Fixed costs') ?><section class="mx-card mx-list"><?php foreach ($b['fixed'] as $c): ?><div class="mx-row"><span class="mx-li"><i class="ic i-server" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['n']) ?></b><small><?= h(ucfirst($c['freq'])) ?></small></span><span class="mx-rr"><b><?= h($c['cur'] . ' ' . number_format($c['amt'], 2)) ?></b></span></div><?php endforeach; ?></section><?php endif; ?></div>
<?php if ($edit): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="evidence" aria-haspopup="dialog">Record evidence</button><button type="button" class="mx-btn sec" data-sheet="cert" aria-haspopup="dialog">Record a certificate</button></div>
<?php
    sl_phoneSheet('evidence', 'Record evidence', $evForm());
    // meta_save replaces every line, so lines not on this form travel along unchanged
    $known = ['certificate number' => ['Certificate number', ''], 'certification body' => ['Issued by', ''], 'valid until' => ['Valid until', 'Day, month and year'], 'stage 1 audit' => ['Planned audit', 'Stage 1, with the month'], 'owner' => ['Owner', '']];
    $f = '<input type="hidden" name="k[]" value="certified"><label class="mx-f"><small>Certified</small><select class="mx-in" name="v[]"><option value="no">No</option><option value="yes"' . (strtolower($m['certified'] ?? '') === 'yes' ? ' selected' : '') . '>Yes, a certificate was issued</option></select></label>';
    foreach ($known as $n => [$t, $ph]) $f .= '<input type="hidden" name="k[]" value="' . h($n) . '"><label class="mx-f"><small>' . h($t) . '</small><input class="mx-in" name="v[]" maxlength="500" value="' . h($m[$n] ?? '') . '" placeholder="' . h($ph) . '"></label>';
    foreach ($d['meta'] as [$n, $v]) if (!isset($known[strtolower(trim($n))]) && strtolower(trim($n)) !== 'certified') $f .= '<input type="hidden" name="k[]" value="' . h($n) . '"><input type="hidden" name="v[]" value="' . h($v) . '">';
    sl_phoneSheet('cert', 'Certification details', '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="meta_save"><input type="hidden" name="fw" value="iso"><p class="mx-note">The app says "Not certified" until you choose Yes and give the certificate number. Only record a certificate you hold.</p>' . $f . '<button type="submit" class="mx-btn">Save</button></form></div>');
?>
<?php else: ?><p class="mx-note">You can read the register. The console owner gives out the right to change it.</p><?php endif; ?>
</main>
