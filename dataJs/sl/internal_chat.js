(function(){
 'use strict';
 const root=document.querySelector('[data-internal-chat]');if(!root)return;
 const $=s=>root.querySelector(s),uid=Number(root.dataset.uid),endpoint='ajax/internal_chat/chat_ajax.php';
 if(!$('[data-ic-list]'))return;
 const status=$('[data-ic-status]'),list=$('[data-ic-list]'),box=$('[data-ic-messages]'),history=box.parentElement,composer=$('[data-ic-compose]'),body=$('[data-ic-body]'),send=$('[data-ic-send]'),picker=$('[data-ic-file]'),videoPicker=$('[data-ic-video-file]'),preview=$('[data-ic-preview]'),newDialog=$('[data-ic-new-dialog]'),settingsDialog=$('[data-ic-settings-dialog]');
 let microphonePending=false;
 let chats=[],directory=[],current=0,chat=null,members=[],last=0,first=0,seen=new Set(),timer=null,busy=false,stopped=false,loading=false,attachment=null,objectUrl=null,pending=null,sending=false,recorder=null,stream=null,recordTimer=null,recordLimit=null,recordStart=0,chunks=[],discardRecording=false,failures=0;
 function el(tag,cls,text){const n=document.createElement(tag);if(cls)n.className=cls;if(text!=null)n.textContent=text;return n;}
 function uuid(){return crypto.randomUUID?crypto.randomUUID().replace(/-/g,''):Array.from(crypto.getRandomValues(new Uint8Array(20)),b=>b.toString(16).padStart(2,'0')).join('');}
 function csrf(data){const token=document.querySelector('meta[name="csrf-token"]'),param=document.querySelector('meta[name="csrf-param"]');if(token)data.set(param?param.content:'csrf_token',token.content);return data;}
 function disconnected(message){stopped=true;clearTimeout(timer);stopRecording(true);status.textContent=message;composer.hidden=true;box.replaceChildren(el('div','sl-empty',message));current=0;}
 async function api(op,args={},post=false){const url=new URL(endpoint,location.href);let payload;
  if(post){payload=new FormData();payload.set('op',op);Object.entries(args).forEach(([k,v])=>{if(Array.isArray(v))v.forEach(x=>payload.append(k+'[]',x));else payload.set(k,v);});csrf(payload);}else{url.searchParams.set('op',op);Object.entries(args).forEach(([k,v])=>url.searchParams.set(k,v));}
  const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),op==='ai'?60000:20000);
  try{const r=await fetch(url,{method:post?'POST':'GET',body:payload,headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
   if([401,403,423].includes(r.status)||r.redirected){disconnected('Your chat access expired. Reload to sign in again.');throw Error('Sign-in required');}
   const j=await r.json();if(!r.ok||!j.success){const e=Error(j.message||'Chat request failed');e.code=r.status;throw e;}return j;
  }finally{clearTimeout(timeout);}
 }
 function renderList(){const q=$('[data-ic-search]').value.trim().toLowerCase();list.replaceChildren();const filtered=chats.filter(c=>c.title.toLowerCase().includes(q)).sort((a,b)=>(b.kind==='announce')-(a.kind==='announce'));
  filtered.forEach(c=>{const b=el('button','ich-chat'+(Number(c.id)===current?' on':''));b.type='button';b.dataset.chat=c.id;b.setAttribute('aria-current',Number(c.id)===current?'true':'false');const ini=c.kind==='announce'?'📢':c.kind==='group'?'#':(c.title.split(/\s+/).map(w=>w[0]||'').join('').slice(0,2).toUpperCase()||'?');const txt=el('span','ich-chat-text');txt.append(el('span','ich-chat-title',c.title+(Number(c.archived)?' · Archived':'')),el('span','ich-chat-prev',c.preview||'No messages yet'));b.append(c.kind==='direct'?av(c.title,c.avatar):el('span','ich-av'+(c.kind==='group'?' grp':''),ini),txt,el('span','ich-chat-ago',ago(c.updated_at)));if(Number(c.unread))b.append(el('span','ich-count',Number(c.unread)>99?'99+':c.unread));b.addEventListener('click',()=>openChat(Number(c.id)));list.append(b);});
  if(!filtered.length)list.append(el('div','sl-empty',q?'No matching conversations.':'No conversations yet. Start a direct message or create a group.'));
 }
 function setAttachment(file,kind){if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=null;attachment=file?{file,kind}:null;preview.replaceChildren();preview.hidden=!file;picker.value='';videoPicker.value='';if(!file)return;
  objectUrl=URL.createObjectURL(file);const media=el(kind==='video'?'video':'audio');media.controls=true;media.preload='metadata';media.src=objectUrl;preview.append(el('span','grow',file.name||'Voice note'),media);
  const remove=el('button','sl-btn ghost sm','Remove attachment');remove.type='button';remove.dataset.icRemove='';remove.addEventListener('click',()=>{if(!pending&&!sending)setAttachment(null);});preview.append(remove);
 }
 function controls(){$('[data-ic-discard-pending]').hidden=!pending||sending;preview.querySelectorAll('[data-ic-remove]').forEach(b=>b.disabled=!!pending||sending);body.readOnly=!!pending||sending;send.disabled=sending||!!recorder||!current||!!chat?.archived;send.textContent=sending?'Sending…':(pending?'Retry send':'Send');picker.disabled=videoPicker.disabled=!!pending||sending||!!recorder;$('[data-ic-attach-video]').disabled=$('[data-ic-attach-audio]').disabled=picker.disabled;$('[data-ic-record]').disabled=!!pending||sending||!current;}
 function resetDraft(){pending=null;body.value='';setAttachment(null);$('[data-ic-progress]').hidden=true;controls();}
 function av(name,url,size){const a=el('span','ich-av'+(size?' '+size:''));const ini=String(name||'?').split(/\s+/).filter(Boolean).map(w=>w[0]).join('').slice(0,2).toUpperCase()||'?';if(url){a.classList.add('img');a.style.backgroundImage='url("'+String(url).replace(/"/g,'%22')+'")';a.setAttribute('aria-label',name||'');}else a.textContent=ini;return a;}
 const REF=/\b(?=[A-Z0-9-]*\d)(?=[A-Z0-9-]*[A-Z])[A-Z][A-Z0-9-]{3,19}\b|\+?\b\d{9,13}\b/gi;
 function refChips(item,text){const refs=[...new Set(String(text).match(REF)||[])].slice(0,4);if(!refs.length)return;const r=el('div','ich-refs');refs.forEach(x=>{const b=el('button','ich-ref','ℹ️ '+x);b.type='button';b.title='Show everything about '+x;b.addEventListener('click',()=>openInfo(x));r.append(b);});item.append(r);}
 function renderMessage(m){const item=el('article','ich-message'+(Number(m.sender_id)===uid?' mine':'')+(m.kind==='system'?' system':''));item.dataset.messageId=m.id;
  const meta=el('div','ich-meta');if(m.kind!=='system')meta.append(av(m.author,m.avatar,'sm'));meta.append(el('b','',m.author),el('time','',m.created_at));item.append(meta);
  if(m.kind==='poll'){item.classList.add('poll');const pb=el('div','ich-poll');pb.dataset.poll=m.id;pb.append(el('p','',m.body),el('span','mut sm','Loading poll…'));item.append(pb);setTimeout(()=>window.__icPolls&&window.__icPolls(),0);return item;}
  if(m.body){item.append(el('p','',m.body));refChips(item,m.body);}
  if(m.media_url){const media=el(m.kind==='video'?'video':'audio');media.controls=true;media.preload='none';media.src=m.media_url;media.setAttribute('aria-label',m.kind==='voice'?'Voice note':m.file_name);item.append(media);const link=el('a','',m.file_name+' · '+(Number(m.bytes)/1048576).toFixed(1)+' MB');link.href=m.media_url;link.target='_blank';link.rel='noopener';item.append(link);}
  return item;
 }
 function addMessages(rows,older=false){const bottom=history.scrollHeight-history.scrollTop-history.clientHeight<100,oldHeight=history.scrollHeight;let count=0;const fragment=document.createDocumentFragment();
  rows.forEach(m=>{if(seen.has(Number(m.id)))return;seen.add(Number(m.id));last=Math.max(last,Number(m.id));first=first?Math.min(first,Number(m.id)):Number(m.id);fragment.append(renderMessage(m));count++;});
  if(older)box.prepend(fragment);else box.append(fragment);
  if(older)history.scrollTop+=history.scrollHeight-oldHeight;else if(bottom)history.scrollTop=history.scrollHeight;else if(count)$('[data-ic-bottom]').hidden=false;
  // Keep very long sessions bounded; older messages remain on the server.
  while(box.children.length>600){const old=box.firstElementChild;seen.delete(Number(old.dataset.messageId));old.remove();first=Number(box.firstElementChild.dataset.messageId);$('[data-ic-older]').hidden=false;}
 }
 function updateMeta(data){chat=data.chat;if(chat.archived&&recorder)stopRecording(true);members=data.members;const found=chats.find(c=>Number(c.id)===current);$('[data-ic-title]').textContent=chat.kind==='direct'?(found?.title||'Direct message'):chat.title;
  $('[data-ic-members]').textContent=members.map(m=>(m.fname+' '+m.lname).trim()+(Number(m.active)?'':' (inactive)')).join(', ')+(chat.archived?' · Archived':'');$('[data-ic-settings]').hidden=chat.kind!=='group';const ro=chat.kind==='announce'&&!window.__icCanAnnounce;$('[data-ic-readonly]').hidden=!ro;composer.hidden=chat.archived||ro;if(chat.kind==='announce')$('[data-ic-members]').textContent='Everyone in the company · '+members.length+' people';controls();}
 function clearConversation(message){stopRecording(true);current=0;chat=null;members=[];box.replaceChildren(el('div','sl-empty',message));composer.hidden=true;$('[data-ic-title]').textContent='Select a conversation';$('[data-ic-members]').textContent='';$('[data-ic-settings]').hidden=true;settingsDialog.close();resetDraft();renderList();}
 async function markRead(){if(!document.hidden&&current&&last&&history.scrollHeight-history.scrollTop-history.clientHeight<120)try{await api('read',{chat_id:current,last_id:last},true);}catch(e){if(!stopped)status.textContent=e.message;}}
 async function openChat(id){if(loading||id===current)return;if((body.value.trim()||attachment||pending||recorder)&&!await SL.ask('Discard this draft and open the other conversation? A pending message may already have been sent.','Discard draft'))return;
  stopRecording(true);resetDraft();current=id;chat=null;last=0;first=0;seen=new Set();box.replaceChildren(el('div','sl-empty','Loading conversation…'));composer.hidden=true;loading=true;renderList();
  try{const data=await api('messages',{chat_id:id});if(current!==id)return;box.replaceChildren();updateMeta(data);addMessages(data.messages);$('[data-ic-older]').hidden=!data.has_more;history.scrollTop=history.scrollHeight;await markRead();if(!data.messages.length)box.append(el('div','sl-empty','No messages yet. Say hello to your team.'));status.textContent='Connected · checks for new messages every 4 seconds';}
  catch(e){if(current===id&&!stopped)clearConversation(e.message);}finally{loading=false;}
 }
 function schedule(){clearTimeout(timer);if(!stopped)timer=setTimeout(poll,document.hidden?20000:Math.min(30000,4000*Math.pow(2,failures)));}
 async function poll(){if(stopped||busy||loading){schedule();return;}busy=true;
  try{const data=await api('list');chats=data.chats;window.__icCanAnnounce=!!data.can_announce;renderList();if(!window.__icFirst){window.__icFirst=1;if(!chats.length)setTimeout(()=>showTab('people'));}if(current&&!chats.some(c=>Number(c.id)===current)){clearConversation('You no longer have access to this conversation.');}
   const id=current;if(id){const updates=await api('messages',{chat_id:id,after:last});if(current===id){box.querySelector('.sl-empty')?.remove();updateMeta(updates);addMessages(updates.messages);await markRead();}}
   failures=0;status.textContent=document.hidden?'Updates slowed while this tab is in the background':'Connected · updated '+new Date().toLocaleTimeString();
  }catch(e){failures++;if(!stopped){status.textContent='Connection interrupted · retrying. '+e.message;if(e.code===422&&current)clearConversation('Conversation access has changed. Select another chat.');}}
  finally{busy=false;schedule();}
 }
 $('[data-ic-search]').addEventListener('input',renderList);
 $('[data-ic-bottom]').addEventListener('click',()=>{history.scrollTop=history.scrollHeight;$('[data-ic-bottom]').hidden=true;markRead();});
 $('[data-ic-older]').addEventListener('click',async()=>{const id=current;if(!id)return;const b=$('[data-ic-older]');b.disabled=true;try{const data=await api('messages',{chat_id:id,before:first});if(current===id){addMessages(data.messages,true);b.hidden=!data.has_more;}}catch(e){status.textContent=e.message;}finally{b.disabled=false;}});
 function upload(payload){return new Promise((resolve,reject)=>{const fd=new FormData();fd.set('op','send');fd.set('chat_id',payload.chat);fd.set('body',payload.body);fd.set('client_key',payload.key);if(payload.attachment){fd.set('media',payload.attachment.file,payload.attachment.file.name);fd.set('media_kind',payload.attachment.kind);}csrf(fd);
  const xhr=new XMLHttpRequest();xhr.open('POST',endpoint);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.timeout=180000;const progress=$('[data-ic-progress]');progress.hidden=!payload.attachment;progress.value=0;
  xhr.upload.onprogress=e=>{if(e.lengthComputable)progress.value=Math.round(e.loaded/e.total*100);};
  xhr.onload=()=>{if([401,403,423].includes(xhr.status)){disconnected('Your chat access expired. Reload to continue.');reject(Error('Sign-in required'));return;}try{const j=JSON.parse(xhr.responseText);if(!j.success)throw Error(j.message||'Send failed');resolve(j);}catch(e){reject(e);}};
  xhr.onerror=()=>reject(Error('No connection. Retry sends the same message reference.'));xhr.ontimeout=()=>reject(Error('Upload timed out. Retry to check the same message.'));xhr.send(fd);
 });}
 composer.addEventListener('submit',async e=>{e.preventDefault();if(sending||recorder||!current)return;if(!pending){if(!body.value.trim()&&!attachment)return;pending={chat:current,key:uuid(),body:body.value,attachment};}sending=true;controls();
  try{await upload(pending);resetDraft();status.textContent='Message sent';await poll();}catch(error){status.textContent=error.message+' Use Retry send to avoid duplicate messages.';}
  finally{sending=false;controls();}
 });
 $('[data-ic-discard-pending]').addEventListener('click',()=>{if(!sending)SL.ask('Discard this pending draft? The message may already have reached the conversation; check the message history before sending it again.','Discard draft',resetDraft);});
 body.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();composer.requestSubmit();}});
 function chooseMedia(input,preferred){const file=input.files[0];if(!file)return;const kind=preferred==='video'||file.type.startsWith('video/')?'video':'audio';const max=kind==='video'?50*1048576:15*1048576;if(file.size>max){status.textContent=kind==='video'?'Video limit is 50 MB':'Audio limit is 15 MB';input.value='';return;}setAttachment(file,kind);}
 picker.addEventListener('change',()=>chooseMedia(picker,'audio'));videoPicker.addEventListener('change',()=>chooseMedia(videoPicker,'video'));
 $('[data-ic-attach-audio]').addEventListener('click',()=>picker.click());$('[data-ic-attach-video]').addEventListener('click',()=>videoPicker.click());
 function stopTracks(){if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}clearInterval(recordTimer);clearTimeout(recordLimit);recordTimer=recordLimit=null;}
 function stopRecording(discard=false){discardRecording=discard;if(recorder&&recorder.state!=='inactive')recorder.stop();else stopTracks();}
 $('[data-ic-record]').addEventListener('click',async()=>{
  if(microphonePending||recorder||sending||pending)return;
  if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){status.textContent='Voice recording is unavailable here. Use HTTPS and allow microphone access, or attach an audio file.';return;}
  if(attachment&&!await SL.ask('Replace this attachment with a voice note?','Replace'))return;const target=current;
  microphonePending=true;
  try{stream=await navigator.mediaDevices.getUserMedia({audio:true});if(current!==target||stopped){stopTracks();return;}
   chunks=[];discardRecording=false;const mime=['audio/webm;codecs=opus','audio/ogg;codecs=opus','audio/mp4'].find(t=>MediaRecorder.isTypeSupported(t));recorder=mime?new MediaRecorder(stream,{mimeType:mime}):new MediaRecorder(stream);const recording=recorder;
   recording.ondataavailable=e=>{if(e.data.size)chunks.push(e.data);if(chunks.reduce((n,b)=>n+b.size,0)>15*1048576){status.textContent='Voice note reached the size limit';stopRecording(true);}};
   recording.onstop=()=>{const keep=!discardRecording&&current===target;stopTracks();recorder=null;$('[data-ic-stop]').hidden=true;$('[data-ic-cancel]').hidden=true;$('[data-ic-record]').hidden=false;$('[data-ic-record-status]').textContent='';if(keep&&chunks.length){const type=recording.mimeType||'audio/webm',ext=type.includes('mp4')?'m4a':(type.includes('ogg')?'ogg':'webm');setAttachment(new File(chunks,['voice-note.',ext].join(''),{type}),'voice');}chunks=[];controls();};
   recording.onerror=()=>{status.textContent='Recording failed. Please try again or attach an audio file.';stopRecording(true);};recording.start(1000);recordStart=Date.now();$('[data-ic-record]').hidden=true;$('[data-ic-stop]').hidden=false;$('[data-ic-cancel]').hidden=false;
   recordTimer=setInterval(()=>{$('[data-ic-record-status]').textContent='Recording · '+Math.floor((Date.now()-recordStart)/1000)+'s / 180s';},500);recordLimit=setTimeout(()=>stopRecording(false),180000);controls();
  }catch(e){stopTracks();status.textContent='Microphone access was denied or unavailable. You can attach an audio file.';}finally{microphonePending=false;}
 });
 $('[data-ic-stop]').addEventListener('click',()=>stopRecording(false));$('[data-ic-cancel]').addEventListener('click',()=>stopRecording(true));
 function renderDirectory(){const container=$('[data-ic-employees]'),q=$('[data-ic-employee-search]').value.toLowerCase();container.querySelectorAll('label').forEach(n=>{n.hidden=!n.textContent.toLowerCase().includes(q);});}
 async function getDirectory(){const j=await api('directory');directory=j.employees.filter(u=>Number(u.id)!==uid);}
 $('[data-ic-new]').addEventListener('click',async()=>{newDialog.showModal();$('[data-ic-create-status]').textContent='Loading employees…';try{await getDirectory();const container=$('[data-ic-employees]');container.replaceChildren();directory.forEach(u=>{const label=el('label','ich-employee'),input=el('input');input.type='checkbox';input.name='members[]';input.value=u.id;label.append(input,document.createTextNode((u.fname+' '+u.lname).trim()));container.append(label);});$('[data-ic-create-status]').textContent=directory.length?'Select one employee for a direct message.':'No other active employees available.';}catch(e){$('[data-ic-create-status]').textContent=e.message;}});
 $('[data-ic-create]').elements.kind.addEventListener('change',function(){const group=this.value==='group';$('[data-ic-group-name]').hidden=!group;$('[data-ic-create]').elements.title.required=group;});
 $('[data-ic-employee-search]').addEventListener('input',renderDirectory);
 $('[data-ic-create]').addEventListener('submit',async e=>{e.preventDefault();const f=e.target,selected=Array.from(f.querySelectorAll('[name="members[]"]:checked')).map(i=>i.value);if(f.elements.kind.value==='direct'&&selected.length!==1){$('[data-ic-create-status]').textContent='Choose exactly one employee for a direct message.';return;}const button=f.querySelector('[type=submit]');button.disabled=true;try{const data=await api('create',{kind:f.elements.kind.value,title:f.elements.title.value,members:selected},true);newDialog.close();chats=(await api('list')).chats;renderList();await openChat(Number(data.chat_id));}catch(e){$('[data-ic-create-status]').textContent=e.message;}finally{button.disabled=false;}});
 root.querySelectorAll('[data-ic-close]').forEach(b=>b.addEventListener('click',()=>b.closest('dialog').close()));
 function manageButton(label,action,target=0){const b=el('button','sl-btn ghost sm',label);b.type='button';b.addEventListener('click',async()=>{if(!await SL.ask(label+'?',label))return;b.disabled=true;try{await api('manage',{chat_id:current,action,target},true);settingsDialog.close();if(action==='leave'){clearConversation('You left the group.');}await poll();}catch(e){$('[data-ic-settings-status]').textContent=e.message;}finally{b.disabled=false;}});return b;}
 $('[data-ic-settings]').addEventListener('click',async()=>{if(!chat)return;settingsDialog.showModal();const container=$('[data-ic-group-settings]');container.replaceChildren();$('[data-ic-settings-status]').textContent='';const owner=chat.owner_id===uid;
  members.forEach(m=>{const row=el('div','ich-group-member');row.append(el('span','grow',(m.fname+' '+m.lname).trim()+(Number(m.user_id)===chat.owner_id?' · Owner':'')));if(owner&&Number(m.user_id)!==uid){row.append(manageButton('Remove','remove',Number(m.user_id)),manageButton('Make owner','transfer',Number(m.user_id)));}container.append(row);});
  if(owner){const form=el('form'),input=el('input','sl-in');input.value=chat.title;input.maxLength=120;input.required=true;input.setAttribute('aria-label','Group name');const rename=el('button','sl-btn ghost sm','Rename group');rename.type='submit';form.append(input,rename);form.addEventListener('submit',async e=>{e.preventDefault();try{await api('manage',{chat_id:current,action:'rename',title:input.value},true);settingsDialog.close();await poll();}catch(err){$('[data-ic-settings-status]').textContent=err.message;}});container.append(form,manageButton(chat.archived?'Reopen group':'Archive group',chat.archived?'reopen':'archive'));
   try{await getDirectory();const memberIds=members.map(m=>Number(m.user_id)),addForm=el('form'),select=el('select','sl-in');select.setAttribute('aria-label','Employee to add');directory.filter(u=>!memberIds.includes(Number(u.id))).forEach(u=>{select.add(new Option((u.fname+' '+u.lname).trim(),u.id));});const add=el('button','sl-btn ghost sm','Add member');add.type='submit';add.disabled=!select.options.length;addForm.append(select,add);addForm.addEventListener('submit',async e=>{e.preventDefault();try{await api('manage',{chat_id:current,action:'add',target:select.value},true);settingsDialog.close();await poll();}catch(err){$('[data-ic-settings-status]').textContent=err.message;}});container.append(addForm);}catch(e){$('[data-ic-settings-status]').textContent=e.message;}
  }else container.append(manageButton('Leave group','leave'));
 });
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!stopped){markRead();poll();}});
 window.addEventListener('beforeunload',e=>{if(sending||pending||recorder||body.value.trim()||attachment){e.preventDefault();e.returnValue='';}});
 window.addEventListener('pagehide',()=>{stopped=true;clearTimeout(timer);stopRecording(true);if(objectUrl)URL.revokeObjectURL(objectUrl);});
 if(!window.isSecureContext)$('[data-ic-record-status]').textContent='Use HTTPS for microphone recording.';
 poll();

 /* People tab: every active colleague, tap to message, tick to group */
 const picked=new Set();
 function initials(u){return ((u.fname||'')[0]||'')+((u.lname||'')[0]||'')||'?';}
 function nameOf(u){return ((u.fname||'')+' '+(u.lname||'')).trim()||('User '+u.id);}
 function groupbar(){const bar=$('[data-ic-groupbar]');bar.hidden=picked.size<1;const go=$('[data-ic-group-go]');go.textContent=picked.size>1?'Create group ('+(picked.size+1)+' people)':'Message';}
 function renderPeople(){const box2=$('[data-ic-people]'),q=$('[data-ic-people-search]').value.trim().toLowerCase();box2.replaceChildren();
  const rows=directory.filter(u=>nameOf(u).toLowerCase().includes(q));
  rows.forEach(u=>{const row=el('div','ich-person'),b=el('button','ich-person-main');b.type='button';
   const nt=el('span','ich-chat-text');nt.append(el('span','ich-chat-title',nameOf(u)),el('span','ich-chat-prev',u.role||''));b.append(av(nameOf(u),u.avatar),nt);if(u.badge){const im=el('img','ich-badge');im.src=u.badge;im.alt=(u.role||'')+' badge';im.title=u.role||'';im.loading='lazy';b.append(im);}
   b.title='Message '+nameOf(u);b.addEventListener('click',()=>dm(u.id));
   const cb=el('input');cb.type='checkbox';cb.className='ich-pick';cb.checked=picked.has(String(u.id));cb.setAttribute('aria-label','Add '+nameOf(u)+' to a group');
   cb.addEventListener('change',()=>{cb.checked?picked.add(String(u.id)):picked.delete(String(u.id));groupbar();});
   row.append(b,cb);box2.append(row);});
  if(!rows.length)box2.append(el('div','sl-empty',q?'No one matches.':'No other active staff.'));}
 async function startChat(kind,ids,title){try{const data=await api('create',{kind,title:title||'',members:ids},true);chats=(await api('list')).chats;showTab('chats');renderList();await openChat(Number(data.chat_id));}catch(e){status.textContent=e.message;}}
 function dm(id){startChat('direct',[String(id)]);}
 function showTab(t){document.querySelectorAll('[data-ic-tab]').forEach(b=>{const on=b.dataset.icTab===t;b.classList.toggle('on',on);b.setAttribute('aria-selected',on);});document.querySelectorAll('[data-ic-pane]').forEach(p=>p.hidden=p.dataset.icPane!==t);
  if(t==='people'){const box2=$('[data-ic-people]');if(!directory.length){box2.replaceChildren(el('div','sl-empty','Loading people…'));getDirectory().then(renderPeople).catch(e=>box2.replaceChildren(el('div','sl-empty',e.message)));}else renderPeople();}}
 document.querySelectorAll('[data-ic-tab]').forEach(b=>b.addEventListener('click',()=>showTab(b.dataset.icTab)));
 $('[data-ic-people-search]').addEventListener('input',renderPeople);
 $('[data-ic-group-clear]').addEventListener('click',()=>{picked.clear();$('[data-ic-group-title]').value='';renderPeople();groupbar();});
 $('[data-ic-group-go]').addEventListener('click',async()=>{const ids=[...picked];if(ids.length===1){dm(ids[0]);}else{const names=directory.filter(u=>picked.has(String(u.id))).map(u=>u.fname).slice(0,3).join(', ');await startChat('group',ids,$('[data-ic-group-title]').value.trim()||names+(ids.length>3?' +'+(ids.length-3):''));}picked.clear();$('[data-ic-group-title]').value='';groupbar();});

 function ago(ts){if(!ts)return '';const d=new Date(String(ts).replace(' ','T'));if(isNaN(d))return '';const m=Math.round((Date.now()-d)/60000);if(m<1)return 'now';if(m<60)return m+'m';if(m<1440)return Math.round(m/60)+'h';if(m<10080)return Math.round(m/1440)+'d';return d.toLocaleDateString(undefined,{day:'numeric',month:'short'});}
 /* AI: refine the draft, or suggest replies */
 const sug=$('[data-ic-suggest]');
 root.querySelectorAll('[data-ic-ai]').forEach(btn=>btn.addEventListener('click',async()=>{if(!current)return;const mode=btn.dataset.icAi,label=btn.textContent;btn.disabled=true;btn.textContent='✨ Thinking…';
  try{const j=await api('ai',{chat_id:current,mode,draft:body.value},true);
   if(mode==='refine'){body.value=j.text||body.value;body.focus();}
   else{sug.replaceChildren();(j.suggestions||[]).forEach(t=>{const c=el('button','ich-sug',t);c.type='button';c.addEventListener('click',()=>{body.value=t;sug.hidden=true;body.focus();});sug.append(c);});const x=el('button','ich-sug-x','×');x.type='button';x.setAttribute('aria-label','Close suggestions');x.addEventListener('click',()=>sug.hidden=true);sug.append(x);sug.hidden=!(j.suggestions||[]).length;if(sug.hidden)status.textContent='Mr. GEE has no suggestion.';}
  }catch(e){status.textContent=e.message;}finally{btn.disabled=false;btn.textContent=label;}}));

 /* Polls: draw, vote, close, refresh */
 function drawPoll(p){const box2=root.querySelector('[data-poll="'+p.id+'"]');if(!box2)return;box2.replaceChildren();const total=p.options.reduce((a,o)=>a+o.votes,0);
  box2.append(el('p','ich-poll-q','📊 '+p.question));
  p.options.forEach((o,i)=>{const on=p.mine.includes(i),win=p.closed&&p.winners.includes(i),pct=total?Math.round(100*o.votes/total):0;
   const b=el('button','ich-opt'+(on?' on':'')+(win?' win':''));b.type='button';b.disabled=p.closed;b.title=o.names.join(', ')||'No votes yet';b.style.setProperty('--p',pct+'%');
   b.append(el('span','ich-opt-l',(on?'✓ ':'')+(win?'🏆 ':'')+o.label),el('span','ich-opt-n',o.votes+' · '+pct+'%'));
   b.addEventListener('click',async()=>{let pick=p.multi?(on?p.mine.filter(x=>x!==i):[...p.mine,i]):(on?[]:[i]);try{await api('poll_vote',{message_id:p.id,choices:pick.length?pick:['-1']},true);refreshPolls();}catch(e){status.textContent=e.message;}});box2.append(b);});
  const f=el('div','ich-poll-f');f.append(el('span','mut sm',(p.closed?'Closed · ':'')+p.voters+' voted'+(p.multi?' · multiple choice':'')));
  if(p.can_close){const c=el('button','sl-btn ghost sm','Close & decide');c.type='button';c.addEventListener('click',async()=>{if(!await SL.ask('Close this poll and post the decision?','Close poll'))return;try{await api('poll_close',{message_id:p.id},true);refreshPolls();}catch(e){status.textContent=e.message;}});f.append(c);}
  box2.append(f);}
 let pollBusy=false;
 async function refreshPolls(){if(pollBusy||!current||!root.querySelector('[data-poll]'))return;pollBusy=true;try{const j=await api('polls',{chat_id:current});j.polls.forEach(drawPoll);}catch(e){}finally{pollBusy=false;}}
 window.__icPolls=(()=>{let t;return()=>{clearTimeout(t);t=setTimeout(refreshPolls,150);};})();
 setInterval(()=>{if(!document.hidden)refreshPolls();},10000);
 const pollDialog=$('[data-ic-poll-dialog]'),pollForm=$('[data-ic-poll-form]'),optBox=$('[data-ic-poll-opts]');
 function addOpt(v=''){if(optBox.children.length>=10)return;const inp=el('input','sl-in');inp.name='options';inp.maxLength=120;inp.placeholder='Option '+(optBox.children.length+1);inp.value=v;optBox.append(inp);}
 $('[data-ic-poll-open]').addEventListener('click',()=>{if(!current)return;pollForm.reset();optBox.replaceChildren();addOpt();addOpt();addOpt();$('[data-ic-poll-status]').textContent='';pollDialog.showModal();});
 $('[data-ic-poll-add]').addEventListener('click',()=>addOpt());
 pollForm.addEventListener('submit',async e=>{e.preventDefault();const opts=[...optBox.querySelectorAll('input')].map(i=>i.value.trim()).filter(Boolean);if(opts.length<2){$('[data-ic-poll-status]').textContent='Add at least two options.';return;}
  const btn=pollForm.querySelector('[type=submit]');btn.disabled=true;try{await api('poll_create',{chat_id:current,question:pollForm.elements.question.value,options:opts,multi:pollForm.elements.multi.checked?1:0},true);pollDialog.close();await poll();}catch(err){$('[data-ic-poll-status]').textContent=err.message;}finally{btn.disabled=false;}});
 /* Notification settings */
 const prefsDialog=$('[data-ic-prefs-dialog]'),prefsForm=$('[data-ic-prefs-form]');
 $('[data-ic-prefs-open]').addEventListener('click',async()=>{$('[data-ic-prefs-status]').textContent='Loading…';prefsDialog.showModal();try{const j=await api('prefs');Object.entries(j.prefs).forEach(([k,v])=>{if(prefsForm.elements[k])prefsForm.elements[k].checked=!!v;});$('[data-ic-prefs-status]').textContent='';}catch(e){$('[data-ic-prefs-status]').textContent=e.message;}});
 prefsForm.addEventListener('submit',async e=>{e.preventDefault();const a={};['chat_whatsapp','chat_email','announce_whatsapp','announce_email'].forEach(k=>a[k]=prefsForm.elements[k].checked?1:0);try{await api('prefs_save',a,true);$('[data-ic-prefs-status]').textContent='Saved.';setTimeout(()=>prefsDialog.close(),600);}catch(err){$('[data-ic-prefs-status]').textContent=err.message;}});
 [pollDialog,prefsDialog].forEach(d=>d.querySelectorAll('[data-ic-close]').forEach(b=>b.addEventListener('click',()=>d.close())));

 /* More information: locker ID, tracking number, phone or e-mail */
 const infoDialog=$('[data-ic-info-dialog]'),infoBody=$('[data-ic-info]');
 function money(v){return 'GH₵ '+Number(v||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});}
 function parcelRow(p){const a=el('a','ich-parcel');a.href=p.href;a.append(el('b','',p.trk),el('span','mut sm',p.kind+' · '+p.date+' · '+p.kg+' kg'),el('span','ich-pill',p.status||'—'));return a;}
 async function openInfo(q){if(!q)return;infoBody.replaceChildren(el('p','mut','Looking up '+q+'…'));infoDialog.showModal();
  try{const {info}=await api('lookup',{q});infoBody.replaceChildren();
   info.customers.forEach(c=>{const card=el('section','ich-cust');const top=el('div','ich-cust-top');top.append(av(c.name,c.avatar,'lg'));const t=el('div','col g4');t.append(el('b','ich-cust-n',c.name),el('span','mut sm','Locker '+(c.locker||'—')+(c.since?' · customer since '+c.since:'')));top.append(t);card.append(top);
    const facts=el('div','ich-facts');[['Phone',c.phone||'—'],['Email',c.email||'—'],['Air shipments',c.air],['Sea packages',c.sea],['Unpaid',money(c.owed)]].forEach(([k,v])=>{const d=el('div');d.append(el('span','mut sm',k),el('b','',String(v)));facts.append(d);});card.append(facts);
    if(c.recent.length){card.append(el('h3','up','Latest parcels'));c.recent.forEach(p=>card.append(parcelRow(p)));}
    const act=el('div','row g8 wrap');const pr=el('a','sl-btn sm','Open full profile');pr.href=c.href;const ins=el('button','sl-btn ghost sm','Insert into message');ins.type='button';ins.addEventListener('click',()=>{body.value=(body.value?body.value+'\n':'')+c.name+' (locker '+(c.locker||'—')+', '+(c.phone||'no phone')+') · '+c.air+' air, '+c.sea+' sea · unpaid '+money(c.owed);infoDialog.close();body.focus();});act.append(pr,ins);card.append(act);infoBody.append(card);});
   if(!info.customers.length&&info.parcels.length){infoBody.append(el('h3','up','Parcels'));info.parcels.forEach(p=>infoBody.append(parcelRow(p)));}
   if(!info.customers.length&&!info.parcels.length)infoBody.append(el('p','mut','Nothing found for '+q+'. Try a locker ID, tracking number, phone or email.'));
  }catch(e){infoBody.replaceChildren(el('p','mut',e.message));}}
 infoDialog.querySelectorAll('[data-ic-close]').forEach(b=>b.addEventListener('click',()=>infoDialog.close()));
 $('[data-ic-lookup]').addEventListener('click',()=>{const sel=(body.value.match(REF)||[])[0]||'';const q=prompt('Locker ID, tracking number, phone or email',sel);if(q)openInfo(q.trim());});
})();
