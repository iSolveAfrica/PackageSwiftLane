<?php
$nextActions=$d['nextActions']??null;
if (!$nextActions || empty($nextActions['allowed'])) return;
$actionRows=$nextActions['items'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/customer-next-actions.css')) ?>">
<section class="sl-card customer-next-actions" aria-label="Next actions">
  <div class="row between wrap g8"><h2 class="sl-ct">Next actions</h2><span class="mut sm">Updated when you open this page</span></div>
  <p class="mut sm">Outstanding items from bills, delivery requests and pre-alerts available to you.</p>
  <?php if (!empty($nextActions['unavailable'])): ?><p class="sl-banner warn" role="status"><?= h(implode(', ',$nextActions['unavailable'])) ?> could not be checked. Refresh this page to retry.</p><?php endif; ?>
  <?php if (!$actionRows): ?><p class="mut"><?= !empty($nextActions['unavailable'])?'No actions found in the sources that could be checked.':'No outstanding actions found in these sources.' ?></p><?php endif; ?>
  <?php foreach (array_slice($actionRows,0,4) as $action): ?>
    <div class="cna-row"><span class="sl-tile"><i class="ic i-<?= h($action['icon']) ?>" aria-hidden="true"></i></span><div class="grow"><b><?= h($action['title']) ?></b><p class="mut sm"><?= h($action['detail']) ?></p></div><a class="sl-btn ghost sm" href="<?= h($action['href']) ?>"><?= h($action['label']) ?></a></div>
  <?php endforeach; ?>
  <?php if(count($actionRows)>4): ?><details><summary>Show <?= count($actionRows)-4 ?> more actions</summary><?php foreach(array_slice($actionRows,4) as $action): ?><div class="cna-row"><div class="grow"><b><?= h($action['title']) ?></b><p class="mut sm"><?= h($action['detail']) ?></p></div><a class="sl-btn ghost sm" href="<?= h($action['href']) ?>"><?= h($action['label']) ?></a></div><?php endforeach; ?></details><?php endif; ?>
</section>
