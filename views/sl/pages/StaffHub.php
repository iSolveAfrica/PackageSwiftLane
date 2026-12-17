<?php
/** StaffHub - Staff & Branches (staff_hub.php). Panes filled by dataJs/staff_hub.js from ajax/staffops/staffops_ajax.php. */
if (!isset($d)) { $d = []; }
// Side menu groups (dataJs/staff_hub.js fills each pane). Staff performance and the activity log come first, highlighted.
$groups = [
    'Staff insights' => ['performance' => ['Staff performance', 'chart'], 'activity' => ['Staff activity log', 'clock']],
    'Organisation' => ['branches' => ['Branches', 'warehouse'], 'staff' => ['Staff', 'users'], 'access' => ['Role access', 'shield']],
    'Daily work' => ['shifts' => ['Shifts', 'calendar'], 'tasks' => ['Tasks', 'check'], 'transfers' => ['Transfers', 'refresh'], 'approvals' => ['Approvals', 'file'], 'announcements' => ['Announcements', 'message']],
    'Partners' => ['commissions' => ['Agent commissions', 'dollar']],
];
$tabs = [];
foreach ($groups as $g) foreach ($g as $k => $v) $tabs[$k] = $v[0];
?>
<div class="ops">
<div class="sl-head"><div><h1 class="sl-title" style="font-size:20px">Staff &amp; Branches</h1><p class="sl-lede">Branches in every country, staff and their roles, shifts, tasks, transfers, approvals and agents</p></div></div>
<?php if (empty($d['ready'])): ?><div class="swl-ops-banner is-danger">The staff tables could not be created. The database user needs the CREATE privilege once.</div><?php endif; ?>
<div class="sh-layout">
<aside class="sh-side" aria-label="Staff and branches menu">
  <div class="sh-tabs" role="tablist" aria-orientation="vertical" aria-label="Staff and branches sections">
  <?php $first = true; foreach ($groups as $g => $items): ?>
    <div class="sh-g<?= $g === 'Staff insights' ? ' hot' : '' ?>" role="presentation"><span class="sh-gl" role="presentation"><?= h($g) ?></span>
    <?php foreach ($items as $k => [$label, $icon]): ?><button type="button" role="tab" id="sh_tab_<?= h($k) ?>" aria-controls="sh_pane_<?= h($k) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>" data-tab="<?= h($k) ?>"><i class="ic ic-sm i-<?= h($icon) ?>" aria-hidden="true"></i><span><?= h($label) ?></span></button><?php $first = false; endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="sh-more"><a href="<?= h(sl_route('Workspace')) ?>"><i class="ic ic-sm i-grid" aria-hidden="true"></i>My workspace</a><a href="<?= h(sl_route('StaffRoles')) ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>User accounts &amp; permissions</a><a href="permission_catalogue.php"><i class="ic ic-sm i-book" aria-hidden="true"></i>Permission catalogue</a></div>
</aside>
<div class="sh-main">
<?php $first = true; foreach ($tabs as $k => $label): ?>
<section class="swl-ops-pane sl-card" role="tabpanel" id="sh_pane_<?= h($k) ?>" aria-labelledby="sh_tab_<?= h($k) ?>"<?= $first ? '' : ' hidden' ?>><h2 class="sh-pane-h"><?= h($label) ?></h2><div data-pane-body="<?= h($k) ?>"><p class="swl-ops-muted">Loading…</p></div></section>
<?php $first = false; endforeach; ?>
</div>
</div>
<script>window.SH_PERM = <?= isset($user) && is_object($user) && $user->cdp_hasPermission('view_role_assignment') ? 'true' : 'false' ?>;</script>
<div class="sl-dialog" id="sh_dlg" hidden><div class="sl-modal sh-modal" aria-labelledby="sh_dlg_h">
  <div class="row between g8" style="align-items:center"><h2 class="sl-ct" id="sh_dlg_h" style="margin:0">Edit</h2><button type="button" class="sl-ib" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
  <div id="sh_dlg_body"></div>
</div></div>
</div>
