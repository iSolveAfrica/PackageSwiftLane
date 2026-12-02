<?php
/**
 * PermissionCatalogue: every action of the system, what it allows, where the code checks it,
 * how sensitive it is and which roles have it. Data: views/sl/data/permission_catalogue.php.
 * Cells post to ajax/sl/staff_access_ajax.php (op=role_cell). Filters run in the browser.
 */
if (!isset($d)) { $d = []; }
$kindIcon = ['View' => 'i-eye', 'Create' => 'i-plus', 'Edit' => 'i-edit', 'Delete' => 'i-trash', 'Export' => 'i-download', 'Other' => 'i-sliders'];
?>
<div class="sl-head"><div><h1 class="sl-title">Permission catalogue</h1><p class="sl-lede">Every action in the system: what it allows, where it is checked and who has it. <?= $d['canEdit'] ? 'Tick a box to give a role that action; untick to take it away.' : '' ?></p></div>
  <div class="row g8 wrap"><a class="sl-btn ghost" href="<?= sl_route('StaffPermissions') ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Roles &amp; departments</a><a class="sl-btn ghost" href="staff_hub.php" title="Staff &amp; Branches → Role access"><i class="ic ic-sm i-users" aria-hidden="true"></i>Branch abilities</a><?php if ($d['canEdit']): ?><a class="sl-btn ghost" href="?rescan=1<?= $d['who'] ? '&amp;user=' . (int) $d['who']['id'] : '' ?>" title="Scanned <?= h($d['scannedAt']) ?>"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Rescan code</a><?php endif; ?><button type="button" class="sl-btn ghost" data-pc-csv><i class="ic ic-sm i-download" aria-hidden="true"></i>CSV</button></div></div>

<div class="pc-kpis">
  <div class="pc-k"><b><?= (int) $d['total'] ?></b><span>actions</span><small><?= count($d['mods']) ?> modules</small></div>
  <div class="pc-k"><b><?= count($d['roles']) ?></b><span>roles</span><small><?= count(array_filter($d['roles'], fn($r) => !$r['client'])) ?> staff · <?= count(array_filter($d['roles'], fn($r) => $r['client'])) ?> customer</small></div>
  <div class="pc-k"><b><?= (int) $d['usedN'] ?></b><span>checked in the code</span><small><?= (int) ($d['total'] - $d['usedN']) ?> only in menus / legacy</small></div>
  <div class="pc-k warn"><b><?= (int) $d['highN'] ?></b><span>high-risk actions</span><small>money, delete, access, settings, API</small></div>
  <div class="pc-k"><b><?= (int) $d['noRoleN'] ?></b><span>given to no role</span><small>only super admins can do these</small></div>
  <?php if ($d['missing']): ?><div class="pc-k bad"><b><?= count($d['missing']) ?></b><span>missing from catalogue</span><small>checked by code, cannot be granted</small></div><?php endif; ?>
</div>

<?php if ($d['who']): ?><div class="sl-card pc-who"><i class="ic i-user" aria-hidden="true"></i><div><b><?= h($d['who']['name']) ?></b> can do <b><?= $d['who']['wild'] ? 'everything' : (int) $d['who']['n'] . ' of ' . (int) $d['total'] ?></b> actions. Their column shows where each one comes from (role, department or personal change).</div><a class="sl-btn sm ghost" href="staff_profile.php?user=<?= (int) $d['who']['id'] ?>&amp;tab=access">Profile</a><a class="sl-btn sm ghost" href="permission_catalogue.php">Hide</a></div><?php endif; ?>

<section class="sl-card pc-tools" data-pc-tools>
  <label class="pc-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Search actions, codes or pages… e.g. delete, invoice, payroll" data-pc-q aria-label="Search actions"></label>
  <label class="sl-sel native pc-sel"><select data-pc-mod aria-label="Module"><option value="">All modules</option><?php foreach ($d['moduleOpts'] as $m): ?><option value="<?= (int) $m['id'] ?>"><?= h($m['label']) ?> (<?= (int) $m['n'] ?>)</option><?php endforeach; ?></select></label>
  <div class="sl-seg pc-kinds" role="group" aria-label="Kind"><button type="button" class="on" data-pc-kind="">All</button><?php foreach ($kindIcon as $k => $ic): if (empty($d['kinds'][$k])) continue; ?><button type="button" data-pc-kind="<?= h($k) ?>"><i class="ic ic-sm <?= $ic ?>" aria-hidden="true"></i><?= h($k) ?> <small><?= (int) $d['kinds'][$k] ?></small></button><?php endforeach; ?></div>
  <label class="sl-sel native pc-sel"><select data-pc-role aria-label="Granted to role"><option value="">Any role</option><?php foreach ($d['roles'] as $i => $r): if ($r['super']) continue; ?><option value="<?= $i ?>:1">Given to <?= h($r['name']) ?></option><option value="<?= $i ?>:0">Not given to <?= h($r['name']) ?></option><?php endforeach; ?></select></label>
  <label class="pc-chk"><input type="checkbox" data-pc-high> High risk only</label>
  <label class="pc-chk"><input type="checkbox" data-pc-norole> Given to no role</label>
  <label class="pc-chk"><input type="checkbox" data-pc-nocode> Not checked in code</label>
  <span class="pc-count mut sm" data-pc-count><?= (int) $d['total'] ?> shown</span>
</section>

