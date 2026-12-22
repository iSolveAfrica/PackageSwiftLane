<?php
/**
 * M-PermCat: Permission catalogue. Same $d as the web PermissionCatalogue (views/sl/data/permission_catalogue.php):
 * modules, actions, risk, where the code checks them, and one tick per role. Ticks post to
 * ajax/sl/staff_access_ajax.php (op=role_cell, role, action, value) like the web cells; "Add" for a missing
 * action is op=catalogue_add; Rescan is the web page's ?rescan=1. Search, kind and chips filter in the browser.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$kindIcon = ['View' => 'eye', 'Create' => 'plus', 'Edit' => 'edit', 'Delete' => 'trash', 'Export' => 'download', 'Other' => 'sliders'];
$riskPill = [3 => 'overdue', 2 => 'pending', 1 => 'plain'];
$staffRoles = count(array_filter($d['roles'], fn($r) => !$r['client']));
$short = function (string $name): string {
    $w = preg_split('/[\s\-_\/]+/', trim($name)) ?: [];
    if (count($w) > 1) return mb_strtoupper(mb_substr($w[0], 0, 1) . mb_substr($w[1], 0, 1) . (isset($w[2]) ? mb_substr($w[2], 0, 1) : ''));
    return mb_convert_case(stripos($name, 'admin') === 0 ? 'Admin' : mb_substr($name, 0, 8), MB_CASE_TITLE, 'UTF-8');
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Permission catalogue', '', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<main class="mx-body ndp" data-pc-phone>
<section class="mx-k c2">
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-key" aria-hidden="true"></i></span><small>Actions</small></div><b><?= (int) $d['total'] ?></b><em><?= count($d['mods']) ?> modules</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><small>Roles</small></div><b><?= count($d['roles']) ?></b><em><?= $staffRoles ?> staff · <?= count($d['roles']) - $staffRoles ?> customer</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><small>High-risk actions</small></div><b><?= (int) $d['highN'] ?></b><em class="<?= $d['highN'] ? 'warn' : '' ?>">Money, delete, access</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-lock" aria-hidden="true"></i></span><small>Given to no role</small></div><b><?= (int) $d['noRoleN'] ?></b><em>Super admins only</em></div>
</section>
<?php if ($d['who']): ?><div class="mx-ban info"><i class="ic ic-sm i-user" aria-hidden="true"></i><span><b><?= h($d['who']['name']) ?></b> can do <?= $d['who']['wild'] ? 'everything' : (int) $d['who']['n'] . ' of ' . (int) $d['total'] ?> actions. <a href="permission_catalogue.php" style="color:inherit;text-decoration:underline">Hide</a></span></div><?php endif; ?>
<p class="mx-note">Every action in the system: what it allows, where it is checked and who has it.<?= $d['canEdit'] ? ' Tick a box to give a role that action.' : '' ?></p>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search actions… e.g. delete, invoice, payroll" placeholder="Search actions… e.g. delete, invoice, payroll" data-pc-q></label></div>
<div class="mx-seg" role="tablist" aria-label="Kind"><button type="button" role="tab" class="on" aria-selected="true" data-pc-kind="">All</button><?php foreach ($kindIcon as $k => $ic): if (empty($d['kinds'][$k])) continue; ?><button type="button" role="tab" aria-selected="false" data-pc-kind="<?= h($k) ?>"><?= h($k) ?></button><?php endforeach; ?></div>
<div class="mx-chips"><label><input type="checkbox" data-pc-high>High risk only</label><label><input type="checkbox" data-pc-norole>Given to no role</label><label><input type="checkbox" data-pc-nocode>Not checked in code</label><label class="nd-sel"><select data-pc-mod aria-label="Module"><option value="">All modules</option><?php foreach ($d['moduleOpts'] as $m): ?><option value="<?= (int) $m['id'] ?>"><?= h($m['label']) ?> (<?= (int) $m['n'] ?>)</option><?php endforeach; ?></select></label></div>
<?php foreach ($d['mods'] as $m): ?>
<div data-pc-mod-id="<?= (int) $m['id'] ?>">
<?= sl_mxSec($m['label'] . ' · ' . count($m['rows']) . ' action' . (count($m['rows']) === 1 ? '' : 's') . ($m['high'] ? ' · ' . (int) $m['high'] . ' high-risk' : '')) ?>
<section class="mx-card mx-list">
<?php foreach ($m['rows'] as $r): ?>
<div class="nd-pc" data-pc-row data-k="<?= h($r['kind']) ?>" data-h="<?= $r['risk'][0] === 3 ? 1 : 0 ?>" data-any="<?= $r['any'] ? 1 : 0 ?>" data-code="<?= $r['nfiles'] ? 1 : 0 ?>" data-s="<?= h(strtolower($r['code'] . ' ' . $r['text'] . ' ' . $m['label'] . ' ' . implode(' ', array_column($r['files'], 'l')))) ?>">
<div class="nd-pch"><span class="mx-li"><i class="ic i-<?= h($kindIcon[$r['kind']] ?? 'sliders') ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['text']) ?></b><small class="mono"><?= h($r['code']) ?></small><small><?= $r['files'] ? 'Checked on ' . h($r['files'][0]['l']) . ($r['nfiles'] > 1 ? ' +' . ($r['nfiles'] - 1) : '') : 'Menus / legacy screens' ?></small><?php if ($r['me']): ?><small><?= $r['me']['on'] ? '✓ ' . h($d['who']['name']) . ': ' . h($r['me']['src']) : '— ' . h($d['who']['name']) . ': not allowed' ?></small><?php endif; ?></span><span class="sl-pill <?= $riskPill[(int) $r['risk'][0]] ?? 'plain' ?>"><?= h($r['risk'][1]) ?></span></div>
<div class="nd-tks">
<?php foreach ($r['cells'] as $i => $c): $rc = $d['roles'][$i]; $editable = $c['edit'] && !$c['inh'] && !$rc['super']; ?>
<label class="nd-tk<?= $c['on'] ? ' on' : '' ?><?= $rc['client'] ? ' cl' : '' ?><?= $c['inh'] ? ' inh' : '' ?><?= $editable ? '' : ' ro' ?>" title="<?= h($rc['name']) ?>: <?= $rc['super'] ? 'always (super admin)' : ($c['on'] ? ($c['inh'] ? 'yes, inherited from a parent role' : 'yes') : 'no') ?>"><input type="checkbox"<?= $c['on'] ? ' checked' : '' ?><?= $editable ? ' data-pc-cell data-role="' . (int) $c['rid'] . '" data-action="' . (int) $r['id'] . '"' : ' disabled' ?> aria-label="<?= h($rc['name'] . ': ' . $r['text']) ?>"><i></i><small><?= h($short($rc['name'])) ?></small></label>
<?php endforeach; ?>
</div>
</div>
<?php endforeach; ?>
</section>
</div>
<?php endforeach; ?>
<div data-pc-none hidden><?= sl_mxEmpty('key', 'No action matches these filters') ?></div>
<?php if ($d['missing']): ?>
<?= sl_mxSec('Missing from catalogue · ' . count($d['missing'])) ?>
<section class="mx-card mx-list">
<?php foreach ($d['missing'] as $x): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono" style="font-size:13px"><?= h($x['code']) ?></b><small>Checked by <?= h(implode(', ', $x['files'])) ?><?= $x['n'] > 6 ? ' …' : '' ?> · cannot be granted yet</small></span><span class="mx-rr"><?php if ($d['canEdit']): ?><button type="button" class="nd-sb" data-sl-action="ajax/sl/staff_access_ajax.php" data-p-op="catalogue_add" data-p-code="<?= h($x['code']) ?>" data-sl-reload>Add</button><?php else: ?><span class="sl-pill pending">Missing</span><?php endif; ?></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<section class="mx-card mx-list">
<?php if ($user->cdp_hasPermission('view_role_assignment')): ?><a class="mx-row" href="<?= h(sl_route('StaffPermissions')) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Roles &amp; departments</b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<a class="mx-row" href="<?= h(sl_route('StaffHub')) ?>"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Branch abilities</b><small>Staff &amp; branches › Role access</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<div class="mx-btns"><?php if ($d['canEdit']): ?><a class="mx-btn" href="<?= h(sl_url(['rescan' => 1])) ?>" title="Scanned <?= h($d['scannedAt']) ?>"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Rescan code</a><?php endif; ?><button type="button" class="mx-btn sec" data-pc-csv style="cursor:pointer;font-family:inherit">Download CSV</button></div>
</main>
<script>
(function () {
  var root = document.querySelector('[data-pc-phone]'), q = root.querySelector('[data-pc-q]'), mod = root.querySelector('[data-pc-mod]');
  var high = root.querySelector('[data-pc-high]'), norole = root.querySelector('[data-pc-norole]'), nocode = root.querySelector('[data-pc-nocode]'), none = root.querySelector('[data-pc-none]');
  var kind = '';
  function apply() {
    var text = (q.value || '').trim().toLowerCase(), words = text ? text.split(/\s+/) : [], m = mod.value, shown = 0;
    root.querySelectorAll('[data-pc-mod-id]').forEach(function (g) {
      var inMod = !m || g.getAttribute('data-pc-mod-id') === m, n = 0;
      g.querySelectorAll('[data-pc-row]').forEach(function (row) {
        var ok = inMod;
        if (ok && kind) ok = row.getAttribute('data-k') === kind;
        if (ok && high.checked) ok = row.getAttribute('data-h') === '1';
        if (ok && norole.checked) ok = row.getAttribute('data-any') === '0';
        if (ok && nocode.checked) ok = row.getAttribute('data-code') === '0';
        if (ok && words.length) { var s = row.getAttribute('data-s'); ok = words.every(function (w) { return s.indexOf(w) !== -1; }); }
        row.hidden = !ok; if (ok) n++;
      });
      g.hidden = n === 0; shown += n;
    });
    none.hidden = shown !== 0;
    root.querySelectorAll('.mx-chips label').forEach(function (l) { var c = l.querySelector('input'); if (c) l.classList.toggle('on', c.checked); });
  }
  q.addEventListener('input', apply); [mod, high, norole, nocode].forEach(function (el) { el.addEventListener('change', apply); });
  root.querySelectorAll('[data-pc-kind]').forEach(function (b) { b.addEventListener('click', function () { kind = b.getAttribute('data-pc-kind'); root.querySelectorAll('[data-pc-kind]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); }); apply(); }); });
  root.addEventListener('change', function (e) {
    var c = e.target.closest('[data-pc-cell]'); if (!c) return;
    var tk = c.closest('.nd-tk'), on = c.checked; tk.classList.toggle('on', on); c.disabled = true;
    SL.post('ajax/sl/staff_access_ajax.php', { op: 'role_cell', role: c.getAttribute('data-role'), action: c.getAttribute('data-action'), value: on ? 1 : 0 }).then(function (j) {
      var ok = j.success === true || j.status === 'success';
      if (!ok) { c.checked = !on; tk.classList.toggle('on', !on); SL.toast(j.message || 'Not saved', true); } else if (j.message) SL.toast(j.message);
    }).catch(function (err) { c.checked = !on; tk.classList.toggle('on', !on); SL.toast(err.message || 'Network error', true); }).finally(function () { c.disabled = false; });
  });
  var csv = root.querySelector('[data-pc-csv]');
  if (csv) csv.addEventListener('click', function () {
    var roles = <?= json_encode(array_column($d['roles'], 'name')) ?>, lines = [['Module', 'Action', 'Code', 'Kind', 'Risk', 'Checked on'].concat(roles)];
    root.querySelectorAll('[data-pc-mod-id]').forEach(function (g) {
      var mod = g.querySelector('.mx-sec h2') ? g.querySelector('.mx-sec h2').textContent.split(' · ')[0] : '';
      g.querySelectorAll('[data-pc-row]').forEach(function (row) {
        if (row.hidden) return;
        var sm = row.querySelectorAll('.mx-rm small');
        lines.push([mod, row.querySelector('.mx-rm b').textContent, sm[0] ? sm[0].textContent : '', row.getAttribute('data-k'), row.querySelector('.sl-pill').textContent, sm[1] ? sm[1].textContent : ''].concat(Array.prototype.map.call(row.querySelectorAll('.nd-tk input'), function (i) { return i.checked ? 'yes' : 'no'; })));
      });
    });
    var text = lines.map(function (l) { return l.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([text], { type: 'text/csv' })); a.download = 'permission-catalogue.csv'; document.body.appendChild(a); a.click(); a.remove();
  });
})();
</script>
