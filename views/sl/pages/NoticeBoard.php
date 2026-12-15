<?php
/** Notice Board (notice_board.php): list, add form, one notice. Logic: helpers/notice_board.php. */
if (!isset($d)) { $d = []; }
$mode = $d['mode'] ?? 'list';
$post = $d['post'] ?? [];
?>
<div class="nb-page">
<?php if ($d['flash'] ?? ''): ?><div class="fr-ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= h($d['flash']) ?></div><?php endif; ?>
<?php if ($d['error'] ?? ''): ?><div class="sl-banner warn" role="alert"><?= h($d['error']) ?></div><?php endif; ?>

<?php if ($mode === 'list'): ?>
<div class="sl-head"><div><h1 class="sl-title">Notice Board</h1><p class="sl-lede">Notices for the team and for clients: holidays, training, policy changes. Everyone it is for gets it in the app and by WhatsApp or e-mail.</p></div>
  <?php if ($d['manage']): ?><div class="row g8 wrap"><a class="sl-btn" href="notice_board.php?new=1"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add new notice</a><a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a></div><?php endif; ?>
</div>
<form class="sl-card nb-filters" method="get">
  <label class="sl-field"><span class="sl-lab">From</span><input class="sl-in" type="date" name="from" value="<?= h($d['from']) ?>"></label>
  <label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" type="date" name="to" value="<?= h($d['to']) ?>"></label>
  <label class="sl-field grow"><span class="sl-lab">Search</span><input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Start typing to search"></label>
  <button class="sl-btn ghost" type="submit">Apply</button><?php if ($d['q'] || $d['from'] || $d['to']): ?><a class="sl-btn ghost" href="notice_board.php">Clear</a><?php endif; ?>
</form>
<section class="sl-card nb-list">
  <?php if (!$d['rows']): ?><div class="sl-empty">No notices<?= $d['q'] || $d['from'] || $d['to'] ? ' match this search' : ' yet' ?>.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Notice</th><th scope="col">Date</th><th scope="col">To</th><?php if ($d['manage']): ?><th scope="col" class="num">Read by</th><?php endif; ?><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $n): ?>
    <tr class="<?= $n['mine_read'] ? '' : 'nb-unread' ?>">
      <td data-l="Notice"><a class="nb-h" href="notice_board.php?id=<?= (int) $n['id'] ?>"><?= $n['mine_read'] ? '' : '<i class="nb-dot" aria-label="Unread"></i>' ?><?= h($n['heading']) ?></a><?php if ($n['file_name']): ?> <span class="mut sm">📎</span><?php endif; ?><span class="sub mut sm"><?= h(mb_strimwidth(nb_text($n['body']), 0, 110, '…')) ?></span></td>
      <td data-l="Date" class="nw"><?= h(sl_date($n['created_at'], 'j M Y')) ?></td>
      <td data-l="To"><?= sl_pill(nb_toLabel($n, $d['depts']), $n['audience'] === 'clients' ? 'onway' : 'delivered') ?></td>
      <?php if ($d['manage']): ?><td data-l="Read by" class="num"><?= (int) $n['reads_n'] ?></td><?php endif; ?>
      <td class="tr"><a class="sl-btn ghost sm" href="notice_board.php?id=<?= (int) $n['id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="mut sm nb-count">Showing <?= count($d['rows']) ?> notice<?= count($d['rows']) === 1 ? '' : 's' ?></p>
  <?php endif; ?>
</section>

<?php elseif ($mode === 'view'): $n = $d['n']; ?>
<div class="sl-head"><div><a class="mut sm" href="notice_board.php">← Notice Board</a><h1 class="sl-title"><?= h($n['heading']) ?></h1><p class="sl-lede"><?= h(sl_date($n['created_at'], 'l j M Y, H:i')) ?> · by <?= h($n['author'] ?: 'Admin') ?> · <?= h($d['to']) ?></p></div>
  <?php if ($d['manage']): ?><form method="post" onsubmit="return confirm('Delete this notice? People will no longer see it.')"><input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="sl-btn ghost" type="submit">Delete</button></form><?php endif; ?>
