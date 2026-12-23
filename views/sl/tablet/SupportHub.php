<?php
/**
 * T-Care: customer care at a glance (support_hub.php): what is open, who should answer next, who is on now, and the reports of a period.
 * $d = views/sl/data/support.php sl_csHubData(); the period (?days=7|30|90) is sl_csReportsData(). Taking a ticket posts to
 * ajax/support/desk_ajax.php action=update through dataJs/sl/tablet/care.js.
 */
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
require_once CDP_ROOT . '/views/sl/data/support_phone.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js'; // before care.js
include __DIR__ . '/_care.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$inbox = sl_route('CsInbox');
$to = fn(array $q) => sl_route('CsInbox', $q);
if (!$d['ready']): ?>
<?= sl_tabletTop('Customer care') ?><main class="tc"><section class="pn"><?= ca_none('help', 'The support desk is not set up', 'Ask an administrator to switch it on') ?></section></main>
<?php return; endif;
$uid = $d['uid'];
$day = fn(string $sql) => array_values(sl_phHomeDaily($sql, 12));
$open = cdp_csInboxList(['view' => 'all', 'sort' => 'sla'], $uid, 1, 100);
$wait = [];
$whose = ca_names($open['rows']);
foreach ($open['rows'] as $r) {
    if ($r['status'] === 'pending_customer') continue; // the customer has to answer
    $clock = ca_clock($r['sla_first'], $r['sla_resolve']);
    if ($r['customer'] === 'No account') $r['customer'] = $whose[(int) $r['customer_id']] ?? 'No account';
    [$left, $tone] = ca_late(sl_csLeft($clock));
    $a = strtotime($r['created_at']); $b = strtotime((string) ($clock['due'] ?? ''));
    $wait[] = $r + ['left' => $left, 'tone' => $tone, 'late' => $tone === 'dn', 'due' => $b ?: PHP_INT_MAX, 'pct' => $b ? ($tone === 'dn' ? 100 : (int) max(4, min(100, round((time() - $a) / max(1, $b - $a) * 100)))) : 0];
}
usort($wait, fn($x, $y) => $x['due'] <=> $y['due']);
$sets = ['all' => $wait, 'late' => array_filter($wait, fn($r) => $r['late']), 'free' => array_filter($wait, fn($r) => !$r['assignee_id'])];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'all';
$late = count($sets['late']);
$over = (int) (cdp_csInboxCounts($uid)['overdue'] ?? $late); // as the inbox counts it
$waN = sl_pmWaWaiting();
$waOn = ca_open(sl_route('CommsInbox'));
$waOld = $waN && sl_tableExists('cdb_comm_threads') ? sl_scalar("SELECT MIN(last_in_at) FROM cdb_comm_threads WHERE status = 'open'", [], null) : null;
$first = sl_scalar('SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, human_first_response_at)) FROM cdb_cs_tickets WHERE human_first_response_at IS NOT NULL AND created_at >= NOW() - INTERVAL 30 DAY', [], null);
$goal = (int) cdp_csSetting('sla_first_normal', '240');
$happy = sl_row('SELECT SUM(csat_score >= 4) AS p, COUNT(csat_score) AS n FROM cdb_cs_tickets WHERE csat_at >= NOW() - INTERVAL 30 DAY');
$tiles = [
    ['ticket', 'Open tickets', sl_num($open['total']), 'note' => $over ? $over . ' past their time' : 'All in time', 'tone' => $over ? 'dn' : 'up', 'href' => $inbox, 'spark' => $day('SELECT DATE(created_at) d, COUNT(*) n FROM cdb_cs_tickets WHERE created_at >= :from GROUP BY DATE(created_at)')],
    ['whatsapp', 'WhatsApp waiting', sl_num($waN), 'note' => $waOld ? 'Longest ' . sl_csSpanShort($waOld) : 'Nobody waits', 'href' => $waOn, 'spark' => sl_tableExists('cdb_comm_messages') ? $day("SELECT DATE(created_at) d, COUNT(DISTINCT thread_id) n FROM cdb_comm_messages WHERE direction = 'in' AND created_at >= :from GROUP BY DATE(created_at)") : []],
    ['clock', 'First reply', $first === null ? 'None yet' : sl_csMinutes($first), 'note' => 'Target is ' . sl_csMinutes($goal), 'tone' => $first === null ? '' : ($first <= $goal ? 'up' : 'dn'), 'spark' => $day('SELECT DATE(created_at) d, AVG(TIMESTAMPDIFF(MINUTE, created_at, human_first_response_at)) n FROM cdb_cs_tickets WHERE human_first_response_at IS NOT NULL AND created_at >= :from GROUP BY DATE(created_at)')],
    ['star', 'Happy customers', $happy && $happy->n ? round($happy->p / $happy->n * 100) . '%' : 'No ratings', 'note' => $happy && $happy->n ? 'Of ' . sl_num($happy->n) . ' rating' . ((int) $happy->n === 1 ? '' : 's') : 'In 30 days', 'spark' => $day('SELECT DATE(csat_at) d, AVG(csat_score) n FROM cdb_cs_tickets WHERE csat_score IS NOT NULL AND csat_at >= :from GROUP BY DATE(csat_at)')],
];
/* who is on: active in the last ten minutes, with the open tickets each one has */
$names = array_column($d['agents'], 'name', 'id');
$has = [];
foreach (sl_rows("SELECT assignee_id, COUNT(*) AS n FROM cdb_cs_tickets WHERE disposition = 'none' AND status NOT IN ('resolved','closed') AND assignee_id IS NOT NULL GROUP BY assignee_id") as $r) $has[(int) $r->assignee_id] = (int) $r->n;
$on = [$uid => true];
if (sl_tableExists('cdb_activity_log')) foreach (sl_rows('SELECT DISTINCT user_id FROM cdb_activity_log WHERE created_at >= NOW() - INTERVAL 10 MINUTE AND user_id IS NOT NULL') as $r) $on[(int) $r->user_id] = true;
$team = [];
foreach ($names as $id => $name) if (isset($on[$id]) || isset($has[$id])) $team[] = ['name' => $name, 'on' => isset($on[$id]), 'n' => $has[$id] ?? 0];
usort($team, fn($x, $y) => [$y['on'], $y['n']] <=> [$x['on'], $x['n']]);
$onN = count(array_filter($team, fn($t) => $t['on']));
$top = max(1, max(array_column($team, 'n') ?: [1]));
$gee = sl_row('SELECT SUM(ai_turns > 0 OR ai_outcome IS NOT NULL) AS e, SUM((ai_turns > 0 OR ai_outcome IS NOT NULL) AND handover_at IS NULL) AS c FROM cdb_cs_conversations WHERE created_at >= NOW() - INTERVAL 30 DAY');
$geeN = (int) ($gee->e ?? 0);
$hours = trim((string) cdp_csSetting('business_hours', ''));
/* reports */
$_GET['days'] = $_GET['days'] ?? 30;
$rp = sl_csReportsData($user, $core);
$r = $rp['report'];
$sum = array_sum(array_column($rp['topics'], 'n'));
$days = sl_phoneDayGridDays();
$series = [['Tickets', 1, array_values(sl_phHomeDaily('SELECT DATE(created_at) d, COUNT(*) n FROM cdb_cs_tickets WHERE created_at >= :from GROUP BY DATE(created_at)', $days))]];
if ($waOn !== '' && sl_tableExists('cdb_comm_messages')) $series[] = ['WhatsApp chats', 3, array_values(sl_phHomeDaily("SELECT DATE(created_at) d, COUNT(DISTINCT thread_id) n FROM cdb_comm_messages WHERE direction = 'in' AND created_at >= :from GROUP BY DATE(created_at)", $days))];
$grid = ['icon' => 'chart', 'title' => 'Tickets and chats a day', 'type' => 'grid', 'series' => $series];
$people = array_slice(array_filter($r['agents'] ?? [], fn($a) => $a['name'] !== 'Unassigned'), 0, 6);
$rate = sl_rows("SELECT t.csat_score AS s, t.csat_comment AS c, t.contact_name AS who FROM cdb_cs_tickets t WHERE t.csat_score IS NOT NULL ORDER BY t.csat_at DESC LIMIT 4");
$period = [7 => 'Week', 30 => 'Month', 90 => 'Quarter'];
$more = [];
foreach ([['CsRules', 'filter', 'Ticket rules'], ['CsAI', 'ai', $d['king'] . ' for customers'], ['CsChannels', 'cog', 'Support settings'], ['CsReports', 'chart', 'Service reports']] as [$b, $ic, $t]) $more[] = ['icon' => $ic, 'label' => $t, 'href' => sl_route($b)];
$more[] = ['icon' => 'folder', 'label' => 'Support records', 'sub' => 'Calls and follow-ups', 'href' => 'support_records.php'];
$more[] = ['icon' => 'bolt', 'label' => 'Support automations', 'href' => 'support_automations.php'];
$more[] = ['icon' => 'download', 'label' => 'Download the report', 'sub' => 'A table of the chosen period', 'href' => $rp['exportHref'], 'attrs' => 'download'];
$more[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web'])];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $more)));
/** "34 min", "6 h", "2 days" since a time in the database. */
function sl_csSpanShort(string $at): string
{
    $s = max(60, time() - strtotime($at));
    return $s < 3600 ? round($s / 60) . ' min' : ($s < 172800 ? round($s / 3600) . ' h' : round($s / 86400) . ' days');
}
?>
<?= sl_phoneChartCss() ?>
<?= sl_tabletTop('Customer care', implode(' · ', array_filter([$hours, $onN . ' on now'])), sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<a class="tbtn pri" href="' . h($inbox) . '"><i class="ic i-ticket" aria-hidden="true"></i>Open inbox</a>') ?>
<main class="tc"><?= sl_tabletTiles($tiles) ?>
<section class="g"><article class="pn s8 clip" data-tb-part="wait"><div class="ph in ca-wrap"><h2>Needs a reply</h2><?= ca_chips([['all', 'All', count($sets['all'])], ['late', 'Late', $late], ['free', 'Not taken', count($sets['free'])]], 'show', $show, 'Which tickets', [], 'all') ?></div>
<?php foreach (array_slice($sets[$show], 0, 8) as $x): $mine = $x['assignee_id'] === $uid; $who = explode(' ', $x['assignee'])[0]; ?>
<div class="ca-q"><span class="av" aria-hidden="true"><?= h(sl_initials($x['customer'])) ?></span><a class="tx" href="<?= h($to(['sel' => $x['id']])) ?>"><b><?= h($x['subject']) ?></b><small><?= h($x['customer'] . ' · ' . ca_channel($x['channel'])) ?></small></a><span><small class="lt <?= $x['tone'] ?>"><?= h($x['left'] !== '' ? $x['left'] : 'No limit') ?></small><span class="bar"><i class="<?= $x['late'] ? 'r1' : '' ?>" style="width:<?= $x['pct'] ?>%"></i></span></span><span class="rowx" style="gap:8px"><?php if ($x['assignee_id']): ?><a class="tbtn" href="<?= h($to(['sel' => $x['id']])) ?>" aria-label="<?= h(($mine ? 'You have' : $x['assignee'] . ' has') . ' this ticket') ?>"><?= h($mine ? 'Yours' : $who) ?></a><?php else: ?><button type="button" class="tbtn" data-tk-set="assignee_id" data-value="<?= $uid ?>" data-id="<?= $x['id'] ?>" aria-label="<?= h('Take ' . $x['subject']) ?>">Take it</button><?php endif; ?><a class="mx-ib" href="<?= h($to(['sel' => $x['id']])) ?>" aria-label="<?= h('Reply to ' . $x['customer']) ?>"><i class="ic i-reply" aria-hidden="true"></i></a></span></div>
<?php endforeach; ?>
<?php if (!$sets[$show]): echo ca_none('check', $show === 'all' ? 'Nobody is waiting' : ($show === 'late' ? 'Nothing is late' : 'Every ticket has somebody')); elseif (count($sets[$show]) > 8): ?><a class="ca-all" href="<?= h($to($show === 'free' ? ['view' => 'unassigned'] : ['sort' => 'sla'])) ?>">See all <?= count($sets[$show]) ?></a><?php endif; ?></article>
<div class="col s4 ca-two"><article class="pn clip"><div class="ph in"><h2>On now</h2><?php if ($u = ca_open(sl_route('Attendance'))): ?><a class="lk" href="<?= h($u) ?>">Shifts</a><?php endif; ?></div><div class="ca-team"><?php foreach (array_slice($team, 0, 5) as $t): ?><div class="rowx"><span class="av" style="width:40px;height:40px" aria-hidden="true"><?= h(sl_initials($t['name'])) ?><?= $t['on'] ? '<i class="dot"></i>' : '' ?></span><div style="flex:1;min-width:0"><div class="rowx" style="font-size:14.5px"><b style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($t['name']) ?></b><span class="push" style="color:var(--muted);white-space:nowrap"><?= $t['n'] ?> open<?= $t['on'] ? '' : ', away' ?></span></div><div class="bar" style="margin-top:7px"><i style="width:<?= round($t['n'] / $top * 100) ?>%"></i></div></div></div><?php endforeach; ?></div></article>
<?php if ($geeN): $c = (int) $gee->c; ?><article class="pn pad" style="flex:1"><div class="ph" style="min-height:28px"><h2><?= h($d['king']) ?>, 30 days</h2><a class="lk" href="<?= h(sl_route('CsAI')) ?>">Rules</a></div><div class="pc"><?= sl_phoneSquares(['total' => $c, 'unit' => 'of ' . sl_num($geeN) . ' chats answered', 'rows' => [['Answered', 1, $c, ''], ['Passed to the team', 0, $geeN - $c, $to(['view' => 'queued'])]]]) ?></div></article>
<?php elseif ($open['total']): $st = array_count_values(array_column($open['rows'], 'status')); arsort($st); $k = 0; ?><article class="pn pad" style="flex:1"><div class="ph" style="min-height:28px"><h2>Where they stand</h2></div><div class="pc"><?= sl_phoneSquares(['total' => array_sum($st), 'unit' => 'open tickets', 'rows' => array_map(function ($s, $n) use (&$k, $to) { $k = $k % 5 + 1; return [sl_csPhonePill($s)[1], $k, $n, isset(cdp_csInboxViews(0)[$s]) ? $to(['view' => $s]) : $to(['status' => $s])]; }, array_keys($st), $st)]) ?></div></article><?php endif; ?></div></section>
<div class="rowx"><h2 style="font-size:20px;font-weight:600;flex:1">Reports</h2><nav class="ca-t" aria-label="Period" data-tb-part="period"><?php foreach ($period as $n => $t): ?><a data-tb-swap href="<?= h(sl_url(['days' => $n])) ?>"<?= $rp['days'] === $n ? ' class="on" aria-current="true"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav></div>
<section class="g"><article class="pn pad s8" style="gap:18px"><?= sl_phoneDayGrid($grid) ?><div data-tb-part="figures"><?= ca_kv([['Tickets', $rp['kpi']['tickets']], ['Solved', $rp['kpi']['solved']], ['First reply', $r['human_first_response']['median'] === null ? 'None yet' : sl_csMinutes($r['human_first_response']['median'])], ['Time to solve', $r['resolution']['median'] === null ? 'None yet' : sl_csMinutes($r['resolution']['median'])]], 'ca-k4') ?></div></article>
<article class="pn pad s4" data-tb-part="why"><div class="ph" style="min-height:28px"><h2>Why people write</h2></div><?= $sum ? sl_phoneSquareRows(array_map(fn($t) => [ucfirst($t['label']), $t['n'], '', 1, round($t['n'] / $sum * 100) . '%'], array_slice($rp['topics'], 0, 6))) : ca_none('chart', 'No tickets in this period') ?></article>
<?php if ($people): ?><article class="pn clip <?= $rate ? 's8 p7' : '' ?>" data-tb-part="people"><div class="ph in"><h2>Team</h2></div><table class="tbl"><thead><tr><th>Person</th><th class="n">Given</th><th class="n">Solved</th><th class="n">First reply</th><th class="n only-ls">In time</th><th class="n">Happy</th></tr></thead><tbody><?php foreach ($people as $a): ?><tr><td><b style="font-weight:600"><?= h($a['name']) ?></b></td><td class="n"><?= sl_num($a['assigned']) ?></td><td class="n"><?= sl_num($a['resolved']) ?></td><td class="n"><?= $a['first_median'] === null ? '–' : h(sl_csMinutes($a['first_median'])) ?></td><td class="n only-ls"><?= $a['sla_met'] === null ? '–' : $a['sla_met'] . '%' ?></td><td class="n"><?= $a['csat'] === null ? '–' : number_format($a['csat'], 1) . ' of 5' ?></td></tr><?php endforeach; ?></tbody></table></article><?php endif; ?>
<?php if ($rate): ?><article class="pn clip <?= $people ? 's4 p5' : '' ?>"><div class="ph in"><h2>Last ratings</h2></div><div style="padding:0 8px 10px"><?php foreach ($rate as $x): ?><div class="lr"><span class="gi <?= $x->s >= 4 ? 'green' : ($x->s <= 2 ? 'red' : '') ?>"><i class="ic i-star" aria-hidden="true"></i></span><span class="tx wr"><b style="font-weight:500"><?= h(trim((string) $x->c) !== '' ? '“' . mb_strimwidth(trim($x->c), 0, 90, '…') . '”' : (int) $x->s . ' of 5') ?></b><small><?= h(($x->who ?: 'A customer') . (trim((string) $x->c) !== '' ? ', ' . (int) $x->s . ' of 5' : '')) ?></small></span></div><?php endforeach; ?></div></article><?php endif; ?></section>
</main>
