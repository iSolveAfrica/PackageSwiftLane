<?php
// Isolated rendering of real templates; no loader, database or provider calls.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });
define('CDP_ROOT', dirname(__DIR__, 2));
require CDP_ROOT . '/helpers/sl_chart_interactions.php';
require CDP_ROOT . '/helpers/sl_charts.php';
require CDP_ROOT . '/helpers/asset.php';
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
require CDP_ROOT . '/helpers/sl_stats_fold.php';
function sl_route($name, $params = []) { return strtolower($name) . '.php' . ($params ? '?' . http_build_query($params) : ''); }
function sl_url($params = []) { return '?' . http_build_query($params); }
function sl_num($n) { return number_format((float) $n); }
function sl_pager() { return ''; }
function cdp_kingName() { return 'Mr. GEE'; }
function sl_date($value, $fmt = 'M j, Y') { return date($fmt, strtotime((string) $value)); }
function sl_self() { return 'fixture.php'; }
function sl_ago($v) { return '1 d ago'; }
function sl_payIcon($label, $cls, $amount = '') { return '<span class="sl-payi" title="' . h('Payment: ' . $label) . '">' . h($amount) . '</span>'; }
function sl_pct($p, $w) { return $w ? (int) round($p / $w * 100) : 0; }
$core = (object) ['site_name' => 'Swift Lane'];
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Interaction fixture</title>
<?php foreach (['swiftlane.css','app.css','pages/Reports.css','pages/HandOut.css','pages/ops.css','pages/ControlPanels.css','pages/AirShipments.css','pages/StaffAI.css','pages/AiChatMobile.sheet.css','chart-interactions.css','ai-response.css'] as $css): ?><link rel="stylesheet" href="/assets/swiftlane/<?= $css ?>"><?php endforeach; ?>
<style>.fixture-content{padding:24px;display:flex;flex-direction:column;gap:24px}.fixture-extra{padding:16px;background:var(--card);border:1px solid var(--line);border-radius:16px}.fixture-extra svg{width:100%;height:150px}#ai{min-width:0}.ai-th{min-width:0}.ai-chat{min-width:0}</style>
<script defer src="/dataJs/sl/chart_interactions.js"></script>
<div id="sl-app" class="sl-app"><main class="fixture-content">
<aside id="sl-navigation" class="sl-side" aria-label="Main navigation">
<?php
$navItem = fn($label, $href, $active = false) => ['id' => strtolower(str_replace(' ', '', $label)), 'href' => $href, 'label' => $label, 'icon' => 'i-grid', 'cls' => $active ? 'is-active' : '', 'ok' => '', 'c1' => '', 'c2' => ''];
$slNav = [
    ['label' => 'Operations', 'open' => true, 'items' => [$navItem('Overview', 'index.php')]],
    ['label' => 'Command Centers', 'open' => false, 'items' => [$navItem('Management Center', 'exec_dashboard.php', true), $navItem('AI Automation Center', 'ai_center.php')]],
    ['label' => 'Developer', 'open' => false, 'items' => [$navItem('Developer Console', 'dev_overview.php')]],
    ['label' => 'Support', 'open' => false, 'items' => [$navItem('Support Desk', 'support_inbox.php'), $navItem('Knowledge Base', 'support_playbook.php#knowledge-base')]],
];
include CDP_ROOT . '/views/sl/inc/nav_groups.php';
?>
</aside>
<div id="control-fixture">
<?php
$d = ['pins' => [], 'updated' => '08:00', 'sections' => [],
    'health' => [['t' => 'API and web app', 's' => 'Operational', 'c' => '', 'i' => 'i-server', 'x' => 'Serving requests', 'href' => 'dev_overview.php'], ['t' => 'Messages failed (24 h)', 's' => '3 of 40', 'c' => 'w', 'i' => 'i-send', 'x' => '8% failure rate', 'pct' => 8, 'href' => 'comms_hub.php']],
    'attn' => array_map(function ($label, $value, $tone) {
    $mix = [['At origin', (int) round($value * .2), 'm0'], ['In transit', (int) round($value * .3), 'm1'], ['Arrived / ready', (int) round($value * .4), 'm2'], ['Held', $value - (int) round($value * .2) - (int) round($value * .3) - (int) round($value * .4), 'm3']];
    return ['key' => $label, 'l' => $label, 'icon' => 'i-box', 'tone' => $tone, 'href' => 'courier_list.php?filter=held', 'n' => $value, 'unit' => 'on the way', 'badge' => '+3 this week', 'why' => 'Fixture card',
        'mix' => $mix, 'bars' => array_fill(0, 7, (int) round($value / 20)), 'barsName' => $label, 'footL' => 'Registered / day · 7 d', 'footR' => 'Oldest open 4 d',
        'insights' => $label === 'AI insights' ? [['Nothing unusual right now.', 'ai_center.php']] : []];
}, ['Air shipments', 'Sea packages', 'Deliveries', 'AI insights'], [0, 160, 49, 1327], ['blue', 'violet', 'amber', 'mint'])];
$sectionRows = [
    ['command-centers', 'Command Centers', 'Key controls and oversight in one place', ['Management Center', 'AI Automation Center', 'Payment Gateways', 'Loyalty & Referrals', 'Customer Care', 'Notifications & Messages', 'Security Center', 'My Account Security']],
    ['developer', 'Developer', 'Platform health and technical controls', ['Developer Console', 'Services', 'Metrics', 'Deployments']],
    ['support', 'Support', 'Tickets, service quality and team guidance', ['Support Desk', 'Service Panel', 'Service Reports', 'Playbooks', 'Knowledge Base', 'Support Settings']],
    ['shipments', 'Shipping & freight', 'Parcels on the move', ['Air shipments', 'Sea packages']],
];
foreach ($sectionRows as [$id, $title, $description, $labels]) {
    $d['sections'][] = ['id' => $id, 'icon' => 'i-grid', 't' => $title, 's' => $description, 'featured' => $id !== 'shipments', 'rows' => array_map(fn($label) => ['href' => strtolower(str_replace(' ', '_', $label)) . '.php', 'icon' => 'i-grid', 'label' => $label, 'sub' => 'Open ' . $label, 'n' => ''], $labels)];
}
include CDP_ROOT . '/views/sl/pages/ControlPanels.php';
?>
</div><div id="shipment-fixture">
<?php
$d = ['client'=>false,'month'=>1,'attention'=>0,'canImport'=>false,'canExport'=>false,'customs'=>0,'noCarrier'=>0,'unpaid'=>0,'canAdd'=>false,'metrics'=>[],'all'=>1,'q'=>'','status'=>0,'statuses'=>[],'drivers'=>[],'driver'=>0,'filters'=>[],'filter'=>'','goods'=>'','goodsTabs'=>['' => 'All goods', 'dg' => 'Dangerous goods'],'period'=>'all','per'=>25,'canSelect'=>false,'canStatus'=>false,'canAssign'=>false,'canLabel'=>false,'page'=>1,'count'=>1,
'rows'=>[['id'=>1,'track'=>'SL-TEST-001','carrier'=>'','orig'=>'','date'=>'Nov 8, 2026','time'=>'08:03','sender_id'=>1,'sender'=>'Example Customer','from'=>'TEST-001','ini'=>'HA','name'=>'Example Customer','dest'=>'Accra, Ghana','eta'=>'Nov 15, 2026','kg'=>'4 lb','total'=>'$20','payCls'=>'pending','pay'=>'Pending','stCls'=>'pending','st'=>'On Route','badges'=>[],'acts'=>[],'driver_id'=>0,'dg'=>false,'goods'=>'','postal'=>'','postalSet'=>false]]];
include CDP_ROOT . '/views/sl/pages/AirShipments.php';
?>
</div><div id="overview-chart-fixture">
<?php
$ship = [814, 950, 1172, 1480, 1570, 1820, 2240, 2285, 2110, 0, 0, 0];
$pick = [0, 1, 0, 3, 0, 0, 2, 3, 0, 0, 0, 0]; $cons = array_fill(0, 12, 0);
$d = ['monthly' => ['year' => 2026, 'ship' => $ship, 'pick' => $pick, 'cons' => $cons, 'axis' => [2285,1714,1143,571], 'areaShip' => sl_svgAreaPath($ship,750,220,20,2285,50), 'lineShip' => sl_svgLinePath($ship,750,220,20,2285,50), 'linePick' => sl_svgLinePath($pick,750,220,20,2285,50), 'lineCons' => sl_svgLinePath($cons,750,220,20,2285,50)], 'yearPeak' => ['n'=>199,'day'=>'Sep 15'], 'yearMonths'=>['Nov'], 'year'=>[['t'=>'Nov 7, 2026: 0 shipments','c'=>'h0'],['t'=>'Nov 8, 2026: 12 shipments','c'=>'h3']]];
include CDP_ROOT . '/views/sl/pages/partials/overview_monthly.php';
include CDP_ROOT . '/views/sl/pages/partials/overview_intake.php';
?>
</div><section class="fixture-extra"><h2>Mixed chart</h2><svg id="mixed-chart" viewBox="0 0 400 150" <?= sl_chartAttrs([['name'=>'Shipments','values'=>[0,12,8]],['name'=>'Packages','values'=>[2,4,6]]], ['Nov 6','Nov 7','Nov 8'], 'Daily volume') ?>><rect x="175" y="25" width="50" height="125" fill="#D6D2CA"/><polyline points="0,130 200,110 400,90" fill="none" stroke="#E08A3C"/></svg></section>
<section class="fixture-extra"><h2>Heatmap</h2><div class="sl-heat" id="test-heat" style="grid-template-columns:repeat(2,14px)"><b class="h0" title="Nov 7: 0 parcels"></b><b class="h3" title="Nov 8: 12 parcels"></b></div></section>
<section class="fixture-extra"><div id="test-donut" class="donut" style="width:150px;height:150px;background:conic-gradient(#333 0% 60%,#abc 60% 100%);border-radius:50%" <?= sl_chartAttrs([['name'=>'Parcels','values'=>[0,12,8]]], ['No data','In transit','Delivered'], 'Status mix', null, null, 'donut') ?>></div></section>
<div id="report-chart-fixture">
<?php
$d = ['from'=>'2026-11-01','to'=>'2026-11-03','charts'=>[
 ['title'=>'Registration trend','sub'=>'Daily registrations','kind'=>'line','labels'=>['Nov 1','Nov 2','Nov 3'],'series'=>[['name'=>'Air shipments','color'=>'#D9792B','values'=>[2,0,5]]]],
 ['title'=>'Top destinations','sub'=>'Top cities in selected dates','kind'=>'bars','labels'=>['Accra','Kumasi'],'series'=>[['name'=>'Shipments','color'=>'#2F7FC8','values'=>[10,4]]]],
 ['title'=>'Warehouse age today','sub'=>'Age since registration','kind'=>'bars','labels'=>['0–7 days','8–14 days'],'series'=>[['name'=>'Parcels','color'=>'#B88632','values'=>[0,0]]]],
 ['title'=>'Payment status','sub'=>'Invoice counts','kind'=>'bars','labels'=>['Paid','Unpaid'],'series'=>[['name'=>'Shipments','color'=>'#0E9A70','values'=>[8,6]]]]
]];
include CDP_ROOT . '/views/sl/pages/partials/report_charts.php';
?>
</div>
<section id="handout-fixture">
<?php
function cdp_pickupCodeMask($phone) { return '•••• 0123'; }
$sampleName = 'Alexandria Mensah Boateng';
$d = ['office'=>'New York','doneToday'=>17,'qN'=>84,'q'=>'','canCode'=>true,'canPkg'=>true,'queue'=>[], 'c'=>['id'=>1,'ini'=>'AM','name'=>$sampleName,'lock'=>'213295','phone'=>'0000000123','payCls'=>'pending','payL'=>'Balance due','unpaid'=>true,'code'=>['live'=>null], 'pkgs'=>[]]];
for ($i=0;$i<16;$i++) $d['queue'][] = ['cls'=>$i===0?'on':'','href'=>'?customer='.($i+1),'ini'=>'AM','name'=>$sampleName,'lock'=>'213295','n'=>'14 parcels','wait'=>'Mar 24','pc'=>'delivered','st'=>'Ready'];
for ($i=1;$i<=3;$i++) $d['c']['pkgs'][] = ['module'=>'air','oid'=>$i,'id'=>'SL-TEST-00'.$i,'bay'=>'A12','what'=>'Computer parts and accessories with a long package description','w'=>'1.6 lb','cleared'=>true,'days'=>'4 days'];
include CDP_ROOT . '/views/sl/pages/HandOut.php';
?>
</section>
<section class="fixture-extra" id="model-fixture">
<form id="aic-form"><input name="provider" type="hidden" value="openai"><button type="button" data-prov="openai" data-models='{"saved-model":"Saved model"}'>OpenAI</button><button type="button" data-prov="anthropic" data-models='{"other-model":"Other model"}'>Claude</button>
<?php $d = ['provider'=>'openai','model'=>'saved-model','providers'=>['openai'=>['models'=>['saved-model'=>'Saved model']]]]; include CDP_ROOT . '/views/sl/pages/partials/ai_model_picker.php'; ?>
<button type="button" id="aic-models-btn">Load models</button><button type="button" id="aic-test">Test connection</button><span id="aic-out" role="status"></span></form>
</section>
<div id="ai-fixture">
<?php
$answer = <<<'MD'
**Your priorities today:** review stale tracking, complete missing shipment details, and verify overdue payments.

