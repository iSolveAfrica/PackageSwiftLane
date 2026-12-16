<?php
/**
 * Security & people card on the DevOps overview (data: sl_secopsPosture in helpers/secops.php).
 * Links each figure to the page behind it: Security Center tabs, System logs, Activity monitor.
 * Expects $sec.
 */
if (empty($sec)) return;
$sc = $sec['score'];
$pct = is_array($sc) && $sc['total'] ? (int) round($sc['pass'] / $sc['total'] * 100) : null;
$tone = $pct === null ? 'info' : (!empty($sc['bad']) ? 'bad' : ($pct < 100 ? 'warn' : 'ok'));
$peak = max(1, ...array_map(fn($t) => $t[1] + $t[2], $sec['trend'] ?: [['', 1, 0]]));
$on = $sec['online'];
?>
<section class="dvx-card so-sec" aria-labelledby="so-sec-h">
  <div class="dvx-ch"><div><h2 class="dvx-ct" id="so-sec-h">Security &amp; people</h2><p class="dvx-cs">Security checks, sign-ins, protected areas and who is on the platform now</p></div><a class="dvx-link" href="security_center.php">Security Center</a></div>
  <div class="so-sec-grid">
    <a class="so-sec-t t-<?= $tone ?>" href="security_center.php#checks">
      <span class="so-ring" style="--p:<?= (int) ($pct ?? 0) ?>"><b><?= $pct === null ? '—' : $pct . '%' ?></b></span>
      <span class="col"><small>Security score</small><b><?= is_array($sc) ? (int) $sc['pass'] . ' of ' . (int) $sc['total'] . ' checks' : 'Not measured' ?></b><em><?= is_array($sc) && $sc['bad'] ? (int) $sc['bad'] . ' need action now' : 'Open the checks' ?></em></span>
    </a>
    <a class="so-sec-t" href="security_center.php#signins">
      <span class="col grow"><small>Sign-ins · 24 h</small><b><?= sl_num($sec['ok24']) ?> <span class="ok">ok</span> · <?= sl_num($sec['fail24']) ?> <span class="<?= $sec['fail24'] ? 'bad' : '' ?>">failed</span></b>
      <span class="so-mini" role="img" aria-label="Sign-ins over 14 days"><?php foreach ($sec['trend'] as [$lbl, $ok, $bad]): ?><i title="<?= h($lbl) ?>: <?= $ok ?> ok, <?= $bad ?> failed"><u style="height:<?= round($bad / $peak * 100) ?>%"></u><s style="height:<?= round($ok / $peak * 100) ?>%"></s></i><?php endforeach; ?></span>
      <em><?= sl_num($sec['denied24']) ?> actions denied by permissions</em></span>
    </a>
    <a class="so-sec-t" href="<?= h(sl_route('SystemLogs')) ?>?q=protected">
      <span class="so-sec-ic"><i class="ic ic-sm i-lock" aria-hidden="true"></i></span>
      <span class="col"><small>Protected areas · 24 h</small><b><?= sl_num($sec['unlocks']) ?> unlocks</b><em class="<?= $sec['unlockFail'] ? 'bad' : '' ?>"><?= sl_num($sec['unlockFail']) ?> wrong passwords</em></span>
    </a>
    <a class="so-sec-t" href="<?= h(sl_route('Monitor')) ?>">
      <span class="so-sec-ic live"><i class="ic ic-sm i-eye" aria-hidden="true"></i></span>
      <span class="col"><small>Online now</small><b><?= sl_num(array_sum($on)) ?> people</b><em><?= sl_num($on['staff']) ?> staff · <?= sl_num($on['customer']) ?> customers · <?= sl_num($on['visitor']) ?> visitors</em></span>
    </a>
  </div>
  <?php if ($sec['ips']): ?>
    <div class="so-ips"><span>Most failed sign-ins by IP (24 h)</span><?php foreach ($sec['ips'] as [$ip, $n]): ?><a class="mono" href="security_center.php?q=<?= urlencode($ip) ?>#signins"><?= h($ip) ?> <b><?= $n ?></b></a><?php endforeach; ?></div>
  <?php endif; ?>
</section>
