<?php
/**
 * Live SLA monitor on a ticket: first response, next reply and resolution.
 * Expects $sv = $d['slaViz'] and $sla = $d['sla']. Every figure here is also
 * recomputed in the browser (dataJs/sl/cs_ticket.js, slaTick) so the clocks
 * keep moving without a reload; the PHP gives the first paint.
 */
if (!function_exists('sl_csDur')) {
    function sl_csDur(int $s): string
    {
        $s = abs($s);
        if ($s < 60) return 'under 1 min';
        if ($s < 3600) return floor($s / 60) . ' min';
        if ($s < 86400) { $m = floor(($s % 3600) / 60); return floor($s / 3600) . 'h' . ($m ? ' ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm' : ''); }
        $hh = floor(($s % 86400) / 3600);
        return floor($s / 86400) . 'd' . ($hh ? ' ' . $hh . 'h' : '');
    }

    /** The figures one clock card shows. Mirrored by slaClock() in cs_ticket.js. */
    function sl_csClockView(array $c, string $kind, int $now): array
    {
        $paused = !empty($c['isPaused']) && !$c['end'];
        $t = $c['end'] ?: $now;
        $span = max(60, $c['due'] - $c['start']);
        $used = ($t - $c['start']) / $span;
        $scale = max($span, $t - $c['start']) * 1.0;
        $tone = $c['end'] ? ($t <= $c['due'] ? 'ok' : 'bad') : ($paused ? 'paused' : ($t > $c['due'] ? 'bad' : ($used >= .75 ? 'warn' : 'ok')));
        $hm = fn($ts) => date('D H:i', $ts);
        if ($c['end']) {
            $big = sl_csDur($t - $c['start']);
            $sub = ($kind === 'first' ? 'Replied ' : 'Resolved ') . date('M j, H:i', $t) . ' · target ' . sl_csDur($span);
            $pill = $t <= $c['due'] ? ['Met', 'ok'] : ['Late by ' . sl_csDur($t - $c['due']), 'bad'];
        } elseif ($paused) {
            $big = 'Paused';
            $sub = 'Clock stopped while we wait on the customer · ' . sl_csDur($c['due'] - $now) . ' left';
            $pill = ['Paused', 'info'];
        } elseif ($t > $c['due']) {
            $big = sl_csDur($t - $c['due']) . ' over';
            $sub = 'Was due ' . $hm($c['due']) . ' · open ' . sl_csDur($t - $c['start']);
            $pill = ['Breached', 'bad'];
        } else {
            $big = sl_csDur($c['due'] - $t) . ' left';
            $sub = ($kind === 'first' ? 'Waiting ' : 'Open ') . sl_csDur($t - $c['start']) . ' · due ' . $hm($c['due']);
            $pill = $used >= .75 ? ['At risk', 'warn'] : ['On track', 'ok'];
        }
        return ['tone' => $tone, 'pct' => (int) round(min(1, $used) * 100), 'big' => $big, 'sub' => $sub, 'pill' => $pill,
            'fill' => round(min(1, ($t - $c['start']) / $scale) * 100, 2), 'tgt' => round($span / $scale * 100, 2)];
    }

    function sl_csRing(int $pct, string $label): string
    {
        $c = 2 * M_PI * 26;
        return '<svg class="tk-sl-ring" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="26" class="bg"/><circle cx="32" cy="32" r="26" class="arc" data-sla-arc stroke-dasharray="' . round($c, 2) . '" stroke-dashoffset="' . round($c * (1 - $pct / 100), 2) . '"/></svg><b class="tk-sl-ringv" data-sla-pct>' . h($label) . '</b>';
    }
}
$now = (int) $sv['now'];
$f = $sv['first'];
$r = $sv['resolve'];
$n = $sv['next'];
$fv = sl_csClockView($f, 'first', $now);
$rv = sl_csClockView($r, 'resolve', $now);
$clockAttrs = fn($c, $kind) => 'data-sla-clock="' . $kind . '" data-start="' . (int) $c['start'] . '" data-due="' . (int) $c['due'] . '" data-end="' . (int) $c['end'] . '" data-paused="' . (!empty($c['isPaused']) ? 1 : 0) . '"';
$nTone = $n['mode'] === 'waiting' ? (($now - $n['since']) > $n['target'] * 60 ? 'bad' : (($now - $n['since']) >= $n['target'] * 45 ? 'warn' : 'ok')) : 'calm';
$waited = $n['mode'] === 'waiting' ? $now - $n['since'] : 0;
$nPct = $n['mode'] === 'waiting' ? (int) round(min(1, $waited / ($n['target'] * 60)) * 100) : 100;
// Bars share one scale, capped at 2.5x the target so a single slow reply doesn't flatten the rest.
$scaleMax = max(1, min(max($n['target'], (int) ($n['worst'] ?? 0)), (int) ceil($n['target'] * 2.5)));
?>
<div class="tk-sla" data-sla data-now="<?= $now ?>" aria-label="Service level monitor">
  <section class="tk-sl-card t-<?= h($fv['tone']) ?>" <?= $clockAttrs($f, 'first') ?>>
    <header><span class="tk-sl-ic"><i class="ic ic-sm i-reply" aria-hidden="true"></i></span><b>First response</b><span class="mut sm">target <?= h(sl_csDur($f['target'] * 60)) ?></span><span class="grow"></span><span class="ov-pill <?= h($fv['pill'][1]) ?>" data-sla-pill><?= h($fv['pill'][0]) ?></span></header>
    <div class="tk-sl-body"><div class="tk-sl-ringw"><?= sl_csRing($fv['pct'], $fv['pct'] . '%') ?></div><div class="col"><b class="tk-sl-big" data-sla-big><?= h($fv['big']) ?></b><small class="mut" data-sla-sub><?= h($fv['sub']) ?></small></div></div>
    <div class="tk-sl-rule" role="img" aria-label="Time to first response against the target"><i class="fill" data-sla-fill style="width:<?= $fv['fill'] ?>%"></i><i class="tgt" data-sla-tgt style="left:<?= $fv['tgt'] ?>%"></i></div>
    <div class="tk-sl-axis"><span>Opened <?= date('H:i', $f['start']) ?></span><span>Target <?= date('H:i', $f['due']) ?></span></div>
  </section>

  <section class="tk-sl-card next t-<?= h($nTone) ?> m-<?= h($n['mode']) ?>" data-sla-next data-mode="<?= h($n['mode']) ?>" data-since="<?= (int) $n['since'] ?>" data-target="<?= (int) $n['target'] ?>" data-last="<?= (int) $n['lastAgent'] ?>">
    <header><span class="tk-sl-ic"><?php if ($n['mode'] === 'waiting'): ?><span class="tk-sl-pulse" aria-hidden="true"></span><?php else: ?><i class="ic ic-sm i-<?= $n['mode'] === 'customer' ? 'hourglass' : 'message' ?>" aria-hidden="true"></i><?php endif; ?></span><b>Next reply</b><span class="mut sm">within <?= h(sl_csDur($n['target'] * 60)) ?></span><span class="grow"></span>
      <span class="ov-pill <?= ['waiting' => $nTone === 'bad' ? 'bad' : ($nTone === 'warn' ? 'warn' : 'warn'), 'customer' => 'info', 'idle' => 'ok', 'done' => ''][$n['mode']] ?>" data-sla-pill><?= h(['waiting' => $nTone === 'bad' ? 'Overdue' : 'Customer waiting', 'customer' => 'With customer', 'idle' => 'Nothing pending', 'done' => 'Closed'][$n['mode']]) ?></span></header>
    <div class="tk-sl-body">
      <?php if ($n['mode'] === 'waiting'): ?>
        <div class="tk-sl-ringw"><?= sl_csRing($nPct, $nPct . '%') ?></div>
        <div class="col"><b class="tk-sl-big"><span data-sla-count><?= h(sl_csDur($waited)) ?></span> <small class="mut">waiting</small></b><small class="mut" data-sla-sub><?= $waited > $n['target'] * 60 ? h(sl_csDur($waited - $n['target'] * 60)) . ' past the reply target' : h(sl_csDur($n['target'] * 60 - $waited)) . ' left to reply · since ' . date('H:i', $n['since']) ?></small></div>
      <?php elseif ($n['mode'] === 'customer'): ?>
        <div class="tk-sl-calm c-sky"><i class="ic i-hourglass" aria-hidden="true"></i></div>
        <div class="col"><b class="tk-sl-big">Ball with customer</b><small class="mut"><?= $n['since'] ? 'Our last reply ' . h(sl_ago(date('Y-m-d H:i:s', $n['since']))) . ($n['lastBy'] ? ' by ' . h($n['lastBy']) : '') : 'Status is “waiting on customer”' ?> · our clock is resting</small></div>
      <?php elseif ($n['mode'] === 'idle'): ?>
        <div class="tk-sl-calm c-green"><i class="ic i-check" aria-hidden="true"></i></div>
        <div class="col"><b class="tk-sl-big">All caught up</b><small class="mut"><?= $n['lastAgent'] ? 'Last reply ' . h(sl_ago(date('Y-m-d H:i:s', $n['lastAgent']))) . ($n['lastBy'] ? ' by ' . h($n['lastBy']) : '') : 'No customer message is waiting' ?></small></div>
      <?php else: ?>
        <div class="tk-sl-calm"><i class="ic i-check" aria-hidden="true"></i></div>
        <div class="col"><b class="tk-sl-big">Ticket closed</b><small class="mut">No reply is owed on a resolved ticket</small></div>
      <?php endif; ?>
    </div>
    <div class="tk-sl-bars" role="img" aria-label="How long each customer message waited for our reply in this chat">
      <?php if ($n['gaps']): ?>
        <div class="tk-sl-barsw"><i class="tgtl" style="bottom:<?= round($n['target'] / $scaleMax * 100, 1) ?>%" title="Target <?= h(sl_csDur($n['target'] * 60)) ?>"></i><?php foreach ($n['gaps'] as $g): ?><i class="b <?= $g['m'] > $n['target'] ? 'late' : '' ?>" style="height:<?= max(6, round(min(1, $g['m'] / $scaleMax) * 100, 1)) ?>%" title="<?= h($g['at'] . ' · ' . $g['by'] . ' replied in ' . sl_csDur($g['m'] * 60)) ?>"></i><?php endforeach; ?><?php if ($n['mode'] === 'waiting'): ?><i class="b live" data-sla-livebar style="height:<?= max(6, round(min($scaleMax, $waited / 60) / $scaleMax * 100, 1)) ?>%" title="Waiting now"></i><?php endif; ?></div>
        <div class="tk-sl-axis"><span>Avg <?= h(sl_csDur((int) $n['avg'] * 60)) ?> · slowest <?= h(sl_csDur((int) $n['worst'] * 60)) ?></span><span><?= (int) $n['met'] ?>/<?= count($n['gaps']) ?> on time</span></div>
      <?php else: ?>
        <div class="tk-sl-axis"><span>No replies yet in this chat</span><span>Reply times show here</span></div>
      <?php endif; ?>
    </div>
  </section>

  <section class="tk-sl-card t-<?= h($rv['tone']) ?>" <?= $clockAttrs($r, 'resolve') ?>>
    <header><span class="tk-sl-ic"><i class="ic ic-sm i-flag" aria-hidden="true"></i></span><b>Resolution</b><span class="mut sm">target <?= h(sl_csDur($r['target'] * 60)) ?><?= strpos((string) $sla['policy'], 'provisional') !== false ? ' · provisional' : '' ?></span><span class="grow"></span><span class="ov-pill <?= h($rv['pill'][1]) ?>" data-sla-pill><?= h($rv['pill'][0]) ?></span></header>
    <div class="tk-sl-body"><div class="tk-sl-ringw"><?= sl_csRing($rv['pct'], $rv['pct'] . '%') ?></div><div class="col"><b class="tk-sl-big" data-sla-big><?= h($rv['big']) ?></b><small class="mut" data-sla-sub><?= h($rv['sub']) ?></small></div></div>
    <div class="tk-sl-rule zones" role="img" aria-label="Time open against the resolution target"><i class="zone" style="left:<?= round($rv['tgt'] * .75, 2) ?>%;width:<?= round($rv['tgt'] * .25, 2) ?>%" data-sla-zone></i><i class="fill" data-sla-fill style="width:<?= $rv['fill'] ?>%"></i><i class="tgt" data-sla-tgt style="left:<?= $rv['tgt'] ?>%"></i></div>
    <div class="tk-sl-axis"><span>Opened <?= date('M j, H:i', $r['start']) ?></span><span><?= $r['paused'] ? 'Paused ' . h(sl_csDur($r['paused'] * 60)) . ' · ' : '' ?>Due <?= date('M j, H:i', $r['due']) ?></span></div>
  </section>
</div>
