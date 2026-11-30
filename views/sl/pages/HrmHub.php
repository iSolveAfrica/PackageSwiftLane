<?php
/** HrmHub - HR & Payroll section (hrm.php?view=…). The view body is filled by dataJs/hrm_hub.js from ajax/hrm/hrm_ajax.php. */
if (!isset($d)) { $d = []; }
$v = $d['view'] ?? 'my';
?>
<div class="ops hrm" data-hrm-view="<?= h($v) ?>">
<div class="hrm-hero"><div><p class="hrm-kicker">HR &amp; Payroll</p><h1><?= h($d['label'] ?? 'HR & Payroll') ?></h1><p><?= h($d['lede'] ?? '') ?></p></div>
<div class="hrm-actions" id="hrm_actions"></div></div>
<?php if (empty($d['ready'])): ?><div class="swl-ops-banner is-danger">The HR &amp; Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql and 2026_12_01_hrm_people_ops.sql (the database user needs the CREATE privilege).</div><?php endif; ?>
<section class="swl-ops-pane" id="hr_pane_<?= h($v) ?>" aria-live="polite"><div data-pane-body="<?= h($v) ?>"><p class="swl-ops-muted">Loading…</p></div></section>
<dialog class="hrm-dialog" id="hrm_dialog" aria-labelledby="hrm_dialog_title"><div class="hrm-dialog__head"><h2 id="hrm_dialog_title">…</h2><button type="button" class="hrm-x" data-close aria-label="Close">×</button></div><div class="hrm-dialog__body ops"></div></dialog>
</div>
