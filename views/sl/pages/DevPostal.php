<?php
/**
 * DevPostal (dark): postal tracking numbers from main (dev_postal.php). The card is shared with
 * Deployments › Database deploy (views/sl/pages/partials/dev_postal_card.php).
 */
if (!isset($d)) { $d = []; }
$dplEnd = sl_dplSubnav('database', $user);
?>
<div class="dp">
<div class="sl-head"><div><h1 class="sl-title">Postal recovery</h1><p class="sl-lede">Bring back the postal (courier) tracking numbers this database is missing, from the main application's data</p></div>
<div class="row g8 wrap"><a class="sl-btn ghost sm" href="<?= h(sl_route('DevDeployments')) ?>?tab=database"><i class="ic ic-sm i-database" aria-hidden="true"></i>Database deploy tools</a></div></div>
<?php if (!empty($d['demo'])): ?><div class="dp-note bad"><i class="ic i-lock" aria-hidden="true"></i><span>Demo mode: reading and applying are switched off.</span></div><?php endif; ?>
<?php include CDP_ROOT . '/views/sl/pages/partials/dev_postal_card.php'; ?>
</div>
<?= $dplEnd ?>
