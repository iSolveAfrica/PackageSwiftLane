<?php
/**
 * DevMirror (dark): Live mirror (dev_mirror.php, helpers/live_mirror.php). Staging's business data follows live's
 * database every 15 minutes until the move; settings, keys, roles, staff, security and developer data stay staging's.
 * Writes: ajax/sl/dev_mirror_ajax.php (owner only for changes; password for connection, switch on, run, final sync).
 */
if (!isset($d)) { $d = []; }
$s = $d['state'];
$on = !empty($s['enabled']);
$own = !empty($d['owner']) && empty($d['demo']);
$last = $s['last'] ?: null;
$nf = fn($v) => number_format((int) $v);
$A = 'ajax/sl/dev_mirror_ajax.php';
$acts = ['mirror' => ['Follows live', 'good'], 'keep' => ['Staging\'s own', ''], 'here' => ['Only on staging', ''], 'live' => ['Only on live', 'warn'], 'blocked' => ['Cannot mirror', 'warn']];
$order = ['blocked' => 0, 'live' => 1, 'mirror' => 2, 'keep' => 3, 'here' => 4];
$plan = $d['plan'];
uksort($plan, fn($a, $b) => [$order[$plan[$a]['action']] ?? 9, $a] <=> [$order[$plan[$b]['action']] ?? 9, $b]);
$dplEnd = sl_dplSubnav('database', $user);
?>
<style>#lm-plan tr.lm-fold{display:none}#lm-plan tbody.lm-all tr.lm-fold{display:table-row}</style>
<div class="dp">
<div class="sl-head"><div><h1 class="sl-title">Live mirror</h1><p class="sl-lede">Until this staging site becomes the live one, its shipments, customers, payments and tracking follow the live site's database every 15 minutes</p></div>
<div class="row g8 wrap"><a class="sl-btn ghost sm" href="<?= h(sl_route('DevPostal')) ?>"><i class="ic ic-sm i-database" aria-hidden="true"></i>Postal recovery</a></div></div>

<?php if (!empty($d['demo'])): ?><div class="dp-note bad"><i class="ic i-lock" aria-hidden="true"></i><span>Demo mode: the live mirror is switched off.</span></div><?php endif; ?>
<?php if (!$d['owner']): ?><div class="dp-note"><i class="ic i-lock" aria-hidden="true"></i><span>You can follow the mirror here. Only the console owner can set it up or switch it on and off, because it rewrites customer accounts.</span></div><?php endif; ?>

<div class="dp-psgrid">
<div class="dp-ps <?= $on ? 'good' : '' ?>"><span>Live mirror</span><b><?= $on ? 'On' : 'Off' ?></b><small><?= $on ? 'every 15 minutes since ' . h(sl_ago($s['enabledAt'])) . ($s['stopAt'] ? ' · stops ' . h($s['stopAt']) : '') : h($s['stopped'] ?: 'not switched on yet') ?></small></div>
<div class="dp-ps <?= $last && $last['status'] !== 'ok' ? 'warn' : '' ?>"><span>Last run</span><b><?= $d['running'] ? 'Running…' : ($last ? h(ucfirst($last['status'])) : '—') ?></b><small><?= $last ? h(sl_ago($last['at'])) . ' · ' . h(mb_strimwidth((string) $last['message'], 0, 140, '…')) : 'no run yet' ?></small></div>
<div class="dp-ps <?= $d['hold'] ? 'good' : '' ?>"><span>Messages to customers</span><b><?= $d['hold'] ? 'Held' : 'Sent normally' ?></b><small><?= $d['hold'] ? 'nothing goes to live customers from staging; staff messages and login codes still go out' : 'held automatically while live\'s data is here' ?></small></div>
<div class="dp-ps <?= $on && !$d['cron'] ? 'warn' : '' ?>"><span>Schedule</span><b><?= $d['cron'] ? 'Cron' : 'Page visits' ?></b><small><?= $d['cron'] ? 'last cron run ' . h(sl_ago($d['cron']['started_at'])) : 'no cron yet: runs after staff pages, at most every 15 minutes. Add the cron line below for steady runs.' ?></small></div>
</div>

