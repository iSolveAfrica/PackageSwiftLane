<?php
/**
 * T-Modules: whole parts of the app on or off, and what the chosen one does. $d from module_controller.php. A switch posts
 * {key, value, op: toggle} to ajax/sl/modules_ajax.php after a question; core parts and a finance part fixed by the server are locked.
 */
require_once CDP_ROOT . '/views/sl/data/phone_settings.php';
require_once __DIR__ . '/_mg.php';
$slPhone['nav'] = 'staff';
array_push($slPhone['scripts'], 'dataJs/sl/phone/settings.js', 'dataJs/sl/tablet/manage.js');
$ic = ['air' => 'plane', 'sea' => 'ship', 'consolidation' => 'layers', 'prealerts' => 'bell', 'pickups' => 'home', 'warehouse' => 'warehouse', 'delivery' => 'truck', 'freight' => 'route', 'insurance' => 'shield', 'customers' => 'user', 'drivers' => 'scooter', 'hrm' => 'calendar', 'workplace' => 'message', 'staff' => 'users', 'finance' => 'dollar', 'accounting' => 'book', 'loyalty' => 'star', 'messaging' => 'send', 'automations' => 'bolt', 'support' => 'ticket', 'ai' => 'ai', 'centers' => 'grid', 'livetrack' => 'pin', 'documents' => 'file', 'partners' => 'link', 'printstudio' => 'print', 'audit' => 'activity', 'reports' => 'chart', 'api' => 'key', 'developer' => 'terminal', 'portal_signup' => 'user', 'portal_track' => 'search', 'pwa_install' => 'phone', 'portal_quote' => 'tag'];
$say = ['AI and Mr. GEE' => 'Mr. GEE', 'HR & Payroll' => 'HR and payroll', 'Financial' => 'Finance', 'Command center dashboards' => 'Dashboards', 'REST API' => 'Partner access (API)'];
$txt = ['ai' => 'Answers, drafts and calls', 'pwa_install' => 'Asks people to install the app on their phone', 'centers' => 'Data centre, master view and control panels', 'audit' => 'Who did what, logs and forensics', 'developer' => 'Closed only from Developer access'];
$all = [];
foreach ($d['groups'] as $g) foreach ($g['items'] as $m) $all[$m['id']] = $m;
$sel = isset($all[$_GET['sel'] ?? '']) ? $_GET['sel'] : (string) (isset($all['finance']) ? 'finance' : array_key_first($all));
$m = $all[$sel] ?? null;
$name = fn(array $m) => $say[$m['name']] ?? $m['name'];
$about = fn(array $m) => $txt[$m['id']] ?? $m['desc'];
$sw = function (array $m) use ($name): string {
    if ($m['core']) return '<span class="sl-pill delivered">Always on</span>';
    if ($m['pinned']) return '<span class="sl-pill plain">Fixed by the server</span>';
    $q = $m['on'] ? $name($m) . ' disappears for everybody at once: its menus, its pages' . (!empty($m['imp']['jobs']) ? ', its automatic jobs' : '') . (in_array('Customer portal', $m['tags'], true) ? ' and what customers see of it' : '') . '. Nothing is deleted, and you can switch it on again here.' : $name($m) . ' comes back for everybody who may use it.';
    return '<button type="button" class="mx-sw' . ($m['on'] ? ' on' : '') . '" role="switch" aria-checked="' . ($m['on'] ? 'true' : 'false') . '" aria-label="' . h($name($m)) . '" data-sl-save="ajax/sl/modules_ajax.php" data-key="' . h($m['id']) . '" data-p-op="toggle" data-sl-reload data-ph-confirm="' . h($q) . '"></button>';
};
sl_phConfirmSheet();
if ($d['log']) sl_phoneSheet('modlog', 'Changes', '<div class="v2-shb">' . implode('', array_map(fn($x) => '<div class="mg-line"><span><b>' . h($x['what']) . '</b><small>' . h($x['who'] . ', ' . $x['when']) . '</small></span></div>', $d['log'])) . '</div>');
$chips = array_map(fn($f) => [$f['label'], sl_url(['filter' => $f['f'] === 'all' ? null : $f['f'], 'sel' => null]), $f['f'] === $d['filter'], $f['f'] === 'off' ? (int) $d['offCount'] : null], $d['filters']);
?>
<?= mg_css() ?>
<?= sl_tabletTop('Modules', (int) $d['onCount'] . ' of ' . (int) $d['switchable'] . ' on, the same for every branch', $d['log'] ? '<button type="button" class="tbtn" data-sheet="modlog" aria-haspopup="dialog"><i class="ic i-clock" aria-hidden="true"></i>Changes</button>' : '') ?>
<main class="tc fit"><div class="mg-mod">
<section class="mg-modl" aria-label="Modules" data-tb-part="list"><div class="mg-lq"><?= mg_search('module_controller.php', 'Search modules', $d['q'], ['filter' => $d['filter'] === 'all' ? '' : $d['filter']]) ?><?= mg_chips($chips, 'Show') ?></div><div class="mg-mscr" data-tb-scroll="rows"><?php foreach ($d['groups'] as $g): ?><h2 class="mg-t"><?= h(str_replace([' & ', 'Command centers and tools', 'Insights and developer', 'Support and Mr. GEE'], [' and ', 'Boards and tools', 'Reports and developer', 'Support and Mr. GEE'], $g['label'] ?? ucfirst($g['key']))) ?></h2><div class="mg-tiles"><?php foreach ($g['items'] as $x): ?><article class="pn<?= $x['id'] === $sel ? ' on' : '' ?><?= $x['on'] ? '' : ' off' ?>"><div class="t"><span class="gi<?= $x['on'] ? '' : ' plain' ?>"><i class="ic i-<?= h($ic[$x['id']] ?? 'sliders') ?>" aria-hidden="true"></i></span><?= $sw($x) ?></div><a class="lr" data-tb-swap href="<?= h(sl_url(['sel' => $x['id']])) ?>"<?= $x['id'] === $sel ? ' aria-current="true"' : '' ?>><b><?= h($name($x)) ?></b><small><?= h($about($x)) ?></small></a></article><?php endforeach; ?></div><?php endforeach; ?><?php if (!$d['groups']): ?><?= mg_none($d['filter'] === 'off' ? 'check' : 'search', $d['filter'] === 'off' ? 'No module is off' : 'No module with that name') ?><?php endif; ?></div></section>
<section class="pn clip mg-sp" aria-label="The module" data-tb-part="detail"><?php if ($m): ?><div class="mg-h"><?= mg_up() ?><span class="gi"><i class="ic i-<?= h($ic[$m['id']] ?? 'sliders') ?>" aria-hidden="true"></i></span><div style="flex:1"><h2><?= h($name($m)) ?></h2></div><span class="sl-pill <?= $m['on'] ? 'delivered' : 'plain' ?>"><?= $m['on'] ? 'On' : 'Off' ?></span></div>
<div class="mg-body"><p class="mg-dim" style="margin-top:0"><?= h($about($m)) ?></p><?= mg_kv([['Customers see it', in_array('Customer portal', $m['tags'], true) ? 'Yes' : 'No'], ['Pages', sl_num(count($m['imp']['pages']))], ['Automatic jobs', count($m['imp']['jobs']) ? sl_num(count($m['imp']['jobs'])) : 'None'], ['Last changed', str_replace(['On since install', 'On since ', 'Off since ', 'Always on'], ['Never', '', '', 'Never'], $m['changed'])]]) ?>
<?php if ($m['imp']['nav']): ?><h3 class="mg-t">Hidden when off</h3><div class="mg-tags"><?php foreach (array_unique($m['imp']['nav']) as $x): ?><span><?= h(str_replace(['AI ', ' & '], ['Mr. GEE ', ' and '], $x)) ?></span><?php endforeach; ?></div><?php endif; ?></div>
<?php if (!$m['core'] && !$m['pinned']): ?><div class="mg-act"><span class="tx" style="flex:1"><b><?= $m['on'] ? 'On for everybody' : 'Off for everybody' ?></b></span><?= $sw($m) ?></div><?php endif; ?><?php endif; ?></section></div></main>
