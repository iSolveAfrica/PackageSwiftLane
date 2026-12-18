<?php /** Render the permission-filtered navigation groups from sl_navResolve(). */
$groupIcons = ['Operations'=>'gauge','Delivery & Riders'=>'truck','Air Shipping'=>'plane','Sea Shipping'=>'ship','Warehouse'=>'warehouse','Notifications & Messages'=>'message','Command Centers'=>'grid','Developer'=>'terminal','Dev & Sec'=>'shield','Support'=>'ticket','Freight'=>'plane','People'=>'users','Finance'=>'card','Insights'=>'chart','Settings'=>'cog','My shipping'=>'box','Account'=>'user'];
// colour key per group (assets/swiftlane/color.css reads data-group)
$groupKeys = ['Operations'=>'ops','Delivery & Riders'=>'riders','Air Shipping'=>'ops','Sea Shipping'=>'freight','Warehouse'=>'ops','Notifications & Messages'=>'support','Command Centers'=>'centers','Developer'=>'dev','Dev & Sec'=>'dev','Support'=>'support','Freight'=>'freight','People'=>'people','Finance'=>'finance','Insights'=>'insights','Settings'=>'settings','My shipping'=>'shipping','Account'=>'account'];
?>
<?php
// A sub-menu with more than this many links (3) becomes its own sidebar view (see the panels below).
if (!defined('SL_NAV_DRILL_MIN')) { define('SL_NAV_DRILL_MIN', 3); }
$slDrill = [];
?>
<?php foreach ($slNav as $g): ?>
  <details class="sl-nav-group<?= in_array($g['label'], ['Dev & Sec', 'Finance & Accounting', 'Command Centers'], true) ? ' sl-nav-zone' : '' ?>" data-group="<?= h($groupKeys[$g['label']] ?? 'ops') ?>"<?= $g['open'] ? ' open' : '' ?>>
    <summary class="sl-gl"><span class="sl-group-icon"><i class="ic i-<?= h($groupIcons[$g['label']] ?? 'grid') ?>" aria-hidden="true"></i></span><span class="sl-group-label"><?= h($g['label']) ?></span><?php if (in_array($g['label'], ['Developer', 'Dev & Sec', 'Finance & Accounting'], true)): ?><span class="pz-gtag" title="Protected area: password confirmation, audit log, watermark and idle lock"><i class="ic i-lock" aria-hidden="true"></i><span class="sr-only">Protected</span></span><?php endif; ?><i class="ic ic-sm i-down sl-group-chevron" aria-hidden="true"></i></summary>
    <nav class="sl-nav" aria-label="<?= h($g['label']) ?>">
      <?php foreach ($g['items'] as $it): ?>
        <?php if (!empty($it['children']) && count($it['children']) > SL_NAV_DRILL_MIN): // a big section: opens its first page and takes over the sidebar
            $slDrill[] = $it; ?>
        <a href="<?= h($it['children'][0]['href']) ?>" class="sl-nav-drill<?= !empty($it['act']) ? ' has-active' : '' ?>" data-drill-open="<?= h($it['id']) ?>"><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i><span><?= h($it['label']) ?></span><?php if ($it['c1'] !== ''): ?><span class="cnt" title="WhatsApp conversations waiting for a person"><?= h($it['c1']) ?></span><?php endif; ?><i class="ic ic-sm i-right sl-nav-chev" aria-hidden="true"></i></a>
        <?php continue; endif; ?>
        <?php if (!empty($it['children'])): // sub-menu: a disclosure (summary = keyboard toggle) holding the child links ?>
        <details class="sl-nav-tree<?= !empty($it['act']) ? ' has-active' : '' ?>" data-nav-tree="<?= h($it['id']) ?>"<?= !empty($it['open']) ? ' open' : '' ?>>
          <summary class="sl-nav-parent"><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i><span><?= h($it['label']) ?></span><?php if ($it['c1'] !== ''): ?><span class="cnt" title="WhatsApp conversations waiting for a person"><?= h($it['c1']) ?></span><?php endif; ?><i class="ic ic-sm i-down sl-nav-chev" aria-hidden="true"></i></summary>
          <div class="sl-nav-sub" role="group" aria-label="<?= h($it['label']) ?>">
            <?php foreach ($it['children'] as $ch): ?>
            <a href="<?= h($ch['href']) ?>" class="<?= h($ch['cls']) ?>" data-shortcut-id="<?= h($ch['id']) ?>"<?= $ch['cls'] ? ' aria-current="page"' : '' ?>><i class="ic <?= h($ch['icon']) ?>" aria-hidden="true"></i><span><?= h($ch['label']) ?></span><?php if ($ch['c1'] !== ''): ?><span class="cnt"><?= h($ch['c1']) ?></span><?php endif; ?></a>
            <?php endforeach; ?>
          </div>
        </details>
        <?php continue; endif; ?>
        <a href="<?= h($it['href']) ?>" class="<?= h($it['cls']) ?>" data-shortcut-id="<?= h($it['id']) ?>"<?= $it['cls'] ? ' aria-current="page"' : '' ?>><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i><span><?= h($it['label']) ?></span><?php if ($it['c1'] !== ''): ?><span class="cnt <?= h($it['ok']) ?>"><?= h($it['c1']) ?> <em><?= h($it['c2']) ?></em></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
  </details>