### Records to check first

| Shipment | Customer | Current status | Recommended action |
|---|---|---|---|
| [SL-TEST-001](courier_view.php?id=1) | Example Customer | On Route | Confirm location and complete shipment details. |
| SL-TEST-002 | Example Customer | On Route | Review tracking and payment. |

### What to do today

1. **Confirm air mode** in the shipment list.
2. Check physical location before updating customers.
3. Validate pricing before chasing payment.

> Verify the figures in the linked records before taking action.
MD;
$d = ['settings'=>[],'configured'=>true,'canUse'=>true,'canManage'=>false,'canInsights'=>false,'scope'=>'Staff','convs'=>[],'conv'=>null,'autoSend'=>false,'model'=>'Fixture','first'=>'Alex','starters'=>[],'msgs'=>[['me'=>true,'text'=>'Which shipments need attention?','tools'=>[]],['me'=>false,'text'=>$answer,'tools'=>['count_records · 2 records']]],'draft'=>'','facts'=>[],'tools'=>[],'ideas'=>[],'qTotal'=>2,'byArea'=>[],'unanswered'=>0];
include CDP_ROOT . '/views/sl/pages/StaffAI.php';
?>
</div></main></div><div id="sl-toast" role="status" hidden></div>
<script src="/assets/swiftlane/swiftlane.js"></script><script defer src="/dataJs/sl/phone/charts.js"></script>
<script src="/assets/vendor/libs/marked/marked.min.js"></script><script src="/assets/vendor/libs/dompurify/purify.min.js"></script><script src="/dataJs/sl/ai_response.js"></script><script src="/dataJs/sl/ai_chat.js"></script><script src="/dataJs/sl/ai_center.js"></script>
</html>
