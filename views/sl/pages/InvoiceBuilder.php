<?php
/** Invoice Builder (invoice_builder.php): templates, template editor, build an invoice, built invoices. Logic: helpers/invoice_builder.php. */
if (!isset($d)) { $d = []; }
$view = $d['view'] ?? 'templates';
$post = $d['post'] ?? [];
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$tabs = [];
if ($d['manage'] ?? false) $tabs['templates'] = 'Templates';
if ($d['build'] ?? false) { $tabs['build'] = 'Build invoice'; $tabs['built'] = 'Built invoices'; }
$on = $view === 'template' ? 'templates' : $view;
$chk = fn($v) => $v ? ' checked' : '';
?>
<div class="ib-page">
<nav class="ib-tabs" aria-label="Invoice Builder"><?php foreach ($tabs as $k => $label): ?><a href="invoice_builder.php?view=<?= h($k) ?>"<?= $on === $k ? ' class="on" aria-current="page"' : '' ?>><?= h($label) ?></a><?php endforeach; ?></nav>
<?php if ($d['flash'] ?? ''): ?><div class="fr-ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= h($d['flash']) ?></div><?php endif; ?>
<?php if ($d['error'] ?? ''): ?><div class="sl-banner warn" role="alert"><?= h($d['error']) ?></div><?php endif; ?>

<?php if ($view === 'templates'): ?>
<div class="sl-head"><div><h1 class="sl-title">Invoice templates</h1><p class="sl-lede">How invoices look on paper and as PDF. A published version never changes: editing it starts a new draft, and invoices already built keep the version they were built with.</p></div>
  <div class="row g8 wrap"><a class="sl-btn" href="invoice_builder.php?view=template&amp;id=0"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New template</a><a class="sl-btn ghost" href="invoice_builder.php?view=templates&amp;export=csv"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a></div>
</div>
<section class="sl-card ib-list">
  <?php if (!$d['rows']): ?><div class="sl-empty">No templates yet.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">#ID</th><th scope="col">Preview</th><th scope="col">Name</th><th scope="col">Created by</th><th scope="col">Created at</th><th scope="col">Active</th><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): ?>
    <tr>
      <td data-l="#ID" class="mut">#<?= (int) $r['id'] ?></td>
      <td data-l="Preview"><a class="ib-swatch" href="invoice_builder.php?view=preview&amp;id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener" style="--sw:<?= h($r['color']) ?>" aria-label="Preview <?= h($r['name']) ?>"><i></i><i></i><i></i></a></td>
      <td data-l="Name"><a class="ib-name" href="invoice_builder.php?view=template&amp;id=<?= (int) $r['id'] ?>"><?= h($r['name']) ?></a>
        <span class="sub mut sm">v<?= (int) $r['ver'] ?><?= $r['pub'] ? ((int) $r['pub'] === (int) $r['ver'] ? ' · published' : ' · draft (v' . (int) $r['pub'] . ' published)') : ' · draft, not published' ?><?= $r['used'] ? ' · ' . (int) $r['used'] . ' invoice' . ((int) $r['used'] === 1 ? '' : 's') : '' ?></span></td>
      <td data-l="Created by"><?= h($r['author']) ?></td>
      <td data-l="Created at" class="nw"><?= h(sl_date($r['created_at'], 'j M Y')) ?></td>
      <td data-l="Active"><form method="post" action="invoice_builder.php?view=templates"><?= $csrf ?><input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="on" value="<?= $r['active'] ? '' : '1' ?>">
        <button class="ib-toggle<?= $r['active'] ? ' on' : '' ?>" type="submit" role="switch" aria-checked="<?= $r['active'] ? 'true' : 'false' ?>" aria-label="Active: <?= h($r['name']) ?>"><i></i></button></form></td>
      <td class="tr"><div class="ib-acts">
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=preview&amp;id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">Html Preview</a>
        <form method="post" action="invoice_builder.php?view=templates"><?= $csrf ?><input type="hidden" name="op" value="clone"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="sl-btn ghost sm" type="submit">Clone</button></form>
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=template&amp;id=<?= (int) $r['id'] ?>">Edit</a>
        <?php if (!(int) $r['used']): ?><form method="post" action="invoice_builder.php?view=templates" onsubmit="return confirm('Delete this template and all its versions?')"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="sl-btn ghost sm ib-danger" type="submit">Delete</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>

