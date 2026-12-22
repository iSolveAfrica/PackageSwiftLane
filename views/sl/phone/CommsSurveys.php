<?php
/**
 * M-CommsSurvey: Notifications & Messages > Surveys on a phone (comms_surveys.php). Same $d as the web view
 * (views/sl/data/comms_surveys.php): results (cdp_surveyResults for the period), forms, settings, inviteRules.
 * Tabs and periods are the web page's ?tab= and ?range= links; a form switches on or off and the pop-up
 * settings save through ajax/comms/surveys_ajax.php (form_toggle, settings_save). Building or editing a
 * survey form needs the question builder, which is on the full page.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$here = $d['here'];
$tab = $d['tab'];
$R = $d['results'] ?? null;
$k = $R['kpi'] ?? ['sent' => 0, 'answered' => 0, 'rate' => null, 'avg' => null, 'csat' => null, 'nps' => null, 'nps_n' => 0, 'unhappy' => 0, 'waiting' => 0, 'popup' => 0];
$q = ['range' => $d['preset'], 'form' => $d['formId'] ?: null];
if ($d['preset'] === 'custom') { $q['from'] = $d['from']; $q['to'] = $d['to']; }
$link = fn(array $x) => $here . '?' . http_build_query(array_filter($q + $x, fn($v) => $v !== null && $v !== ''));
$exportUrl = $d['exportBase'] . '?' . http_build_query(array_filter($q + ['export' => 'csv'], fn($v) => $v !== null && $v !== ''));
$fmt = fn($v, $dec = 1) => $v === null ? '—' : number_format((float) $v, $dec);
$s = $d['settings'];
$ir = $d['inviteRules'];
$irOn = array_keys(array_filter($ir));
$spk = $R ? array_slice($R['trend'] ?? [], -8) : [];
$periodNames = ['7' => '7 days', '30' => '30 days', '90' => 'Quarter', '365' => '12 months'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Surveys', $d['preset'] === 'custom' ? h($d['from']) . ' – ' . h($d['to']) : ($d['presets'][$d['preset']] ?? ''), ['back' => sl_route('CommsHub')], $tab === 'results' && $k['answered'] && cdp_canExportData() ? sl_phoneIcon('download', 'Export CSV', $exportUrl) : na_more([
    ['icon' => 'bolt', 'label' => 'Automations', 'href' => sl_route('CommsAutomations')],
    ['icon' => 'inbox', 'label' => 'Outbox', 'href' => sl_route('CommsOutbox')],
])) ?>
<main class="mx-body">
<?php $naTab = 'commssurveys'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The survey tables could not be created. The database user needs the CREATE privilege once.</span></div><?php else: ?>
<?php if (!empty($d['badDates'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Those dates were not understood · showing the last 30 days.</span></div><?php endif; ?>
<?php if (empty($d['engineOn'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-pause" aria-hidden="true"></i><span>Automatic messages are paused in <?php if (sl_phoneMayOpen(sl_route('CommsSettings'))): ?><a class="na-inl" href="<?= h(sl_route('CommsSettings')) ?>">Settings</a><?php else: ?>the message settings<?php endif; ?>, so no invitation goes out.</span></div><?php endif; ?>
<section class="mx-k c2" aria-label="Results">
<?= na_kpi('check', 'Answered', sl_num((int) $k['answered']), array_column($spk, 'answered'), $k['rate'] !== null ? $fmt($k['rate'], 0) . '% of ' . sl_num((int) $k['sent']) . ' sent' : ($k['sent'] ? sl_num((int) $k['sent']) . ' sent' : '')) ?>
<?= na_kpi('star', 'Average rating', $k['avg'] !== null ? $fmt($k['avg'], 2) : 'No answers', [], $k['avg'] !== null ? 'out of 5' : '') ?>
<?= na_kpi('thumb', 'Satisfied (CSAT)', $k['csat'] !== null ? $fmt($k['csat'], 0) . '%' : 'No answers', [], $k['csat'] !== null ? 'rated 4 or 5' : '', '', false, $k['csat'] !== null && $k['csat'] >= 80 ? 'up' : '') ?>
<?= na_kpi('trend', 'Net Promoter Score', $k['nps'] !== null ? ($k['nps'] > 0 ? '+' : '') . (int) $k['nps'] : 'No answers', [], $k['nps'] !== null ? (int) $k['unhappy'] . ' unhappy · ' . (int) $k['nps_n'] . ' asked' : ((int) $k['unhappy'] ? (int) $k['unhappy'] . ' unhappy' : ''), '', false, $k['unhappy'] ? 'down' : ($k['nps'] !== null && $k['nps'] > 0 ? 'up' : '')) ?>
</section>
<nav class="mx-seg" aria-label="Section">
<a class="<?= $tab === 'results' ? 'on' : '' ?>" href="<?= h($link(['tab' => 'results'])) ?>"<?= $tab === 'results' ? ' aria-current="true"' : '' ?>>Results</a>
<a class="<?= $tab === 'forms' ? 'on' : '' ?>" href="<?= h($link(['tab' => 'forms'])) ?>"<?= $tab === 'forms' ? ' aria-current="true"' : '' ?>>Surveys<?= count($d['forms']) ? ' ' . count($d['forms']) : '' ?></a>
<a class="<?= $tab === 'settings' ? 'on' : '' ?>" href="<?= h($link(['tab' => 'settings'])) ?>"<?= $tab === 'settings' ? ' aria-current="true"' : '' ?>>Pop-up &amp; invitation</a>
</nav>

<?php if ($tab === 'results'): ?>
<div class="mx-chips">
<?php foreach ($periodNames as $pk => $pl): $on = (string) $d['preset'] === (string) $pk; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h($link(['tab' => 'results', 'range' => $pk, 'from' => null, 'to' => null])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= h($pl) ?></a><?php endforeach; ?>
<?php if ($d['preset'] === 'custom'): ?><a class="on" href="<?= h($link(['tab' => 'results', 'range' => '30', 'from' => null, 'to' => null])) ?>"><?= h($d['from'] . ' – ' . $d['to']) ?> ×</a><?php endif; ?>
<?php if (count($d['forms']) > 1): ?><?php if ($d['formId']): $fName = ''; foreach ($d['forms'] as $f) { if ($f['id'] === $d['formId']) { $fName = $f['name']; } } ?><a class="on" href="<?= h($link(['tab' => 'results', 'form' => null])) ?>"><?= h($fName) ?> ×</a><?php else: ?><span>Every survey</span><?php endif; ?><?php endif; ?>
</div>
<?php if ($d['formId'] === 0 && count($d['forms']) > 1): ?><div class="mx-chips"><?php foreach ($d['forms'] as $f): ?><a href="<?= h($link(['tab' => 'results', 'form' => $f['id']])) ?>"><?= h($f['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if (!$R || (int) $k['sent'] === 0): ?>
<?= sl_mxEmpty('star', 'No survey in this period', 'Invitations go out after a delivery or pickup once a survey is switched on and automatic messages are running.', $d['forms'] ? 'See the surveys' : ($d['canEdit'] ? 'Create a survey' : ''), $d['forms'] ? $link(['tab' => 'forms']) : sl_url(['view' => 'web', 'tab' => 'forms'])) ?>
<?php else: ?>
<?php $tr = $R['trend']; if (count($tr) > 12) { $tr = array_slice($tr, -12); } $peak = max(1, max(array_column($tr, 'answered') ?: [0])); ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Answered per <?= h($R['trend_unit']) ?></b><small>Waiting for an answer: <?= sl_num((int) $k['waiting']) ?></small></div>
<div class="mx-bc"><?php foreach ($tr as $i => $b): ?><span class="<?= $i === count($tr) - 1 ? 'now' : '' ?>" title="<?= h($b['label'] . ': ' . $b['answered'] . ' answered of ' . $b['sent'] . ' sent') ?>"><i style="height:<?= max(4, (int) round(100 * $b['answered'] / $peak)) ?>%"></i><small><?= h(preg_replace('/^Week of /', '', $b['label'])) ?></small></span><?php endforeach; ?></div>
<?php if ((int) $k['popup']): ?><p class="mx-note" style="margin:8px 0 0"><?= sl_num((int) $k['popup']) ?> answered through the portal pop-up.</p><?php endif; ?>
</section>
<?php foreach ($R['questions'] as $qq): if ($qq['n'] <= 0) continue; ?>
<div class="mx-sec"><h2><?= h($qq['label']) ?></h2><small><?= sl_num((int) $qq['n']) ?> answers</small></div>
<?php if ($qq['type'] === 'rating'): $dist = $qq['dist']; $poor = ($dist[1] ?? 0) + ($dist[2] ?? 0); $rows = [['5 · Excellent', $dist[5] ?? 0, 'ok'], ['4 · Good', $dist[4] ?? 0, 'ok'], ['3 · Okay', $dist[3] ?? 0, 'warn'], ['1–2 · Poor', $poor, 'bad']]; ?>
<section class="mx-card mx-mts"><?php foreach ($rows as [$lab, $cnt, $cls]): $pc = (int) round(100 * $cnt / max(1, $qq['n'])); ?><div class="mx-mt"><div><span><?= h($lab) ?></span><b><?= $pc ?>%<small style="color:var(--muted)"> · <?= sl_num((int) $cnt) ?></small></b></div><span class="mx-trk"><i class="<?= $cls ?>" style="width:<?= $pc ?>%"></i></span></div><?php endforeach; ?>
<?php if ($qq['avg'] !== null): ?><p class="mx-note" style="margin:0">Average <?= $fmt($qq['avg'], 2) ?> out of 5</p><?php endif; ?></section>
<?php elseif ($qq['type'] === 'nps'): $d1 = $qq['dist']; $pro = ($d1[9] ?? 0) + ($d1[10] ?? 0); $pas = ($d1[7] ?? 0) + ($d1[8] ?? 0); $det = $qq['n'] - $pro - $pas; ?>
<section class="mx-card mx-mts"><?php foreach ([['Promoters · 9–10', $pro, 'ok'], ['Passives · 7–8', $pas, 'warn'], ['Detractors · 0–6', $det, 'bad']] as [$lab, $cnt, $cls]): $pc = (int) round(100 * $cnt / max(1, $qq['n'])); ?><div class="mx-mt"><div><span><?= h($lab) ?></span><b><?= $pc ?>%</b></div><span class="mx-trk"><i class="<?= $cls ?>" style="width:<?= $pc ?>%"></i></span></div><?php endforeach; ?><?php if (isset($qq['nps'])): ?><p class="mx-note" style="margin:0">NPS <?= $qq['nps'] > 0 ? '+' : '' ?><?= (int) $qq['nps'] ?></p><?php endif; ?></section>
<?php elseif (in_array($qq['type'], ['choice', 'multi', 'yesno'], true) && $qq['dist']): ?>
<section class="mx-card mx-mts"><?php foreach ($qq['dist'] as $opt => $cnt): $pc = (int) round(100 * $cnt / max(1, $qq['n'])); ?><div class="mx-mt"><div><span><?= h((string) $opt) ?></span><b><?= $pc ?>%</b></div><span class="mx-trk"><i style="width:<?= $pc ?>%"></i></span></div><?php endforeach; ?></section>
<?php else: ?><p class="mx-note"><?= sl_num((int) $qq['n']) ?> written answers · read them under “What customers said”.</p><?php endif; ?>
<?php endforeach; ?>
<?php if ($R['riders']): ?>
<div class="mx-sec"><h2>By rider</h2></div>
<section class="mx-card mx-list">
<?php foreach (array_slice($R['riders'], 0, 12) as $r): ?><?= sl_mxRow(sl_initials($r['name']), $r['name'], sl_num($r['sent']) . ' sent · ' . sl_num($r['answered']) . ' answered', '<b>' . ($r['avg'] !== null ? h($fmt($r['avg'], 1)) : '—') . '</b><small>' . (int) $r['low'] . ' unhappy</small>', $r['id'] > 0 ? sl_route('StaffProfile', ['id' => $r['id']]) : '', true) ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!empty($R['branches']) && count($R['branches']) > 1): ?>
<div class="mx-sec"><h2>By branch</h2></div>
<section class="mx-card mx-list">
<?php foreach ($R['branches'] as $r): ?><?= sl_mxRow('pin', $r['name'], sl_num($r['sent']) . ' sent · ' . sl_num($r['answered']) . ' answered', '<b>' . ($r['avg'] !== null ? h($fmt($r['avg'], 1)) : '—') . '</b><small>' . (int) $r['low'] . ' unhappy</small>') ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php $said = []; foreach ($R['low'] as $c) { $said[$c['id']] = $c + ['is_low' => true]; } foreach ($R['comments'] as $c) { if (!isset($said[$c['id']])) { $said[$c['id']] = $c + ['is_low' => false]; } } usort($said, fn($a, $b) => strcmp($b['responded_at'], $a['responded_at'])); ?>
<?php if ($said): ?>
<div class="mx-sec"><h2>What customers said</h2><small><?= count($said) ?></small></div>
<section class="mx-card mx-list">
<?php foreach (array_slice($said, 0, 30) as $c): $href = $c['ticket_link'] !== '' ? $c['ticket_link'] : sl_route('CommsCustomers', ['user' => $c['user_id']]); ?>
<a class="mx-row" href="<?= h($href) ?>"><span class="mx-ava"><?= h(sl_initials($c['customer'])) ?></span><span class="mx-rm"><b><?= h($c['customer']) ?><?= $c['score'] !== null ? ' · ' . (int) $c['score'] . '/5' : ($c['nps'] !== null ? ' · NPS ' . (int) $c['nps'] : '') ?></b><small><?= $c['comment'] !== '' ? '“' . h(mb_substr($c['comment'], 0, 140)) . '”' : 'No comment' ?><?= $c['rider'] !== '' ? ' · ' . h($c['rider']) : '' ?><?= $c['ref'] !== '' ? ' · ' . h($c['ref']) : '' ?></small></span><span class="mx-rr"><?php if ($c['is_low']): ?><span class="sl-pill overdue"><?= $c['ticket_id'] ? 'Ticket' : 'Low score' ?></span><?php endif; ?><small><?= h(sl_ago($c['responded_at'])) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>

<?php elseif ($tab === 'forms'): ?>
<?php if ($d['forms']): ?>
<section class="mx-card mx-tgs">
<?php foreach ($d['forms'] as $f): $cn = $f['counts']; ?>
<div class="mx-tg"><span class="mx-rm"><b><?= h($f['name']) ?><?= !empty($f['archived']) ? ' · archived' : '' ?></b><small><?= count($f['questions']) ?> question<?= count($f['questions']) === 1 ? '' : 's' ?> · <?= h($f['when']) ?></small><small><?= sl_num($cn['sent']) ?> sent · <?= sl_num($cn['answered']) ?> answered<?= $cn['avg'] !== null ? ' · avg ' . h($fmt($cn['avg'], 2)) : '' ?><?= $cn['last'] !== '' ? ' · last ' . h(sl_ago($cn['last'])) : '' ?></small><a class="mx-lnk" href="<?= h($link(['tab' => 'results', 'form' => $f['id']])) ?>">Results</a> <a class="mx-lnk" href="<?= h(sl_url(['view' => 'web', 'tab' => 'forms'])) ?>"><?= $d['canEdit'] ? 'Edit on the full page' : 'View on the full page' ?></a></span>
<button type="button" class="mx-sw<?= !empty($f['active']) ? ' on' : '' ?>" role="switch" aria-checked="<?= !empty($f['active']) ? 'true' : 'false' ?>" aria-label="<?= h($f['name']) ?>"<?= $d['canEdit'] ? ' data-sl-save="ajax/comms/surveys_ajax.php" data-p-action="form_toggle" data-p-id="' . (int) $f['id'] . '"' : ' disabled' ?>></button></div>
<?php endforeach; ?>
</section>
<p class="mx-note">A survey that is on invites the customer after the statuses listed. Questions, wording and delays are edited in the builder on the full page.</p>
<?php else: ?>
<?= sl_mxEmpty('star', 'No survey yet', 'Create one on the full page: pick the questions and the statuses that trigger the invitation.', $d['canEdit'] ? 'Create a survey' : '', sl_url(['view' => 'web', 'tab' => 'forms'])) ?>
<?php endif; ?>

<?php else: ?>
<div class="mx-sec"><h2>Pop-up &amp; invitation</h2></div>
<form class="mx-card mx-tgs na-form" method="post" action="ajax/comms/surveys_ajax.php" data-sl-form>
<input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="action" value="settings_save"><input type="hidden" name="popup" id="sv-popup" value="<?= !empty($s['popup']) ? '1' : '0' ?>">
<div class="mx-tg"><span class="mx-rm"><b>Pop-up on the portal</b><small>Asks when the customer comes back after a delivery</small></span><button type="button" class="mx-sw<?= !empty($s['popup']) ? ' on' : '' ?>" role="switch" aria-checked="<?= !empty($s['popup']) ? 'true' : 'false' ?>" aria-label="Pop-up on the portal" data-input="#sv-popup"<?= $d['canEdit'] ? '' : ' disabled' ?>></button></div>
<div class="mx-tg"><span class="mx-rm"><b>Invite after delivery</b><small><?= $irOn ? h(implode(', then ', array_map(fn($c) => ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail'][$c] ?? $c, $irOn))) : 'No channel is on' ?> · set in Automations</small></span><a class="mx-lnk" href="<?= h($d['automationsUrl'] ?? sl_route('CommsAutomations')) ?>">Change</a></div>
<div style="padding:4px 14px 14px;display:grid;gap:10px">
<label class="mx-f"><small>Ask at most (times per customer)</small><input class="mx-inp" type="number" name="max_prompts" min="1" max="20" value="<?= (int) ($s['max_prompts'] ?? 3) ?>"<?= $d['canEdit'] ? '' : ' disabled' ?>></label>
<label class="mx-f"><small>Hours between two pop-ups</small><input class="mx-inp" type="number" name="gap_hours" min="1" max="720" value="<?= (int) ($s['gap_hours'] ?? 24) ?>"<?= $d['canEdit'] ? '' : ' disabled' ?>></label>
<label class="mx-f"><small>Stop asking after (days)</small><input class="mx-inp" type="number" name="window_days" min="1" max="90" value="<?= (int) ($s['window_days'] ?? 14) ?>"<?= $d['canEdit'] ? '' : ' disabled' ?>></label>
<?php if ($d['canEdit']): ?><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save</button><?php else: ?><p class="mx-note" style="margin:0">Only managers change the pop-up.</p><?php endif; ?>
</div>
</form>
<?php endif; ?>
<div class="mx-btns"><?php if ($d['canEdit']): ?><a class="mx-btn" href="<?= h(sl_url(['view' => 'web', 'tab' => 'forms'])) ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New survey</a><?php endif; ?><a class="mx-btn sec" href="<?= h($d['automationsUrl'] ?? sl_route('CommsAutomations')) ?>">Automations</a><?php if ($tab === 'results' && (int) $k['answered'] && cdp_canExportData()): ?><a class="mx-btn sec" href="<?= h($exportUrl) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>CSV</a><?php endif; ?></div>
<?php endif; ?>
</main>