<?php endforeach; ?>
<?php foreach ($slDrill as $it): $slDrillOn = !empty($it['act']) || !empty($it['open']); ?>
  <section class="sl-drill" data-drill="<?= h($it['id']) ?>" aria-label="<?= h($it['label']) ?>"<?= $slDrillOn ? '' : ' hidden' ?>>
    <button type="button" class="sl-drill-back" data-drill-back><i class="ic ic-sm i-left" aria-hidden="true"></i><span>All menus</span></button>
    <div class="sl-drill-hd"><span class="sl-drill-ic"><i class="ic <?= h($it['icon']) ?>" aria-hidden="true"></i></span><b><?= h($it['label']) ?></b></div>
    <nav class="sl-nav sl-drill-list" aria-label="<?= h($it['label']) ?>">
      <?php foreach ($it['children'] as $ch): ?>
      <a href="<?= h($ch['href']) ?>" class="<?= h($ch['cls']) ?>" data-shortcut-id="<?= h($ch['id']) ?>"<?= $ch['cls'] ? ' aria-current="page"' : '' ?>><i class="ic <?= h($ch['icon']) ?>" aria-hidden="true"></i><span><?= h($ch['label']) ?></span><?php if ($ch['c1'] !== ''): ?><span class="cnt"><?= h($ch['c1']) ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
  </section>
<?php endforeach; ?>
<?php $slTake = $GLOBALS['slSideTakeover'] ?? null; if ($slTake): /* a page's own menu (customer service: views/sl/inc/cs_nav.php) takes over the sidebar */ ?>
  <section class="sl-drill sl-drill-page" data-drill="<?= h($slTake['id']) ?>" aria-label="<?= h($slTake['label']) ?>">
    <button type="button" class="sl-drill-back" data-drill-back><i class="ic ic-sm i-left" aria-hidden="true"></i><span>All menus</span></button>
    <div class="sl-drill-hd"><span class="cs-nav-ic"><i class="ic ic-sm i-ai" aria-hidden="true"></i></span><span class="col"><b><?= h($slTake['label']) ?></b><small class="mut" style="font-size:12px"><?= h($slTake['hint'] ?? '') ?></small></span></div>
    <?= $slTake['html'] ?>
  </section>
<?php endif; ?>
<?php if ($slDrill || $slTake): ?>
<script>/* big sections: open the section view at once on click; "All menus" goes back to the full menu */
(function(){var side=document.getElementById('sl-navigation');if(!side||side.__slDrill)return;side.__slDrill=1;
  function show(id){side.querySelectorAll('.sl-drill').forEach(function(p){p.hidden=p.getAttribute('data-drill')!==id;});side.classList.toggle('is-drilled',!!id);side.scrollTop=0;}
  if(side.querySelector('.sl-drill:not([hidden])'))side.classList.add('is-drilled');
  side.addEventListener('click',function(e){
    var o=e.target.closest('[data-drill-open]');if(o&&!e.metaKey&&!e.ctrlKey&&!e.shiftKey&&e.button===0){show(o.getAttribute('data-drill-open'));try{sessionStorage.removeItem('sl-side-y');}catch(x){}return;}
    var b=e.target.closest('[data-drill-back]');if(!b)return;var id=b.closest('.sl-drill').getAttribute('data-drill');show('');
    var a=side.querySelector('[data-drill-open="'+id+'"]');if(a){var g=a.closest('details');if(g)g.open=true;a.scrollIntoView({block:'center'});a.focus();}
  });})();</script>
<?php endif; ?>
