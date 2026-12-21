<?php
/**
 * Carrier logos (carrier_logo_settings.php). One card per shipping company with the logo it shows today;
 * "Upload logo" opens the editor (dataJs/sl/carrier_logos.js) to fit a picture to the 2:1 logo tile:
 * zoom, drag, fit or fill, padding and background, with previews at the sizes used in the app.
 */
$c = $d['counts'];
$can = $d['canEdit'];
?>
<div class="sl-head">
  <div>
    <h1 class="sl-title">Carrier logos</h1>
    <p class="sl-lede">The logo each shipping company shows when staff pick the carrier that brought a package, and wherever the carrier is listed. Upload a company's own logo and fit it to the tile.</p>
  </div>
  <div class="row g8 wrap"><a class="sl-btn ghost" href="<?= h($d['catalog']) ?>"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Shipping companies</a></div>
</div>

<?php if (!$d['ready']): ?>
<div class="sl-banner warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Uploading logos needs a database update: run <span class="mono">migrations/2026_12_22_carrier_logos.sql</span>. Until then logos are matched from the company names.</span></div>
<?php endif; ?>

<div class="cl-stats">
  <span><b><?= (int) $c['upload'] ?></b> uploaded</span>
  <span><b><?= (int) $c['pack'] ?></b> standard</span>
  <span><b><?= (int) $c['none'] ?></b> without a logo</span>
</div>

<?php if (!$d['carriers']): ?>
<section class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-truck" aria-hidden="true"></i></span>No shipping companies yet. Add them in <a href="<?= h($d['catalog']) ?>">Shipping companies</a>.</div></section>
<?php else: ?>
<div class="cl-grid">
  <?php foreach ($d['carriers'] as $r): ?>
  <section class="sl-card cl-card" data-cl-id="<?= (int) $r['id'] ?>" data-cl-name="<?= h($r['name']) ?>" data-cl-edit="<?= h($r['edit'] ? json_encode($r['edit']) : '') ?>">
    <div class="cl-plate">
      <?php if ($r['url'] !== ''): ?><img src="<?= h($r['url']) ?>" alt="<?= h($r['name']) ?> logo" loading="lazy" decoding="async">
      <?php else: ?><span class="cl-ini" aria-hidden="true"><?= h(cdp_carrierInitials($r['name'])) ?></span><?php endif; ?>
    </div>
    <div class="cl-meta">
      <b class="cl-name" title="<?= h($r['name']) ?>"><?= h($r['name']) ?></b>
      <span class="sl-badge <?= $r['source'][0] === 'upload' ? 'ok' : 'plain' ?>"><?= h($r['source'][1]) ?></span>
    </div>
    <?php if ($can): ?>
    <div class="cl-acts">
      <button type="button" class="sl-btn ghost sm" data-cl-upload><i class="ic ic-sm i-upload" aria-hidden="true"></i><?= $r['upload'] ? 'Replace' : 'Upload logo' ?></button>
      <?php if ($r['edit']): ?><button type="button" class="sl-ib" data-cl-adjust aria-label="Adjust the fit of <?= h($r['name']) ?>'s logo" title="Adjust fit"><i class="ic ic-sm i-sliders" aria-hidden="true"></i></button><?php endif; ?>
      <?php if ($r['upload']): ?><button type="button" class="sl-ib" data-sl-action="ajax/sl/carrier_logo_ajax.php" data-p-op="remove" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Remove the uploaded logo of <?= h($r['name']) ?>? It goes back to the standard logo." aria-label="Remove <?= h($r['name']) ?>'s uploaded logo" title="Remove upload"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button><?php endif; ?>
    </div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($can): ?>
<div class="sl-dialog" id="cl-editor" hidden><div class="sl-modal cl-modal" role="dialog" aria-labelledby="cl-editor-h">
  <div class="row g8"><h2 class="sl-ct grow" id="cl-editor-h">Fit the logo</h2><button type="button" class="sl-ib sm" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
  <p class="mut sm" id="cl-editor-for"></p>

  <label class="cl-drop" data-cl-drop>
    <input type="file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" data-cl-file class="cl-file">
    <i class="ic i-upload" aria-hidden="true"></i>
    <span><b>Choose a picture</b> or drop it here</span>
    <small>PNG with a transparent background works best. JPG, WebP and SVG are fine too.</small>
  </label>

  <div class="cl-work" data-cl-work hidden>
    <div class="cl-stage-wrap">
      <canvas class="cl-stage" width="512" height="256" data-cl-stage aria-label="Logo preview. Drag to move, scroll or use the zoom slider to resize." tabindex="0"></canvas>
      <span class="cl-guide" aria-hidden="true"></span>
    </div>
    <div class="cl-controls">
      <div class="cl-seg" role="group" aria-label="Fit">
        <button type="button" data-cl-fit="contain" aria-pressed="true"><i class="ic ic-sm i-expand" aria-hidden="true"></i>Fit</button>
        <button type="button" data-cl-fit="cover" aria-pressed="false"><i class="ic ic-sm i-image" aria-hidden="true"></i>Fill</button>
        <button type="button" data-cl-center><i class="ic ic-sm i-pin" aria-hidden="true"></i>Center</button>
      </div>
      <label class="cl-range"><span>Zoom</span><input type="range" min="10" max="400" step="1" value="100" data-cl-zoom aria-label="Zoom"><output data-cl-zoom-out>100%</output></label>
      <label class="cl-range"><span>Space around</span><input type="range" min="0" max="30" step="1" value="8" data-cl-pad aria-label="Space around the logo"><output data-cl-pad-out>8%</output></label>
      <div class="cl-seg" role="group" aria-label="Background">
        <button type="button" data-cl-bg="transparent" aria-pressed="true">Transparent</button>
        <button type="button" data-cl-bg="white" aria-pressed="false">White</button>
      </div>
      <label class="cl-check"><input type="checkbox" data-cl-trim checked> Trim empty edges of the picture</label>
      <button type="button" class="sl-btn ghost sm cl-other" data-cl-other><i class="ic ic-sm i-image" aria-hidden="true"></i>Use another picture</button>
    </div>
    <div class="cl-previews" aria-label="How it will look">
      <div><small>In the carrier picker</small>
        <span class="sl-carpick-opt on cl-prev-tile" aria-hidden="true"><span class="sl-carlogo"><img alt="" data-cl-prev></span><span class="sl-carpick-nm" data-cl-prev-name></span><span class="sl-carpick-tick"><i class="ic i-check"></i></span></span>
      </div>
      <div><small>In lists</small><span class="sl-carmark"><span class="sl-carlogo xs"><img alt="" data-cl-prev></span><span class="sl-carmark-nm" data-cl-prev-name></span></span></div>
      <div><small>On details</small><span class="sl-carlogo md"><img alt="" data-cl-prev></span></div>
    </div>
  </div>

  <div class="row g8 wrap cl-foot">
    <button type="button" class="sl-btn" data-cl-save disabled><i class="ic ic-sm i-check" aria-hidden="true"></i>Save logo</button>
    <button type="button" class="sl-btn ghost" data-sl-close>Cancel</button>
    <span class="mut sm" data-cl-msg aria-live="polite"></span>
  </div>
</div></div>
<?php endif; ?>