</div>
<div class="nb-view">
  <article class="sl-card nb-body">
    <div class="nb-rich"><?= $n['body'] !== '' ? $n['body'] : '<p class="mut">No details.</p>' ?></div>
    <?php if ($n['file_name']): ?><a class="nb-file" href="notice_board.php?file=<?= (int) $n['id'] ?>" target="_blank" rel="noopener"><span class="nb-file-i">📎</span><span class="col"><b><?= h($n['file_name']) ?></b><span class="mut sm">Open attachment</span></span></a><?php endif; ?>
  </article>
  <?php if ($d['manage']): ?>
  <aside class="sl-card nb-reads"><h2 class="sl-ct">Seen by <?= (int) $d['readN'] ?> of <?= (int) $d['targetN'] ?></h2>
    <div class="nb-bar"><i style="width:<?= $d['targetN'] ? round(100 * $d['readN'] / $d['targetN']) : 0 ?>%"></i></div>
    <ul class="nb-people"><?php foreach ($d['readers'] as $r): ?><li><span class="nb-av"<?= $r['avatar'] ? ' style="background-image:url(\'' . h($r['avatar']) . '\')"' : '' ?>><?= $r['avatar'] ? '' : h(sl_initials($r['name'])) ?></span><span class="grow"><?= h($r['name']) ?></span><span class="mut sm"><?= h(sl_ago($r['at'])) ?></span></li><?php endforeach; ?>
    <?php if (!$d['readers']): ?><li class="mut sm">Nobody has opened it yet.</li><?php endif; ?></ul>
  </aside>
  <?php endif; ?>
</div>

