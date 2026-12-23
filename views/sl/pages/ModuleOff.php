<?php /** A page of a module that is switched off (helpers/sl_modules.php sl_moduleOffPage()). */ ?>
<section class="sl-card pad" style="max-width:520px;margin:48px auto;text-align:center">
  <h1 style="font-size:22px;margin:0 0 8px"><?= h($d['label'] === 'Financial' ? 'Finance' : $d['label']) ?> is switched off</h1>
  <p style="margin:0 0 18px;color:var(--muted)"><?= $d['canSwitch'] ? 'You can switch it on again in Modules.' : 'If you need it, ask your administrator.' ?></p>
  <a class="sl-btn primary" href="<?= h($d['canSwitch'] ? sl_route('ModuleController') : sl_route('Main')) ?>"><?= $d['canSwitch'] ? 'Open Modules' : 'Back to home' ?></a>
</section>
