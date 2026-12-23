<?php
/** T-AiCentre: what people asked, page ideas to decide, where he works and what he knows. $d = sl_aiCenterData(). Writes: dataJs/sl/ai_center.js. */
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
array_push($slPhone['scripts'], 'dataJs/sl/ai_center.js', 'dataJs/sl/phone/charts.js');
$st = $d['stats'];
$total = (int) $st['total'];
$no = $total ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_ai_questions WHERE created_at >= :s AND outcome <> 'answered'", [':s' => date('Y-m-d H:i:s', time() - 86400 * 30)]) : 0; // stats lists only the newest 15
$pct = $total ? (int) floor(max(0, $total - $no) / $total * 100) : 0;
$king = cdp_kingName();
$ideas = array_values(array_filter($d['ideas'], fn($i) => in_array($i['status'] ?? 'new', ['new', 'planned'], true)));
$days = sl_phoneDayGridDays();
$by = [];
if ($d['ready']) foreach (sl_rows("SELECT DATE(created_at) AS d, SUM(outcome = 'answered') AS a, COUNT(*) AS n FROM cdb_ai_questions WHERE created_at >= CURDATE() - INTERVAL $days DAY GROUP BY DATE(created_at)") as $r) $by[$r->d] = [(int) $r->a, (int) $r->n - (int) $r->a];
$a = $b = [];
for ($i = $days - 1; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $a[] = $by[$k][0] ?? 0; $b[] = $by[$k][1] ?? 0; }
$links = [];
if (($u = sl_deskPage('csai')) !== '') $links[] = ['message', 'Replies to customers', 'Drafts and answers in support', $u];
if (($u = sl_deskPage('automations')) !== '') $links[] = ['bolt', 'Automations', 'What the system does by itself', $u];
$works = array_values(array_filter($d['cov'], fn($c) => !$c['here']));
foreach ($works as &$w) foreach (['t', 'where'] as $f) $w[$f] = preg_replace('/\bAI\b/', $king, (string) $w[$f]);
unset($w);
$ask = sl_phoneMayOpen(sl_route('StaffAI'));
$more = $d['canManage'] ? [['icon' => 'key', 'label' => 'Keys and more settings', 'href' => 'ai_center.php?view=web#settings']] : [];
?>
<?= sl_phoneChartCss() . sl_tabletTop($king . ' centre', $d['configured'] ? 'What he does, and what he knows' : 'Not set up yet', sl_deskMore($more) . (sl_phoneMayOpen('ai_models.php') ? '<a class="tbtn" href="ai_models.php"><i class="ic i-cpu" aria-hidden="true"></i>Models</a>' : '') . ($ask ? '<a class="tbtn pri" href="' . h(sl_route('StaffAI')) . '"><i class="ic i-ai" aria-hidden="true"></i>Ask ' . h($king) . '</a>' : '')) ?>
<main class="tc">
<?php if (!$d['configured']): ?><div class="note"><i class="ic i-key" aria-hidden="true"></i><span><?= $d['hasKey'] ? 'A key is saved, but he is switched off.' : 'He needs a provider and a key before he can answer.' ?></span><?php if ($d['canManage']): ?><a class="tbtn push" href="ai_center.php?view=web#settings">Set him up</a><?php endif; ?></div><?php endif; ?>
<section class="g"><div class="hero s4 p12 ai-h"><div class="rowx"><i class="ic i-ai" aria-hidden="true"></i><small>Last 30 days</small></div><h2><?= h(sl_num($total)) ?> question<?= $total === 1 ? '' : 's' ?></h2><small><?= h(sl_num($st['users'] ?? 0)) ?> <?= (int) ($st['users'] ?? 0) === 1 ? 'person' : 'people' ?> asked · <?= h(sl_num($d['usage']['answers'])) ?> answers</small><?php if ($total): ?><div class="ai-p"><div class="bar"><i style="width:<?= $pct ?>%"></i></div><div class="rowx"><small>Answered</small><b class="push"><?= $pct ?>%</b></div></div><?php endif; ?></div>
<article class="pn pad s8 p12 ai-q"><div class="ph"><h2>Questions a day</h2></div><?php if ($by): ?><?= sl_phoneDayGrid(['title' => 'Questions', 'series' => array_sum($b) ? [['Answered', 3, $a], ['Not answered', 1, $b]] : [['Answered', 3, $a]]]) ?><?php else: ?><div class="none"><i class="ic i-message" aria-hidden="true"></i><b>No question yet</b></div><?php endif; ?></article></section>
<div class="tl2"><div class="ph"><h2>Waiting for you</h2><?php if ($ideas): ?><span class="sl-pill pending"><?= count($ideas) ?> to decide</span><?php endif; ?><?php if ($d['configured']): ?><button type="button" class="tbtn push" data-aic="analyse"><i class="ic i-search" aria-hidden="true"></i>Look for ideas</button><?php endif; ?></div>
<?php if ($ideas): ?><div class="ai-g"><?php foreach ($ideas as $i): $new = ($i['status'] ?? 'new') === 'new'; ?><article class="pn pad"><div class="rowx"><span class="gi"><i class="ic i-grid" aria-hidden="true"></i></span><small class="push"><?= $new ? 'Asked ' . (int) $i['votes'] . ' time' . ((int) $i['votes'] === 1 ? '' : 's') : 'Planned' ?></small></div><h3><?= h($i['title']) ?></h3><?php if (!empty($i['purpose'])): ?><p><?= h(mb_strimwidth((string) $i['purpose'], 0, 180, '…')) ?></p><?php endif; ?><div class="rowx"><button type="button" class="tbtn" data-aic="idea_status" data-p-id="<?= (int) $i['id'] ?>" data-p-status="dismissed">No</button><button type="button" class="tbtn pri wide" data-aic="idea_status" data-p-id="<?= (int) $i['id'] ?>" data-p-status="<?= $new ? 'planned' : 'built' ?>"><?= $new ? 'Plan this page' : 'It is built' ?></button></div></article><?php endforeach; ?></div>
<?php else: ?><section class="pn"><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Nothing to decide</b></div></section><?php endif; ?></div>
<section class="g"><div class="col s5 p12"><article class="pn clip"><div class="ph in"><h2>Where he works</h2></div><div class="dv-l"><?php foreach ($works as $w): ?><?= sl_tdvRow('ai', $w['t'], $w['where'] === $w['t'] ? '' : $w['where'], '<span class="sl-pill ' . ($w['st'] === 'On' ? 'delivered' : 'plain') . '">' . h($w['st']) . '</span>', sl_phoneMayOpen($w['href']) ? $w['href'] : '') ?><?php endforeach; foreach ($links as [$ic, $t, $s, $u]) echo sl_tdvRow($ic, $t, $s, '', $u); ?></div></article></div>
<div class="col s7 p12"><article class="pn clip"><div class="ph in"><h2>What he knows</h2><small class="push"><?= count($d['knowledge']) ?></small></div><form class="ai-f" data-aic-form="knowledge_add"><label class="fld"><span class="sr">Teach a fact</span><input name="note" aria-label="Teach a fact" placeholder="Air cut-off is Friday at 18:00" maxlength="1000" autocomplete="off" required></label><button class="tbtn pri" type="submit"><i class="ic i-plus" aria-hidden="true"></i>Teach him</button></form><div class="dv-l"><?php foreach ($d['knowledge'] as $k): ?><div class="lr"><span class="gi"><i class="ic i-book" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($k['note']) ?></b><small><?= h($k['author'] ?: ucfirst((string) $k['source'])) ?></small></span><button type="button" class="ai-x" data-aic="knowledge_delete" data-p-id="<?= (int) $k['id'] ?>" aria-label="Remove this fact"><i class="ic i-trash" aria-hidden="true"></i></button></div><?php endforeach; ?><?php if (!$d['knowledge']): ?><div class="none"><i class="ic i-book" aria-hidden="true"></i><b>No fact taught yet</b></div><?php endif; ?></div></article>
<?php if ($st['by_area']): ?><article class="pn pad"><div class="ph"><h2>Questions by area</h2></div><?= sl_phoneSquareRows(array_map(fn($x) => [$x['label'], (int) $x['count'], '', 3, sl_num((int) $x['count'])], array_slice($st['by_area'], 0, 6))) ?></article><?php endif; ?></div></section></main>