<section class="dp-card" id="lm-how"><div class="dp-ch"><div><h2 class="dp-ct">How it works</h2></div></div>
<ul class="dp-steps sm">
<li><b>Live → staging only.</b> Live's database is opened read-only. Nothing is ever written to live.</li>
<li><b>Follows live:</b> every table both sites have: shipments, tracking, addresses, packages, consolidations, payments, invoices, customers, drivers and the rest. New, changed and removed rows are copied; anything typed on staging in these tables is replaced by live's data. Columns only staging has keep their values.</li>
<li><b>Staging's own:</b> settings and keys of this site, message templates, roles and permissions, staff accounts, message queues, campaigns and automations, security, audit and developer data, and every table only staging has.</li>
<li><b>Staff accounts:</b> staging's admins and employees are never changed or removed, even when live has someone else under the same ID (shown as a clash). A live account whose role is a staff role here is not copied. Passkeys, tokens and trusted devices of accounts that now follow live are removed.</li>
<li><b>Safety:</b> <span>a full backup before the very first run, kept outside the usual rotation<?= !empty($s['firstBackup']['file']) ? ' (<span class="mono">' . h($s['firstBackup']['file']) . '</span>)' : '' ?>; each table in its own transaction, rolled back on any error; messages to customers held whenever live's data is here, also after switching off (staff messages and one-time codes still go out; queued ones are cancelled, not sent late).</span></li>
<li><b>At the move it stops by itself</b> <span>when this app's address changes (now <span class="mono"><?= h($d['appUrl'] ?: '—') ?></span>) or it is opened at another domain, at the stop time, or with “Final sync and stop”. After a move it never runs again, by hand either, unless it is switched on again.</span></li>
</ul></section>

<div class="dp-split">
<div class="col g16">
<section class="dp-card" id="lm-conn"><div class="dp-ch"><div><h2 class="dp-ct">1 · Live's database</h2><div class="dp-sub">Cloudways: the live application → Access details → MySQL access. Same server, so the host is localhost.</div></div>
<?php if ($s['database'] !== '' && $s['hasPass']): ?><span class="dp-guard ok"><i class="ic ic-sm i-check" aria-hidden="true"></i>Saved · <?= h($s['database']) ?></span><?php endif; ?></div>
<?php if (!$d['canSeal']): ?><div class="dp-note bad"><i class="ic i-alert" aria-hidden="true"></i><span>This server cannot seal a password yet. Set <span class="mono">CDP_APP_KEY</span> in config/config.php, or create the private folder <span class="mono">swiftlane_private</span> next to the web root.</span></div><?php endif; ?>
<?php if ($own): ?>
<form class="col g10" data-sl-form data-sl-reload action="<?= h($A) ?>" method="post" autocomplete="off"><input type="hidden" name="op" value="lm_save">
<div class="grid cols2" style="gap:10px"><label class="sl-field"><span class="sl-lab">Host</span><input class="sl-in mono" name="host" value="<?= h($s['host'] ?: 'localhost') ?>" required></label><label class="sl-field"><span class="sl-lab">Port</span><input class="sl-in mono" name="port" value="<?= (int) ($s['port'] ?: 3306) ?>" inputmode="numeric" required></label>
<label class="sl-field"><span class="sl-lab">Live's database name</span><input class="sl-in mono" name="database" value="<?= h($s['database']) ?>" required></label><label class="sl-field"><span class="sl-lab">Live's database user</span><input class="sl-in mono" name="username" value="<?= h($s['username']) ?>" required></label>
<label class="sl-field"><span class="sl-lab">Live's database password</span><input class="sl-in" type="password" name="main_password" autocomplete="new-password" placeholder="<?= $s['hasPass'] ? 'saved: leave empty to keep it' : '' ?>"></label>
<label class="sl-field"><span class="sl-lab">Your password</span><input class="sl-in" type="password" name="password" autocomplete="current-password" required></label></div>
<div class="row g10 wrap"><button type="submit" class="sl-btn"><i class="ic ic-sm i-database" aria-hidden="true"></i>Save and test</button><span class="mut sm grow">The password is sealed on this server and never shown again. The connection only reads.</span>
<?php if ($s['database'] !== ''): ?><button type="button" class="sl-btn ghost sm" data-sl-action="<?= h($A) ?>" data-p-op="lm_forget" data-sl-confirm="Forget live's connection and switch the mirror off?">Forget</button><?php endif; ?></div></form>
<?php else: ?><div class="dp-kv"><span>Database</span><b class="mono"><?= h($s['database'] ?: 'not set') ?></b><span>User</span><b class="mono"><?= h($s['username'] ?: '—') ?></b></div><?php endif; ?>
</section>