<?php else: /* new */ $aud = ($post['audience'] ?? 'staff') === 'clients' ? 'clients' : 'staff'; ?>
<div class="sl-head"><div><a class="mut sm" href="notice_board.php">← Notice Board</a><h1 class="sl-title">Add new notice</h1></div></div>
<form class="sl-card nb-form" method="post" enctype="multipart/form-data" data-nb-form>
  <input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>">
  <h2 class="sl-ct">Notice details</h2>
  <div class="nb-aud" role="radiogroup" aria-label="Who is it for">
    <label><input type="radio" name="audience" value="staff" <?= $aud === 'staff' ? 'checked' : '' ?>> To employees</label>
    <label><input type="radio" name="audience" value="clients" <?= $aud === 'clients' ? 'checked' : '' ?>> To clients</label>
  </div>
  <div class="nb-grid">
    <label class="sl-field"><span class="sl-lab">Notice heading <b class="req">*</b></span><input class="sl-in" name="heading" maxlength="200" required value="<?= h($post['heading'] ?? '') ?>" placeholder="e.g. Office closed for the Christmas holiday"></label>
    <label class="sl-field" data-nb-staff><span class="sl-lab">Department</span><select class="sl-in" name="role_id" data-nb-dept><option value="">All departments</option><?php foreach ($d['depts'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= (int) ($post['role_id'] ?? 0) === $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="sl-field">
    <span class="sl-lab" data-nb-pick-label>Select employees</span>
    <div class="nb-pick" data-nb-pick>
      <div class="nb-chips" data-nb-chips><span class="mut sm" data-nb-none>Everyone<span data-nb-scope></span> — or pick people below</span></div>
      <input class="sl-in" type="search" data-nb-search placeholder="Search names" autocomplete="off" aria-label="Search people">
      <div class="nb-opts" data-nb-opts></div>
    </div>
  </div>
  <div class="sl-field"><span class="sl-lab">Notice details</span>
    <div class="nb-editor">
      <div class="nb-tools" role="toolbar" aria-label="Formatting">
        <button type="button" data-cmd="formatBlock" data-val="H3" title="Heading">H</button>
        <button type="button" data-cmd="bold" title="Bold"><b>B</b></button><button type="button" data-cmd="italic" title="Italic"><i>I</i></button><button type="button" data-cmd="underline" title="Underline"><u>U</u></button><button type="button" data-cmd="strikeThrough" title="Strikethrough"><s>S</s></button>
        <span class="nb-sep"></span><button type="button" data-cmd="insertOrderedList" title="Numbered list">1.</button><button type="button" data-cmd="insertUnorderedList" title="Bullet list">•</button>
        <span class="nb-sep"></span><button type="button" data-cmd="createLink" title="Link">🔗</button><button type="button" data-cmd="removeFormat" title="Clear formatting">⌫</button>
        <span class="nb-sep"></span><button type="button" data-emoji title="Emoji">🙂</button>
      </div>
      <div class="nb-emojis" data-nb-emojis hidden><?php foreach (['🎉','🎄','📅','⚠️','✅','📌','🙏','👏','🚚','✈️','🚢','📦','🏖️','🕐','💡','❤️'] as $em): ?><button type="button"><?= $em ?></button><?php endforeach; ?></div>
      <div class="nb-area" contenteditable="true" data-nb-area aria-label="Notice details" role="textbox" aria-multiline="true"><?= nb_clean((string) ($post['body'] ?? '')) ?></div>
      <textarea name="body" data-nb-body hidden></textarea>
    </div>
  </div>
  <label class="nb-drop" data-nb-drop><input type="file" name="file" data-nb-file accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.pptx,.txt,.csv,.zip"><span data-nb-file-t><b>Choose a file</b> or drop it here<br><span class="mut sm">PDF, image, Word, Excel, PowerPoint · up to 15 MB</span></span></label>
  <div class="nb-send">
    <label><input type="checkbox" name="send" value="1" checked> Also send by WhatsApp and e-mail <span class="mut sm">(each person's notification settings apply)</span></label>
    <label data-nb-staff><input type="checkbox" name="to_chat" value="1" checked> Post in Chat → Company announcements <span class="mut sm">(when it is for all employees)</span></label>
  </div>
  <div class="row g8"><button class="sl-btn" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Publish</button><a class="sl-btn ghost" href="notice_board.php">Cancel</a></div>
</form>
<script>
(function(){
 const f=document.querySelector('[data-nb-form]');if(!f)return;
 const people={staff:<?= json_encode($d['staff'], JSON_HEX_TAG | JSON_HEX_AMP) ?>,clients:<?= json_encode($d['clients'], JSON_HEX_TAG | JSON_HEX_AMP) ?>};
 const picked=new Map(<?= json_encode(array_map(fn($v) => [(int) $v, ''], (array) ($post['recipients'] ?? []))) ?>);
 const $=s=>f.querySelector(s),opts=$('[data-nb-opts]'),chips=$('[data-nb-chips]'),q=$('[data-nb-search]'),dept=$('[data-nb-dept]');
 const aud=()=>f.querySelector('[name=audience]:checked').value;
 function draw(){const a=aud(),term=q.value.trim().toLowerCase(),dv=Number(dept.value||0);
  f.querySelectorAll('[data-nb-staff]').forEach(n=>n.hidden=a!=='staff');
  $('[data-nb-pick-label]').textContent=a==='staff'?'Select employees':'Select clients';
  $('[data-nb-scope]').textContent=a==='staff'?(dv?' in '+dept.options[dept.selectedIndex].text:' on the team'):' (all clients)';
  chips.querySelectorAll('.nb-chip,input[type=hidden]').forEach(n=>n.remove());
  const list=people[a];picked.forEach((_,id)=>{const p=list.find(x=>x.id===id);if(!p){picked.delete(id);return;}const c=document.createElement('button');c.type='button';c.className='nb-chip';c.textContent=p.name+' ×';c.onclick=()=>{picked.delete(id);draw();};chips.append(c);const h=document.createElement('input');h.type='hidden';h.name='recipients[]';h.value=id;chips.append(h);});
  $('[data-nb-none]').hidden=picked.size>0;
  opts.replaceChildren();let shown=0;
  list.filter(p=>!picked.has(p.id)&&(a!=='staff'||!dv||p.dept===dv)&&(!term||p.name.toLowerCase().includes(term))).some(p=>{const b=document.createElement('button');b.type='button';b.className='nb-opt';b.textContent='+ '+p.name;b.onclick=()=>{picked.set(p.id,'');q.value='';draw();q.focus();};opts.append(b);return ++shown>=(term?40:12);});
  if(!shown)opts.append(Object.assign(document.createElement('span'),{className:'mut sm',textContent:term?'No one matches.':'Everyone is selected.'}));}
 f.querySelectorAll('[name=audience]').forEach(r=>r.addEventListener('change',()=>{picked.clear();draw();}));
 dept.addEventListener('change',draw);q.addEventListener('input',draw);draw();
 const area=$('[data-nb-area]');
 f.querySelectorAll('[data-cmd]').forEach(b=>b.addEventListener('click',()=>{area.focus();let v=b.dataset.val||null;if(b.dataset.cmd==='createLink'){v=prompt('Link address (https://…)','https://');if(!v)return;}document.execCommand(b.dataset.cmd,false,v);}));
 const em=$('[data-nb-emojis]');$('[data-emoji]').addEventListener('click',()=>em.hidden=!em.hidden);em.querySelectorAll('button').forEach(b=>b.addEventListener('click',()=>{area.focus();document.execCommand('insertText',false,b.textContent);em.hidden=true;}));
 const file=$('[data-nb-file]'),drop=$('[data-nb-drop]');file.addEventListener('change',()=>{const x=file.files[0];$('[data-nb-file-t]').innerHTML='';const b=document.createElement('b');b.textContent=x?'📎 '+x.name:'Choose a file';$('[data-nb-file-t]').append(b);drop.classList.toggle('has',!!x);});
 ['dragover','dragenter'].forEach(e=>drop.addEventListener(e,ev=>{ev.preventDefault();drop.classList.add('over');}));['dragleave','drop'].forEach(e=>drop.addEventListener(e,()=>drop.classList.remove('over')));
 drop.addEventListener('drop',ev=>{ev.preventDefault();if(ev.dataTransfer.files.length){file.files=ev.dataTransfer.files;file.dispatchEvent(new Event('change'));}});
 f.addEventListener('submit',()=>{$('[data-nb-body]').value=area.innerHTML;});
})();
</script>
<?php endif; ?>
</div>
