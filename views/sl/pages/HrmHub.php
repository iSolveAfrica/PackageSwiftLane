<?php
/** HrmHub - HR & Payroll (hrm.php). Panes are filled by dataJs/hrm_hub.js from ajax/hrm/hrm_ajax.php. */
if (!isset($d)) { $d = []; }
$tabs = $d['tabs'] ?? ['my' => 'My HR'];
?>
<div class="ops hrm">
<div class="hrm-hero"><div><h1>HR &amp; Payroll</h1><p>People, leave, hours, Ghana payroll (PAYE, SSNIT, Tier 2 and 3), loans and payslips — connected to your staff accounts, branches and roles.</p></div>
<div class="hrm-actions"><a class="sl-btn ghost" href="<?= h(sl_route('StaffHub')) ?>">Staff &amp; Branches</a><a class="sl-btn ghost" href="<?= h(sl_route('StaffPermissions')) ?>">Roles &amp; permissions</a></div></div>
<?php if (empty($d['ready'])): ?><div class="swl-ops-banner is-danger">The HR &amp; Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql (the database user needs the CREATE privilege).</div><?php endif; ?>
<div class="swl-ops-tabs" role="tablist" aria-label="HR and payroll sections">
<?php $first = true; foreach ($tabs as $k => $label): ?><button type="button" role="tab" id="hr_tab_<?= h($k) ?>" aria-controls="hr_pane_<?= h($k) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>" data-tab="<?= h($k) ?>"><?= h($label) ?></button><?php $first = false; endforeach; ?>
</div>
<?php $first = true; foreach ($tabs as $k => $label): ?>
<section class="swl-ops-pane" role="tabpanel" id="hr_pane_<?= h($k) ?>" aria-labelledby="hr_tab_<?= h($k) ?>"<?= $first ? '' : ' hidden' ?>><div data-pane-body="<?= h($k) ?>"><p class="swl-ops-muted">Loading…</p></div></section>
<?php $first = false; endforeach; ?>
<dialog class="hrm-dialog" id="hrm_dialog" aria-labelledby="hrm_dialog_title"><div class="hrm-dialog__head"><h2 id="hrm_dialog_title">…</h2><button type="button" class="hrm-x" data-close aria-label="Close">×</button></div><div class="hrm-dialog__body ops"></div></dialog>
</div>
