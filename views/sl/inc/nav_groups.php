<?php
/**
 * Render the permission-filtered navigation from sl_navResolve() as a drill-in sidebar:
 * the main view lists the menus (Operations, Air Shipping, People…); clicking one swaps the
 * whole sidebar for that menu's links, with a Back link to all menus. A link with its own
 * sub-menu (e.g. HR & Payroll) opens a second level with "Back to <menu>". The page you are
 * on opens straight into its menu. Without JavaScript every entry is a plain link.
 */
$groupIcons = ['Operations'=>'gauge','Delivery & Riders'=>'truck','Air Shipping'=>'plane','Sea Shipping'=>'ship','Warehouse'=>'warehouse','Notifications & Messages'=>'message','Command Centers'=>'grid','Developer'=>'terminal','Dev & Sec'=>'shield','Support'=>'ticket','Freight'=>'plane','People'=>'users','Finance'=>'card','Finance & Accounting'=>'card','Insights'=>'chart','Settings'=>'cog','My shipping'=>'box','Account'=>'user','Chat'=>'message'];
// colour key per group (assets/swiftlane/color.css reads data-group)
$groupKeys = ['Operations'=>'ops','Delivery & Riders'=>'riders','Air Shipping'=>'ops','Sea Shipping'=>'freight','Warehouse'=>'ops','Notifications & Messages'=>'support','Command Centers'=>'centers','Developer'=>'dev','Dev & Sec'=>'dev','Support'=>'support','Freight'=>'freight','People'=>'people','Finance'=>'finance','Finance & Accounting'=>'finance','Insights'=>'insights','Settings'=>'settings','My shipping'=>'shipping','Account'=>'account','Chat'=>'support'];
$slProtGroups = ['Developer', 'Dev & Sec', 'Finance & Accounting'];
$slZoneGroups = ['Dev & Sec', 'Finance & Accounting', 'Command Centers'];

/** One link (a page). */
$slNavLink = function (array $it, bool $withCount2 = true): string {
    $cnt = '';
    if ($it['c1'] !== '') {
        $cnt = '<span class="cnt ' . h($it['ok'] ?? '') . '">' . h($it['c1']) . ($withCount2 && ($it['c2'] ?? '') !== '' ? ' <em>' . h($it['c2']) . '</em>' : '') . '</span>';
    }
    return '<a href="' . h($it['href']) . '" class="' . h($it['cls']) . '" data-shortcut-id="' . h($it['id']) . '"' . ($it['cls'] ? ' aria-current="page"' : '') . '><i class="ic ' . h($it['icon']) . '" aria-hidden="true"></i><span>' . h($it['label']) . '</span>' . $cnt . '</a>';
};

// Which panel opens on load: the sub-menu holding this page, else its menu.
$slDrillStart = '';
foreach ($slNav as $gi => $g) {
    foreach ($g['items'] as $it) {
        if (!empty($it['children']) && !empty($it['act'])) { $slDrillStart = 'i-' . $it['id']; break 2; }
    }
    if (!empty($g['open']) && in_array(true, array_column($g['items'], 'act'), true)) { $slDrillStart = 'g' . $gi; break; }
}
if (!empty($GLOBALS['slSideTakeover'])) $slDrillStart = (string) $GLOBALS['slSideTakeover']['id'];
?>
<nav class="sl-nav sl-nav-menus" aria-label="Menus">
<?php foreach ($slNav as $gi => $g): $first = $g['items'][0]; $isCur = in_array(true, array_column($g['items'], 'act'), true); $direct = !empty($g['direct']); /* a one-link menu (Dev & Sec: Swift Lane Shield) opens its page straight away */ ?>
  <a class="sl-ngl<?= $isCur ? ' is-cur' : '' ?><?= in_array($g['label'], $slZoneGroups, true) ? ' sl-nav-zone' : '' ?>" data-group="<?= h($groupKeys[$g['label']] ?? 'ops') ?>" href="<?= h($first['href']) ?>" <?= $direct ? ' title="' . h($first['label']) . '"' : ' data-drill-open="g' . $gi . '" aria-haspopup="true"' ?>><span class="sl-group-icon"><i class="ic i-<?= h($groupIcons[$g['label']] ?? 'grid') ?>" aria-hidden="true"></i></span><span class="sl-group-label"><?= h($g['label']) ?></span><?php if (in_array($g['label'], $slProtGroups, true)): ?><span class="pz-gtag" title="Protected area: password confirmation, audit log, watermark and idle lock"><i class="ic i-lock" aria-hidden="true"></i><span class="sr-only">Protected</span></span><?php endif; ?><?php if ($direct): ?><span class="sl-ngl-n">Shield</span><?php else: ?><span class="sl-ngl-n"><?= count($g['items']) ?></span><?php endif; ?><i class="ic ic-sm i-right sl-nav-chev" aria-hidden="true"></i></a>