<div class="pc-wrap">
<table class="pc-table" data-pc-table>
  <thead><tr><th class="pc-a">Action</th><th class="pc-u">Checked on</th><th class="pc-r">Risk</th><?php foreach ($d['roles'] as $r): ?><th class="pc-c<?= $r['client'] ? ' cl' : '' ?>" title="<?= (int) $r['n'] ?> people · <?= $r['super'] ? 'everything' : (int) $r['granted'] . ' actions' ?>"><span><?= h($r['name']) ?></span><small><?= $r['super'] ? 'all' : (int) $r['granted'] ?></small></th><?php endforeach; ?><?php if ($d['who']): ?><th class="pc-c me"><span><?= h(explode(' ', $d['who']['name'])[0]) ?></span><small><?= $d['who']['wild'] ? 'all' : (int) $d['who']['n'] ?></small></th><?php endif; ?></tr></thead>
  <?php foreach ($d['mods'] as $m): ?>
  <tbody data-pc-mod-id="<?= (int) $m['id'] ?>">
    <tr class="pc-mh"><th colspan="<?= 3 + count($d['roles']) + ($d['who'] ? 1 : 0) ?>"><button type="button" data-pc-fold aria-expanded="true"><i class="ic ic-sm i-down" aria-hidden="true"></i><b><?= h($m['label']) ?></b><span class="mut"><?= count($m['rows']) ?> actions<?= $m['high'] ? ' · ' . (int) $m['high'] . ' high-risk' : '' ?><?= $m['desc'] ? ' · ' . h($m['desc']) : '' ?></span></button></th></tr>
    <?php foreach ($m['rows'] as $r): ?>
    <tr class="pc-row" data-k="<?= h($r['kind']) ?>" data-h="<?= $r['risk'][0] === 3 ? 1 : 0 ?>" data-any="<?= $r['any'] ? 1 : 0 ?>" data-code="<?= $r['nfiles'] ? 1 : 0 ?>" data-s="<?= h(strtolower($r['code'] . ' ' . $r['text'] . ' ' . $m['label'] . ' ' . implode(' ', array_column($r['files'], 'l')))) ?>">
      <td class="pc-a"><div class="pc-ai"><span class="pc-ki" title="<?= h($r['kind']) ?>"><i class="ic ic-sm <?= $kindIcon[$r['kind']] ?? 'i-sliders' ?>" aria-hidden="true"></i></span><div><b><?= h($r['text']) ?></b><code><?= h($r['code']) ?></code></div></div></td>
      <td class="pc-u"><?php if ($r['files']): ?><details class="pc-files"><summary><?= h($r['files'][0]['l']) ?><?= $r['nfiles'] > 1 ? ' <em>+' . ($r['nfiles'] - 1) . '</em>' : '' ?></summary><ul><?php foreach ($r['files'] as $f): ?><li><?= h($f['l']) ?><code><?= h($f['f']) ?></code></li><?php endforeach; ?><?php if ($r['nfiles'] > 12): ?><li class="mut">… <?= $r['nfiles'] - 12 ?> more</li><?php endif; ?></ul></details><?php else: ?><span class="mut sm">menus / legacy screens</span><?php endif; ?></td>
      <td class="pc-r"><span class="pc-risk r<?= (int) $r['risk'][0] ?>"><?= h($r['risk'][1]) ?></span></td>
      <?php foreach ($r['cells'] as $i => $c): $rc = $d['roles'][$i]; ?><td class="pc-c<?= $rc['client'] ? ' cl' : '' ?>"><label class="pc-box<?= $c['on'] ? ' on' : '' ?><?= $rc['super'] ? ' su' : '' ?><?= $c['inh'] ? ' inh' : '' ?>" title="<?= h($rc['name']) ?>: <?= $rc['super'] ? 'always (super admin)' : ($c['on'] ? ($c['inh'] ? 'yes, inherited from a parent role' : 'yes') : 'no') ?>"><input type="checkbox" <?= $c['on'] ? 'checked' : '' ?> <?= $c['edit'] && !$c['inh'] ? 'data-pc-cell data-role="' . (int) $c['rid'] . '" data-action="' . (int) $r['id'] . '"' : 'disabled' ?> aria-label="<?= h($rc['name'] . ': ' . $r['text']) ?>"><i></i></label></td><?php endforeach; ?>
      <?php if ($r['me']): ?><td class="pc-c me"><span class="pc-me <?= $r['me']['on'] ? 'on' : '' ?>" title="<?= h($r['me']['src'] ?: 'Not allowed') ?>"><?= $r['me']['on'] ? '✓' : '—' ?><small><?= h($r['me']['src']) ?></small></span></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
  </tbody>
  <?php endforeach; ?>
</table>
<div class="sl-empty" data-pc-none hidden>No action matches these filters.</div>
</div>

<?php if ($d['missing']): ?>
<section class="sl-card pc-miss"><div class="sl-ch"><div class="col g4"><h2 class="sl-ct"><i class="ic ic-sm i-alert" aria-hidden="true"></i>Checked by the code but missing from the catalogue</h2><span class="mut sm">Nobody except super admins can do these until they are in the catalogue<?= $d['canEdit'] ? ': add them, then tick the roles that need them' : '' ?>. Some come from optional modules whose upgrade has not run yet.</span></div></div>
  <ul class="pc-ml"><?php foreach ($d['missing'] as $x): ?><li><div><code><?= h($x['code']) ?></code><small><?= h(implode(', ', $x['files'])) ?><?= $x['n'] > 6 ? ' …' : '' ?></small></div><?php if ($d['canEdit']): ?><button type="button" class="sl-btn sm ghost" data-sl-action="ajax/sl/staff_access_ajax.php" data-p-op="catalogue_add" data-p-code="<?= h($x['code']) ?>" data-sl-reload><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add</button><?php endif; ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<script src="<?= function_exists('cdp_asset') ? cdp_asset('dataJs/sl/permission_catalogue.js') : 'dataJs/sl/permission_catalogue.js' ?>" defer></script>