<section class="dp-card <?= $on ? '' : 'danger' ?>" id="lm-switch"><div class="dp-ch"><div><h2 class="dp-ct">2 · <?= $on ? 'Running' : 'Switch on' ?></h2><div class="dp-sub"><?= $on ? 'Staging follows live every 15 minutes. Switch off, or do a final sync when you move.' : 'Replaces staging\'s shipments, customers and the other business data with live\'s, then keeps them in step.' ?></div></div></div>
<?php if ($own && $s['database'] !== ''): ?>
<?php if (!$on): ?>
<form class="col g10" data-sl-form data-sl-reload action="<?= h($A) ?>" method="post"><input type="hidden" name="op" value="lm_on">
<div class="row g12 wrap" style="align-items:flex-end"><label class="sl-field"><span class="sl-lab">Stop by itself at (optional)</span><input class="sl-in" type="datetime-local" name="stop_at"></label>
<label class="sl-field grow"><span class="sl-lab">Your password</span><input class="sl-in" type="password" name="password" autocomplete="current-password" required></label>
<button type="submit" class="sl-btn"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Switch on</button></div>
<?php if (!empty($s['moved'])): ?><span class="sl-note warn sm">It stopped because this copy was moved: <?= h($s['moved']) ?>. Switch on again only if this is still the staging site.</span><?php endif; ?>
<span class="mut sm"><?= empty($s['firstBackup']) ? 'A full backup of staging is taken first.' : 'The backup from before the first switch-on is kept.' ?> Anything entered on staging in the tables that follow live will be replaced.</span></form>
<?php if ($d['hold']): ?>
<details class="dp-li" style="display:block"><summary class="sm fw5" style="cursor:pointer">Let messages to customers go out again</summary>
<span class="mut sm">Only when staging no longer holds live's customers (for example after restoring the backup from before the mirror). After the move the hold ends by itself.</span>
<form class="row g8 wrap" data-sl-form data-sl-reload action="<?= h($A) ?>" method="post"><input type="hidden" name="op" value="lm_release"><input class="sl-in grow" type="password" name="password" placeholder="Your password" autocomplete="current-password" required aria-label="Your password"><button type="submit" class="sl-btn ghost sm">Let messages go out</button></form></details>
<?php endif; ?>
<?php else: ?>
<div class="row g10 wrap"><button type="button" class="sl-btn ghost" data-sl-action="<?= h($A) ?>" data-p-op="lm_off" data-sl-confirm="Switch the live mirror off? Staging stops following live. Messages to live's customers stay held until you let them go out."><i class="ic ic-sm i-x" aria-hidden="true"></i>Switch off</button></div>
<?php endif; ?>
<details class="dp-pssrc"><summary><b>Run now</b><span class="mut sm">Without waiting for the next 15 minutes</span></summary>
<form class="row g8 wrap" data-sl-form data-sl-reload action="<?= h($A) ?>" method="post"><input type="hidden" name="op" value="lm_run"><input class="sl-in grow" type="password" name="password" placeholder="Your password" autocomplete="current-password" required aria-label="Your password"><button type="submit" class="sl-btn sm">Run now</button></form></details>
<details class="dp-pssrc"><summary><b>Final sync and stop</b><span class="mut sm">On the day you move staging to the live domain</span></summary>
<p class="mut sm">Put the live site in maintenance first so nothing new comes in, run this, then point the domain at staging. The mirror switches itself off when the sync finishes (and also when this app's address changes).</p>
<form class="row g8 wrap" data-sl-form data-sl-reload action="<?= h($A) ?>" method="post"><input type="hidden" name="op" value="lm_final"><input class="sl-in grow" type="password" name="password" placeholder="Your password" autocomplete="current-password" required aria-label="Your password"><button type="submit" class="sl-btn sm">Final sync and stop</button></form></details>
<?php elseif ($s['database'] === ''): ?><span class="mut sm">Save live's database first.</span><?php endif; ?>
<div class="col g4"><span class="sl-lab">Cron (Cloudways → staging application → Cron Job Management → Add, every 15 minutes)</span><pre class="dp-pre" data-dp-copy><?= h($d['cronLine']) ?></pre></div>
</section>
</div>

<div class="col g16">
<section class="dp-card" id="lm-runs"><div class="dp-ch"><div><h2 class="dp-ct">Runs</h2><div class="dp-sub">Newest first</div></div></div>
<?php if (!$d['runs']): ?><div class="sl-empty">No run yet.</div><?php endif; ?>
<?php foreach ($d['runs'] as $r): $det = array_filter($r['detail'], fn($k) => $k !== '_backup', ARRAY_FILTER_USE_KEY); ?>
<details class="dp-li" style="display:block"><summary class="row g8" style="cursor:pointer;list-style:none"><i class="ic ic-sm i-<?= $r['status'] === 'ok' ? 'check' : ($r['status'] === 'running' ? 'refresh' : 'alert') ?>" aria-hidden="true"></i>
<span class="col grow" style="min-width:0"><span class="sm fw5">#<?= (int) $r['id'] ?> · <?= h(ucfirst($r['status'])) ?> · +<?= $nf($r['inserted']) ?> / ~<?= $nf($r['updated']) ?> / −<?= $nf($r['deleted']) ?><?= $r['errors'] ? ' · ' . (int) $r['errors'] . ' failed' : '' ?></span>
<span class="mut sm"><?= h(sl_ago($r['started_at'])) ?> · <?= h(['cron' => 'cron', 'page' => 'after a page visit', 'manual' => 'by ' . (trim((string) $r['who']) ?: 'hand'), 'final' => 'final sync by ' . (trim((string) $r['who']) ?: 'hand')][$r['trigger_by']] ?? $r['trigger_by']) ?><?= $r['finished_at'] ? ' · ' . max(0, strtotime($r['finished_at']) - strtotime($r['started_at'])) . ' s' : '' ?></span></span></summary>
<div class="col g4" style="padding:8px 0 4px 26px"><span class="sm"><?= h((string) $r['message']) ?></span>
<?php if (!empty($r['detail']['_backup']['file'])): ?><span class="mut sm">Backup first: <span class="mono"><?= h($r['detail']['_backup']['file']) ?></span></span><?php endif; ?>
<?php foreach ($det as $t => $x): ?><span class="sm mono" style="overflow-wrap:anywhere"><?= h($t) ?>: +<?= $nf($x['ins']) ?> ~<?= $nf($x['upd']) ?> −<?= $nf($x['del']) ?><?= $x['kept'] ? ' · ' . $nf($x['kept']) . ' staff kept' : '' ?><?= $x['conflicts'] ? ' · ' . $nf($x['conflicts']) . ' clash' : '' ?><?= $x['error'] !== '' ? ' · rolled back: ' . h($x['error']) : '' ?></span>
<?php foreach ($x['samples'] as $sm): ?><span class="mut sm" style="padding-left:12px"><?= h($sm) ?></span><?php endforeach; ?><?php endforeach; ?></div></details>
<?php endforeach; ?>
</section>
</div>
</div>

<section class="dp-card flush" id="lm-plan"><div class="dp-ch pad"><div><h2 class="dp-ct">Tables</h2><div class="dp-sub"><?php if ($d['planAt']): ?><?= $nf($d['counts']['mirror'] ?? 0) ?> follow live · <?= $nf($d['counts']['keep'] ?? 0) ?> staging's own · <?= $nf($d['counts']['here'] ?? 0) ?> only on staging<?= !empty($d['counts']['live']) ? ' · ' . $nf($d['counts']['live']) . ' only on live' : '' ?><?= !empty($d['counts']['blocked']) ? ' · ' . $nf($d['counts']['blocked']) . ' cannot mirror' : '' ?> · checked <?= h(sl_ago($d['planAt'])) ?><?php else: ?>Save live's database to see what each table gets<?php endif; ?></div></div>
<?php if ($s['database'] !== ''): ?><button type="button" class="sl-btn ghost sm" data-sl-action="<?= h($A) ?>" data-p-op="lm_plan"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Refresh plan</button><?php endif; ?></div>
<?php if ($plan): ?><div class="sl-tw"><table class="sl-table"><thead><tr><th>Table</th><th>Gets</th><th>Why</th><th class="num">Rows live ≈</th><th class="num">Rows here ≈</th><?php if ($own): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php $folded = false; foreach ($plan as $t => $p): [$lab, $cls] = $acts[$p['action']] ?? [$p['action'], '']; $ovr = $s['tables'][$t] ?? '';
if (!$folded && in_array($p['action'], ['keep', 'here'], true)): $folded = true; ?>
<tr><td colspan="<?= $own ? 6 : 5 ?>"><button type="button" class="sl-btn ghost sm" onclick="this.closest('tbody').classList.add('lm-all');this.closest('tr').remove()">Show the tables that stay staging's own (<?= $nf(($d['counts']['keep'] ?? 0) + ($d['counts']['here'] ?? 0)) ?>)</button></td></tr>
<?php endif; ?>
<tr<?= $folded ? ' class="lm-fold"' : '' ?>><td class="mono sm"><?= h($t) ?></td><td><span class="dp-guard <?= $cls === 'good' ? 'ok' : ($cls === 'warn' ? 'bad' : '') ?>"><?= h($lab) ?></span></td><td class="sm mut"><?= h($p['why']) ?></td>
<td class="num sm"><?= $p['liveRows'] === null ? '—' : $nf($p['liveRows']) ?></td><td class="num sm"><?= $p['hereRows'] === null ? '—' : $nf($p['hereRows']) ?></td>
<?php if ($own): ?><td class="sm"><?php if ($p['action'] === 'mirror'): ?><button type="button" class="sl-btn ghost sm" data-sl-action="<?= h($A) ?>" data-p-op="lm_table" data-p-table="<?= h($t) ?>" data-p-to="keep">Keep staging's</button>
<?php elseif ($p['action'] === 'keep'): ?><button type="button" class="sl-btn ghost sm" data-sl-action="<?= h($A) ?>" data-p-op="lm_table" data-p-table="<?= h($t) ?>" data-p-to="<?= $ovr === 'keep' ? 'default' : 'mirror' ?>"><?= $ovr === 'keep' ? 'Back to default' : 'Follow live' ?></button><?php endif; ?></td><?php endif; ?></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
</div>
<?= $dplEnd ?>