<?php elseif ($view === 'template'): $t = $d['t']; $s = $d['s']; $lv = $d['latest']; ?>
<div class="sl-head"><div><a class="mut sm" href="invoice_builder.php?view=templates">← Templates</a><h1 class="sl-title"><?= $t['id'] ? h($t['name']) : 'New template' ?></h1>
  <p class="sl-lede"><?php if ($lv): ?>Editing <?= $lv['status'] === 'draft' ? 'draft v' . (int) $lv['version_no'] : 'published v' . (int) $lv['version_no'] . ' — saving starts draft v' . ((int) $lv['version_no'] + 1) ?>.<?php else: ?>Starts as draft v1.<?php endif; ?> <?= $d['used'] ? (int) $d['used'] . ' invoice(s) were built with this template; they keep their version.' : '' ?></p></div>
  <?php if ($t['id']): ?><a class="sl-btn ghost" href="invoice_builder.php?view=preview&amp;id=<?= (int) $t['id'] ?>" target="_blank" rel="noopener">Html Preview</a><?php endif; ?>
</div>
<form class="ib-editor" method="post" action="invoice_builder.php?view=template&amp;id=<?= (int) $t['id'] ?>" data-ib-form>
  <?= $csrf ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
  <div class="ib-settings">
    <details class="sl-card ib-sec" open><summary>Template</summary><div class="ib-grid">
      <label class="sl-field ib-span2"><span class="sl-lab">Name <b class="req">*</b></span><input class="sl-in" name="name" maxlength="120" required value="<?= h($t['name']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">List colour</span><input class="sl-in ib-color" type="color" name="color" value="<?= h($t['color']) ?>"></label>
      <label class="ib-check"><input type="checkbox" name="active" value="1"<?= $chk($t['active']) ?>> Active (can be used to build invoices)</label>
    </div></details>

    <details class="sl-card ib-sec" open><summary>Page &amp; colours</summary><div class="ib-grid">
      <label class="sl-field"><span class="sl-lab">Background</span><input class="sl-in ib-color" type="color" name="s[page][bg]" value="<?= h($s['page']['bg']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Text</span><input class="sl-in ib-color" type="color" name="s[page][text]" value="<?= h($s['page']['text']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Accent (lines, totals)</span><input class="sl-in ib-color" type="color" name="s[page][accent]" value="<?= h($s['page']['accent']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Orientation</span><select class="sl-in" name="s[page][orientation]"><?php foreach (['portrait' => 'Portrait (A4)', 'landscape' => 'Landscape (A4)'] as $k => $l): ?><option value="<?= $k ?>"<?= $s['page']['orientation'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label class="sl-field"><span class="sl-lab">Font</span><select class="sl-in" name="s[page][font]"><?php foreach ($d['fonts'] as $k => $f): ?><option value="<?= h($k) ?>"<?= $s['page']['font'] === $k ? ' selected' : '' ?>><?= h($f[0]) ?></option><?php endforeach; ?></select></label>
      <label class="sl-field"><span class="sl-lab">Table header</span><input class="sl-in ib-color" type="color" name="s[rows][thead_bg]" value="<?= h($s['rows']['thead_bg']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Table header text</span><input class="sl-in ib-color" type="color" name="s[rows][thead_fg]" value="<?= h($s['rows']['thead_fg']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Odd rows</span><input class="sl-in ib-color" type="color" name="s[rows][odd]" value="<?= h($s['rows']['odd']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Even rows</span><input class="sl-in ib-color" type="color" name="s[rows][even]" value="<?= h($s['rows']['even']) ?>"></label>
      <label class="ib-check"><input type="checkbox" name="s[rows][striped]" value="1"<?= $chk($s['rows']['striped']) ?>> Striped rows</label>
    </div></details>

    <details class="sl-card ib-sec" open><summary>Logo, QR &amp; title</summary><div class="ib-grid">
      <label class="ib-check"><input type="checkbox" name="s[logo][show]" value="1"<?= $chk($s['logo']['show']) ?>> Show logo</label>
      <label class="sl-field"><span class="sl-lab">Logo width (px)</span><input class="sl-in" type="number" min="40" max="320" name="s[logo][width]" value="<?= (int) $s['logo']['width'] ?>"></label>
      <label class="sl-field"><span class="sl-lab">Logo alignment</span><select class="sl-in" name="s[logo][align]"><?php foreach (['left', 'center', 'right'] as $k): ?><option value="<?= $k ?>"<?= $s['logo']['align'] === $k ? ' selected' : '' ?>><?= ucfirst($k) ?></option><?php endforeach; ?></select></label>
      <label class="ib-check"><input type="checkbox" name="s[qr][show]" value="1"<?= $chk($s['qr']['show']) ?>> QR code (tracking link)</label>
      <label class="sl-field ib-span2"><span class="sl-lab">Title text</span><input class="sl-in" name="s[title][text]" maxlength="60" value="<?= h($s['title']['text']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Title colour</span><input class="sl-in ib-color" type="color" name="s[title][color]" value="<?= h($s['title']['color']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Title size (px)</span><input class="sl-in" type="number" min="12" max="56" name="s[title][size]" value="<?= (int) $s['title']['size'] ?>"></label>
      <label class="sl-field"><span class="sl-lab">Title font</span><select class="sl-in" name="s[title][font]"><?php foreach ($d['fonts'] as $k => $f): ?><option value="<?= h($k) ?>"<?= $s['title']['font'] === $k ? ' selected' : '' ?>><?= h($f[0]) ?></option><?php endforeach; ?></select></label>
    </div></details>

    <details class="sl-card ib-sec" open><summary>Invoice info, sender &amp; receiver</summary>
      <fieldset class="ib-fs"><legend>Invoice info</legend><?php foreach (['number' => 'Invoice number', 'date' => 'Date', 'due_date' => 'Due date', 'amount' => 'Amount', 'status' => 'Status'] as $k => $l): ?><label class="ib-check"><input type="checkbox" name="s[info][<?= $k ?>]" value="1"<?= $chk($s['info'][$k]) ?>> <?= $l ?></label><?php endforeach; ?></fieldset>
      <fieldset class="ib-fs"><legend>Sender (your company)</legend><?php foreach (['phone' => 'Phone', 'email' => 'E-mail', 'website' => 'Website', 'address' => 'Address', 'vat' => 'VAT number', 'sales_person' => 'Sales person'] as $k => $l): ?><label class="ib-check"><input type="checkbox" name="s[sender][<?= $k ?>]" value="1"<?= $chk($s['sender'][$k]) ?>> <?= $l ?></label><?php endforeach; ?></fieldset>
      <fieldset class="ib-fs"><legend>Receiver</legend>
        <label class="ib-check"><input type="checkbox" name="s[receiver][billing]" value="1"<?= $chk($s['receiver']['billing']) ?>> Billing to</label>
        <label class="sl-field"><span class="sl-lab">Billing heading</span><input class="sl-in" name="s[receiver][billing_label]" maxlength="40" value="<?= h($s['receiver']['billing_label']) ?>"></label>
        <label class="ib-check"><input type="checkbox" name="s[receiver][shipping]" value="1"<?= $chk($s['receiver']['shipping']) ?>> Shipping to</label>
        <label class="sl-field"><span class="sl-lab">Shipping heading</span><input class="sl-in" name="s[receiver][shipping_label]" maxlength="40" value="<?= h($s['receiver']['shipping_label']) ?>"></label>
      </fieldset>
    </details>

    <details class="sl-card ib-sec" open><summary>Item columns</summary>
      <p class="mut sm">Tick the columns to show; use the arrows to set their order. A ticked column with no value on any line is left out of the printed invoice.</p>
      <ol class="ib-cols" data-ib-cols>
        <?php $order = array_merge($s['columns'], array_values(array_diff(array_keys($d['cols']), $s['columns']))); foreach ($order as $k): ?>
        <li><label class="ib-check"><input type="checkbox" name="s[columns][]" value="<?= h($k) ?>"<?= $chk(in_array($k, $s['columns'], true)) ?>> <?= h($k === 'no' ? '# (line number)' : ($k === 'item' ? 'Item name' : $d['cols'][$k][0])) ?></label>
          <span><button type="button" class="ib-mv" data-mv="-1" aria-label="Move up">↑</button><button type="button" class="ib-mv" data-mv="1" aria-label="Move down">↓</button></span></li>
        <?php endforeach; ?>
      </ol>
    </details>

    <details class="sl-card ib-sec" open><summary>Totals &amp; payment</summary><div class="ib-grid">
      <?php foreach (['subtotal' => 'Subtotal', 'taxes' => 'Taxes (when a tax line has no name)', 'discount' => 'Discount', 'grand_total' => 'Grand total', 'payment_amount' => 'Payment amount', 'balance' => 'Balance due'] as $k => $l): ?>
      <label class="sl-field"><span class="sl-lab"><?= h($l) ?> label</span><input class="sl-in" name="s[totals][<?= $k ?>]" maxlength="40" value="<?= h($s['totals'][$k]) ?>"></label>
      <?php endforeach; ?>
      <label class="ib-check ib-span2"><input type="checkbox" name="s[payment][method]" value="1"<?= $chk($s['payment']['method']) ?>> Show payment method</label>
      <label class="ib-check ib-span2"><input type="checkbox" name="s[bank][show]" value="1"<?= $chk($s['bank']['show']) ?>> Show bank information</label>
    </div>
      <div class="sl-field"><span class="sl-lab">Bank information</span><?php $rich = function (string $name, string $html, string $ph) { ?>
        <div class="ib-rich"><div class="ib-tools" role="toolbar" aria-label="Formatting"><button type="button" data-cmd="bold" title="Bold"><b>B</b></button><button type="button" data-cmd="italic" title="Italic"><i>I</i></button><button type="button" data-cmd="underline" title="Underline"><u>U</u></button><button type="button" data-cmd="insertUnorderedList" title="Bullet list">•</button><button type="button" data-cmd="insertOrderedList" title="Numbered list">1.</button><button type="button" data-cmd="createLink" title="Link">🔗</button><button type="button" data-cmd="removeFormat" title="Clear formatting">⌫</button></div>
          <div class="ib-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?= h($ph) ?>" data-ph="<?= h($ph) ?>" data-ib-area><?= $html ?></div><textarea name="<?= h($name) ?>" hidden data-ib-src><?= h($html) ?></textarea></div>
      <?php }; $rich('s[bank][html]', $s['bank']['html'], 'Bank name, account name, account number, branch / SWIFT'); ?></div>
    </details>

    <details class="sl-card ib-sec" open><summary>Signature &amp; messages</summary><div class="ib-grid">
      <label class="ib-check ib-span2"><input type="checkbox" name="s[signature][show]" value="1"<?= $chk($s['signature']['show']) ?>> Signature line</label>
      <label class="sl-field"><span class="sl-lab">Signature label</span><input class="sl-in" name="s[signature][label]" maxlength="60" value="<?= h($s['signature']['label']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Signed by (optional)</span><input class="sl-in" name="s[signature][name]" maxlength="80" value="<?= h($s['signature']['name']) ?>"></label>
    </div>
      <div class="sl-field"><span class="sl-lab">Delivery note</span><?php $rich('s[messages][delivery_note]', $s['messages']['delivery_note'], 'e.g. Collect at the Accra hub with your locker ID'); ?></div>
      <div class="sl-field"><span class="sl-lab">Client note <span class="mut sm">(default; each invoice can write its own)</span></span><?php $rich('s[messages][client_note]', $s['messages']['client_note'], 'e.g. Thank you for shipping with us'); ?></div>
      <div class="sl-field"><span class="sl-lab">Terms &amp; conditions</span><?php $rich('s[messages][terms]', $s['messages']['terms'], 'Payment terms, storage fees, claims…'); ?></div>
    </details>

    <?php if ($d['versions']): ?>
    <details class="sl-card ib-sec"><summary>Versions (<?= count($d['versions']) ?>)</summary><ul class="ib-vers">
      <?php foreach ($d['versions'] as $v): ?><li><b>v<?= (int) $v['version_no'] ?></b> <?= sl_pill($v['status'] === 'published' ? 'Published' : 'Draft', $v['status'] === 'published' ? 'delivered' : 'pending') ?>
        <span class="mut sm"><?= $v['published_at'] ? h(sl_date($v['published_at'], 'j M Y H:i')) . ($v['publisher'] ? ' · ' . h($v['publisher']) : '') : 'edited ' . h(sl_ago($v['updated_at'] ?: $v['created_at'])) ?></span>
        <a class="sm" href="invoice_builder.php?view=preview&amp;id=<?= (int) $t['id'] ?>&amp;version=<?= (int) $v['version_no'] ?>" target="_blank" rel="noopener">Preview</a></li><?php endforeach; ?>
    </ul></details>
    <?php endif; ?>

    <div class="ib-save">
      <button class="sl-btn ghost" type="submit" name="op" value="save">Save draft</button>
      <button class="sl-btn" type="submit" name="op" value="publish" onclick="return confirm('Publish? New invoices will use this version. Published versions cannot be changed.')"><i class="ic ic-sm i-check" aria-hidden="true"></i>Publish</button>
      <a class="sl-btn ghost" href="invoice_builder.php?view=templates">Cancel</a>
    </div>
  </div>
  <aside class="ib-preview"><div class="ib-preview-head"><b>Live preview</b><span class="mut sm">Sample invoice: long description, several taxes, missing fields</span></div>
    <iframe name="ib-live" title="Live preview" data-ib-frame></iframe></aside>
</form>
<script>
(function(){
 const f=document.querySelector('[data-ib-form]');if(!f)return;
 const frame=f.querySelector('[data-ib-frame]');
 function sync(){f.querySelectorAll('.ib-rich').forEach(r=>{r.querySelector('[data-ib-src]').value=r.querySelector('[data-ib-area]').innerHTML;});}
 let tm=null;
 function render(){sync();const a=f.getAttribute('action'),t=f.getAttribute('target');f.setAttribute('action','invoice_builder.php?view=render');f.setAttribute('target','ib-live');
  HTMLFormElement.prototype.submit.call(f);if(a===null)f.removeAttribute('action');else f.setAttribute('action',a);if(t===null)f.removeAttribute('target');else f.setAttribute('target',t);}
 const later=()=>{clearTimeout(tm);tm=setTimeout(render,350);};
 f.addEventListener('input',later);f.addEventListener('change',later);
 f.querySelectorAll('.ib-rich').forEach(r=>{const area=r.querySelector('[data-ib-area]');
  r.querySelectorAll('[data-cmd]').forEach(b=>b.addEventListener('click',()=>{area.focus();let v=null;if(b.dataset.cmd==='createLink'){v=prompt('Link address (https://…)','https://');if(!v)return;}document.execCommand(b.dataset.cmd,false,v);later();}));});
 f.querySelector('[data-ib-cols]').addEventListener('click',e=>{const b=e.target.closest('[data-mv]');if(!b)return;const li=b.closest('li'),dir=+b.dataset.mv;
  if(dir<0&&li.previousElementSibling)li.parentNode.insertBefore(li,li.previousElementSibling);else if(dir>0&&li.nextElementSibling)li.parentNode.insertBefore(li.nextElementSibling,li);b.focus();later();});
 f.addEventListener('submit',sync);
 render();
})();
</script>

<?php elseif ($view === 'build'): $pick = $d['pick']; ?>
<div class="sl-head"><div><h1 class="sl-title">Build invoice</h1><p class="sl-lede">Pick a template and a shipment. The invoice keeps the template's current published version, so later template changes never alter it. Amounts come from the shipment as billed.</p></div></div>
<form class="sl-card ib-search" method="get" action="invoice_builder.php">
  <input type="hidden" name="view" value="build">
  <label class="sl-field grow"><span class="sl-lab">Find a shipment</span><input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Tracking number, customer name, locker or e-mail" minlength="2" required></label>
  <button class="sl-btn ghost" type="submit">Search</button>
</form>
<form class="sl-card ib-build" method="post" action="invoice_builder.php?view=build&amp;q=<?= h(rawurlencode($d['q'])) ?>" data-ib-build>
  <?= $csrf ?><input type="hidden" name="op" value="build">
  <?php if ($d['q'] !== ''): ?>
  <fieldset class="ib-fs"><legend>Shipment</legend>
    <?php if (!$d['results']): ?><p class="mut">No shipments match “<?= h($d['q']) ?>”.</p><?php else: ?>
    <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col"></th><th scope="col">Tracking #</th><th scope="col">Type</th><th scope="col">Customer</th><th scope="col">Date</th><th scope="col" class="num">Total</th><th scope="col">Invoice status</th></tr></thead><tbody>
    <?php $sel = (string) ($post['order'] ?? (count($d['results']) === 1 ? $d['results'][0]['kind'] . ':' . $d['results'][0]['id'] : '')); foreach ($d['results'] as $r): $val = $r['kind'] . ':' . $r['id']; ?>
      <tr><td><input type="radio" name="order" value="<?= h($val) ?>" id="o-<?= h(str_replace(':', '-', $val)) ?>" required<?= $sel === $val ? ' checked' : '' ?>></td>
        <td data-l="Tracking #"><label for="o-<?= h(str_replace(':', '-', $val)) ?>"><b><?= h($r['track']) ?></b></label></td><td data-l="Type"><?= $r['kind'] === 'sea' ? 'Sea package' : 'Air shipment' ?></td>
        <td data-l="Customer"><?= h($r['customer']) ?></td><td data-l="Date" class="nw"><?= h($r['date']) ?></td><td data-l="Total" class="num"><?= h($r['total']) ?></td>
        <td data-l="Invoice status"><?= sl_pill($r['status'][0], ['paid' => 'paid', 'due' => 'pending', 'overdue' => 'overdue'][$r['status'][1]] ?? 'plain') ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </fieldset>
  <?php else: ?><p class="mut">Search for a shipment above to build its invoice.</p><?php endif; ?>
  <div class="ib-grid">
    <label class="sl-field ib-span2"><span class="sl-lab">Template <b class="req">*</b></span><select class="sl-in" name="template_id" required>
      <?php if (!$d['templates']): ?><option value="">No active published templates</option><?php endif; ?>
      <?php foreach ($d['templates'] as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($post['template_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?> · v<?= (int) $t['pub'] ?></option><?php endforeach; ?></select></label>
    <label class="sl-field ib-span2"><span class="sl-lab">Description <span class="mut sm">(printed under the addresses)</span></span><textarea class="sl-in" name="description" rows="2" maxlength="500" placeholder="e.g. Shipment of 3 cartons, Guangzhou → Accra, November consolidation"><?= h($post['description'] ?? '') ?></textarea></label>
    <div class="sl-field ib-span2"><span class="sl-lab">Client note <span class="mut sm">(leave empty to use the template's note)</span></span>
      <textarea class="sl-in" name="client_note" rows="4" maxlength="4000" data-ib-note><?= h($post['client_note'] ?? '') ?></textarea>
      <?php if ($d['ai']): ?><div class="row g8 ib-ai"><button class="sl-btn ghost sm" type="button" data-ib-ai>✨ Write client note</button><span class="mut sm" data-ib-ai-msg aria-live="polite"></span></div><?php endif; ?>
    </div>
  </div>
  <div class="row g8"><button class="sl-btn" type="submit"<?= $d['results'] && $d['templates'] ? '' : ' disabled' ?>><i class="ic ic-sm i-check" aria-hidden="true"></i>Build invoice</button><a class="sl-btn ghost" href="invoice_builder.php?view=built">Built invoices</a></div>
</form>
<?php if ($d['ai']): ?>
<script>
(function(){
 const f=document.querySelector('[data-ib-build]'),b=f&&f.querySelector('[data-ib-ai]');if(!b)return;
 const msg=f.querySelector('[data-ib-ai-msg]'),note=f.querySelector('[data-ib-note]');
 b.addEventListener('click',async()=>{const o=f.querySelector('[name=order]:checked');if(!o){msg.textContent='Choose a shipment first.';return;}
  const fd=new FormData();fd.append('_csrf_token',f.querySelector('[name=_csrf_token]').value);fd.append('order',o.value);fd.append('description',f.querySelector('[name=description]').value);
  b.disabled=true;msg.textContent='Writing…';
  try{const r=await fetch('ajax/sl/invoice_builder_ai.php',{method:'POST',body:fd,credentials:'same-origin'});const j=await r.json();
   if(r.ok&&j.note){note.value=j.note;msg.textContent='Draft written. Check it before you build.';}else msg.textContent=j.message||'The assistant is unavailable.';}
  catch(e){msg.textContent='The assistant is unavailable.';}finally{b.disabled=false;}});
})();
</script>
<?php endif; ?>

<?php elseif ($view === 'built' && isset($d['inv'])): $inv = $d['inv']; ?>
<div class="sl-head"><div><a class="mut sm" href="invoice_builder.php?view=built">← Built invoices</a><h1 class="sl-title">Invoice <?= h($inv['invoice_no']) ?></h1>
  <p class="sl-lede"><?= h($inv['customer_name']) ?> · <?= h($d['tplName']) ?> v<?= (int) $d['verNo'] ?> · built <?= h(sl_date($inv['built_at'], 'j M Y H:i')) ?><?= $d['builder'] ? ' by ' . h($d['builder']) : '' ?>
  <?php if ($d['newer'] > $d['verNo']): ?><br><span class="sm">The template now has v<?= (int) $d['newer'] ?>; this invoice stays on v<?= (int) $d['verNo'] ?>, the version it was issued with.</span><?php endif; ?></p></div>
  <div class="row g8 wrap"><a class="sl-btn" href="invoice_builder.php?view=print&amp;id=<?= (int) $inv['id'] ?>&amp;do=print" target="_blank" rel="noopener">🖨 Print</a><a class="sl-btn ghost" href="invoice_builder.php?view=print&amp;id=<?= (int) $inv['id'] ?>&amp;do=pdf" target="_blank" rel="noopener">⬇ Download PDF</a><a class="sl-btn ghost" href="invoice_builder.php?view=print&amp;id=<?= (int) $inv['id'] ?>" target="_blank" rel="noopener">Open</a></div>
</div>
<div class="ib-detail">
  <iframe class="sl-card ib-doc" src="invoice_builder.php?view=print&amp;id=<?= (int) $inv['id'] ?>&amp;embed=1" title="Invoice <?= h($inv['invoice_no']) ?>"></iframe>
  <aside class="ib-side">
    <form class="sl-card ib-mail" id="email" method="post" action="invoice_builder.php?view=built&amp;id=<?= (int) $inv['id'] ?>"><?= $csrf ?><input type="hidden" name="op" value="email"><input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
      <h2 class="sl-ct">E-mail</h2>
      <label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" type="email" name="to" required value="<?= h($post['to'] ?? $d['email']) ?>" placeholder="customer@example.com"></label>
      <p class="mut sm">Sends a link to this invoice that works for 30 days without logging in.</p>
      <button class="sl-btn" type="submit">Send e-mail</button>
    </form>
    <section class="sl-card ib-log"><h2 class="sl-ct">Delivery log</h2>
      <?php if (!$d['log']): ?><p class="mut sm">Not printed, downloaded or e-mailed yet.</p><?php else: ?><ul>
      <?php foreach ($d['log'] as $e): ?><li><b><?= h(ucfirst((string) ($e['event'] ?? ''))) ?></b><?= !empty($e['to']) ? ' to ' . h($e['to']) : '' ?><span class="mut sm"><?= h(sl_date($e['at'] ?? '', 'j M Y H:i')) ?> · <?= h($e['by_name'] ?? '') ?></span></li><?php endforeach; ?>
      </ul><?php endif; ?>
    </section>
  </aside>
</div>

<?php else: /* built list */ ?>
<div class="sl-head"><div><h1 class="sl-title">Built invoices</h1><p class="sl-lede">Invoices built from shipments with an invoice template. Each one keeps the template version it was issued with.</p></div>
  <a class="sl-btn" href="invoice_builder.php?view=build"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Build invoice</a></div>
<form class="sl-card ib-search" method="get" action="invoice_builder.php"><input type="hidden" name="view" value="built">
  <label class="sl-field grow"><span class="sl-lab">Search</span><input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Invoice # or customer"></label>
  <button class="sl-btn ghost" type="submit">Apply</button><?php if ($d['q'] !== ''): ?><a class="sl-btn ghost" href="invoice_builder.php?view=built">Clear</a><?php endif; ?>
</form>
<section class="sl-card ib-list">
  <?php if (!$d['rows']): ?><div class="sl-empty">No invoices<?= $d['q'] !== '' ? ' match this search' : ' built yet' ?>.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Invoice #</th><th scope="col">Template</th><th scope="col">Customer</th><th scope="col">Invoice status</th><th scope="col">Built</th><th scope="col">Options</th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): ?>
    <tr>
      <td data-l="Invoice #"><a class="ib-name" href="invoice_builder.php?view=built&amp;id=<?= (int) $r['id'] ?>"><?= h($r['invoice_no']) ?></a><span class="sub mut sm"><?= $r['order_kind'] === 'sea' ? 'Sea package' : 'Air shipment' ?><?= $r['sent'] ? ' · ' . (int) $r['sent'] . ' sent / printed' : '' ?></span></td>
      <td data-l="Template"><?= h($r['tpl'] ?? 'Deleted') ?> <span class="mut sm">v<?= (int) $r['version_no'] ?></span></td>
      <td data-l="Customer"><?= h($r['customer_name']) ?></td>
      <td data-l="Invoice status"><?= sl_pill($r['status'][0], ['paid' => 'paid', 'due' => 'pending', 'overdue' => 'overdue'][$r['status'][1]] ?? 'plain') ?></td>
      <td data-l="Built" class="nw"><?= h(sl_date($r['built_at'], 'j M Y')) ?></td>
      <td><div class="ib-acts">
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=built&amp;id=<?= (int) $r['id'] ?>">View</a>
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=print&amp;id=<?= (int) $r['id'] ?>&amp;do=print" target="_blank" rel="noopener">Print</a>
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=print&amp;id=<?= (int) $r['id'] ?>&amp;do=pdf" target="_blank" rel="noopener">PDF</a>
        <a class="sl-btn ghost sm" href="invoice_builder.php?view=built&amp;id=<?= (int) $r['id'] ?>#email">Email</a>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="mut sm ib-count">Showing <?= count($d['rows']) ?> invoice<?= count($d['rows']) === 1 ? '' : 's' ?></p>
  <?php endif; ?>
</section>
<?php endif; ?>
</div>