<?php endforeach; ?>
</nav>
<?php foreach ($slNav as $gi => $g): if (!empty($g['direct'])) continue; $gk = $groupKeys[$g['label']] ?? 'ops'; ?>
  <section class="sl-drill sl-drill-group" data-drill="g<?= $gi ?>" data-group="<?= h($gk) ?>" aria-label="<?= h($g['label']) ?>"<?= $slDrillStart === 'g' . $gi ? '' : ' hidden' ?>>
    <button type="button" class="sl-drill-back" data-drill-back><i class="ic ic-sm i-left" aria-hidden="true"></i><span>All menus</span></button>
    <div class="sl-drill-hd"><span class="sl-drill-ic"><i class="ic i-<?= h($groupIcons[$g['label']] ?? 'grid') ?>" aria-hidden="true"></i></span><b><?= h($g['label']) ?></b><?php if (in_array($g['label'], $slProtGroups, true)): ?><span class="pz-gtag" title="Protected area"><i class="ic i-lock" aria-hidden="true"></i><span class="sr-only">Protected</span></span><?php endif; ?></div>
    <nav class="sl-nav sl-drill-list" aria-label="<?= h($g['label']) ?>">
      <?php foreach ($g['items'] as $it): ?>
        <?php if (!empty($it['children'])): ?>
        <a href="<?= h($it['children'][0]['href']) ?>" class="sl-nav-drill<?= !empty($it['act']) ? ' has-active' : '' ?>" data-drill-open="i-<?= h($it['id']) ?>" aria-haspopup="true"><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i><span><?= h($it['label']) ?></span><?php if ($it['c1'] !== ''): ?><span class="cnt"><?= h($it['c1']) ?></span><?php endif; ?><i class="ic ic-sm i-right sl-nav-chev" aria-hidden="true"></i></a>
        <?php else: ?>
        <?= $slNavLink($it) ?>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </section>
  <?php foreach ($g['items'] as $it): if (empty($it['children'])) continue; ?>
  <section class="sl-drill sl-drill-sub" data-drill="i-<?= h($it['id']) ?>" data-group="<?= h($gk) ?>" aria-label="<?= h($it['label']) ?>"<?= $slDrillStart === 'i-' . $it['id'] ? '' : ' hidden' ?>>
    <button type="button" class="sl-drill-back" data-drill-back="g<?= $gi ?>"><i class="ic ic-sm i-left" aria-hidden="true"></i><span>Back to <?= h($g['label']) ?></span></button>
    <div class="sl-drill-hd"><span class="sl-drill-ic"><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i></span><span class="col"><b><?= h($it['label']) ?></b><small class="mut"><?= h($g['label']) ?></small></span></div>
    <nav class="sl-nav sl-drill-list" aria-label="<?= h($it['label']) ?>">
      <?php foreach ($it['children'] as $ch): ?><?= $slNavLink($ch, false) ?><?php endforeach; ?>
    </nav>
  </section>
  <?php endforeach; ?>
<?php endforeach; ?>
<?php $slTake = $GLOBALS['slSideTakeover'] ?? null; if ($slTake): /* a page's own menu (customer service: views/sl/inc/cs_nav.php) takes over the sidebar */ ?>
  <section class="sl-drill sl-drill-page" data-drill="<?= h($slTake['id']) ?>" aria-label="<?= h($slTake['label']) ?>">
    <button type="button" class="sl-drill-back" data-drill-back><i class="ic ic-sm i-left" aria-hidden="true"></i><span>All menus</span></button>
    <div class="sl-drill-hd"><span class="cs-nav-ic"><i class="ic ic-sm i-ai" aria-hidden="true"></i></span><span class="col"><b><?= h($slTake['label']) ?></b><small class="mut" style="font-size:12px"><?= h($slTake['hint'] ?? '') ?></small></span></div>
    <?= $slTake['html'] ?>
  </section>
<?php endif; ?>
<script>/* Drill-in sidebar: a menu takes over the sidebar; Back returns to its menu or to all menus. */
(function(){var side=document.getElementById('sl-navigation');if(!side||side.__slDrill)return;side.__slDrill=1;
  function show(id,focusBack){var on=null;side.querySelectorAll('.sl-drill').forEach(function(p){var m=p.getAttribute('data-drill')===id;p.hidden=!m;if(m)on=p;});
    side.classList.toggle('is-drilled',!!on);side.scrollTop=0;try{sessionStorage.removeItem('sl-side-y');}catch(x){}
    if(on&&focusBack){var b=on.querySelector('.sl-drill-back');if(b)b.focus({preventScroll:true});}return on;}
  if(side.querySelector('.sl-drill:not([hidden])'))side.classList.add('is-drilled');
  side.addEventListener('click',function(e){
    var o=e.target.closest('[data-drill-open]');
    if(o&&!e.metaKey&&!e.ctrlKey&&!e.shiftKey&&e.button===0&&side.querySelector('.sl-drill[data-drill="'+o.getAttribute('data-drill-open')+'"]')){e.preventDefault();show(o.getAttribute('data-drill-open'),e.detail===0);return;}
    var b=e.target.closest('[data-drill-back]');if(!b)return;
    var from=b.closest('.sl-drill').getAttribute('data-drill'),to=b.getAttribute('data-drill-back')||'';
    show(to);var a=side.querySelector('[data-drill-open="'+from+'"]');if(a){a.scrollIntoView({block:'center'});a.focus({preventScroll:true});}
  });
})();</script>
