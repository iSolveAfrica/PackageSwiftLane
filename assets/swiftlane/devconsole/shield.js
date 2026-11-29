
/* =====================================================================
   Swift Lane Shield — interactive prototype. Reference data is replaced by live Swift Lane data where a source exists (window.SL, live.js).
   ===================================================================== */
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
const h=(s)=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function rng(seed){let s=(Math.abs(Math.floor(seed))*2654435761+12345)%2147483647;if(s<=0)s+=2147483646;const f=()=>(s=s*16807%2147483647)/2147483647;f();f();return f}
function wave(n,base,amp,seed,spikes=0,floor=0){const r=rng(seed);let out=[],v=base;for(let i=0;i<n;i++){v+= (r()-.5)*amp*.6;v+= (base-v)*.18;let x=v+Math.sin(i/4+seed)*amp*.35;if(spikes&&r()<spikes)x+=amp*(1.2+r()*1.6);out.push(Math.max(floor,+x.toFixed(3)))}return out}
const fmt=n=>n.toLocaleString('en-GB');
const pad=n=>String(n).padStart(2,'0');
const nowT=(d=new Date())=>`${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())}`;
const ago=m=>m<1?'just now':m<60?`${m}m ago`:`${Math.floor(m/60)}h ago`;

/* ---------- People (fictional) ---------- */
const P={
  hc:{n:'Henry Cobblah',r:'CTO & ISMS Lead · Commander',c:'#2f6fb0'},
  ta:{n:'Henry Cobblah',r:'CEO',c:'#a8622a'},
  sp:{n:'Samson',r:'Head of Dev Team',c:'#2f8f6d',i:'S'},
  ot:{n:'Samson',r:'Head of Projects',c:'#5d5294'},
  ae:{n:'Henry Cobblah',r:'Compliance Lead',c:'#a85a83'},
  ka:{n:'Samson',r:'SOC Analyst L2',c:'#3f4eb5'},
  ad:{n:'Samson',r:'SOC Analyst L1',c:'#1d7fae'},
  yb:{n:'Henry Cobblah',r:'Finance Controller',c:'#b26a6a'},
  ext:{n:'External auditor',r:'External Auditor',c:'#5a6bd0'},
  bot:{n:'Shield Automation',r:'Playbook engine',c:'#796cbf'}
};
const ini=n=>n.split(/\s+/).map(x=>x[0]).join('').replace('.','').slice(0,2).toUpperCase();
const av=(k,sm)=>`<div class="avatar ${sm?'sm':''}" style="background:${P[k].c}">${k==='bot'?'<i class="ph ph-robot"></i>':P[k].i||ini(P[k].n)}</div>`;
let ME='hc';

/* ---------- Masking (Prime Directive 1) ---------- */
const mMsisdn=s=>`+233 ••• ••• ${s.slice(-3)}`;
const mAcct=s=>`•••• ${s.slice(-4)}`;
const mMid=s=>`MID ••${s.slice(-4)}`;
const mEmail=e=>{const [a,d]=e.split('@');return `${a[0]}***@${d}`};

/* ---------- Synthetic reference data ---------- */
const ACTORS=[['rm.user01','Relationship Manager'],['finance.user01','Finance'],['admin.ops','Administrator'],['finance.user02','Finance'],['support.user01','Support'],['emergent-svc','Service (Emergent)'],['admin.user01','Administrator'],['bdm.user01','BDM']];
const MERCH=['Kofi Brokers Ent.','Adwoa Fresh Mart','Volta Agro Supplies','Osu Pharmacy Ltd','Makola Textiles','Tema Port Logistics','Kumasi Auto Parts','Labadi Beach Resort','Cape Coast Bakery','Ho Electronics'];
const ACTIONS=[
  {k:'OVA Make Transfer',ic:'ph-arrows-left-right',f:'F2'},
  {k:'Fund Wallet',ic:'ph-wallet',f:'F2'},
  {k:'Fund Wallet · Reversal',ic:'ph-arrow-u-up-left',f:'F8'},
  {k:'Settle All',ic:'ph-bank',f:'F2'},
  {k:'Trigger Selected',ic:'ph-lightning',f:'F2'},
  {k:'Regenerate Settlement File',ic:'ph-file-arrow-down',f:'F2'},
  {k:'Edit Settlement Account',ic:'ph-bank',f:'F6'},
  {k:'Edit Surcharge / Cap',ic:'ph-percent',f:'F7'},
  {k:'Commission Ratio Change',ic:'ph-chart-pie-slice',f:'F7'},
  {k:'Create User (Administrator)',ic:'ph-user-plus',f:'F12'},
  {k:'Bulk Export',ic:'ph-download-simple',f:'F4'},
  {k:'Additional SMS Recipient',ic:'ph-chat-text',f:'F9'}
];
let EVSEQ=88410;
function mkEvent(r,minsAgo){
  const a=ACTIONS[Math.floor(r()*ACTIONS.length)];
  const act=ACTORS[Math.floor(r()*ACTORS.length)];
  const m=MERCH[Math.floor(r()*MERCH.length)];
  const money=/Transfer|Fund|Settle|Trigger/.test(a.k);
  const amt=money?Math.round((r()<.15?40000+r()*60000:800+r()*22000)*100)/100:null;
  const appr=r();
  const approval=a.k==='Bulk Export'?(r()<.5?'No reason':'Reason given'):appr<.38?'Checker approved':appr<.55?'Pending checker':'No checker';
  const src=(a.k.includes('Transfer')||r()<.22)&&r()<.5?'Emergent':'In-house';
  let risk=Math.round(20+r()*40+(amt&&amt>50000?30:0)+(approval==='No checker'?12:0)+(a.f==='F6'||a.f==='F7'?18:0));
  risk=Math.min(99,risk);
  const d=new Date(Date.now()-minsAgo*60000);
  return {id:'EVT-'+(EVSEQ++),t:d,mins:minsAgo,a,actor:act[0],role:act[1],merchant:m,mid:String(10000000+Math.floor(r()*89999999)),amt,approval,src,risk,
    ip:`41.${66+Math.floor(r()*40)}.${Math.floor(r()*255)}.x`,device:['Chrome 129 · Win11','Edge 128 · Win10','Safari 18 · macOS','Chrome 129 · Android'][Math.floor(r()*4)],
    narration:a.k.includes('Reversal')?(r()<.6?'"Reversal"':'"rev for failed txn"'):a.k.includes('Fund')?'"Float top-up"':'—',
    orig:a.k.includes('Reversal')?(r()<.6?null:'ORD-'+Math.floor(r()*9e6)):null,
    msisdn:'2332'+Math.floor(10000000+r()*89999999), acct:String(Math.floor(1e9+r()*8e9))};
}
const R0=rng(42);
let EVENTS=Array.from({length:26},(_,i)=>mkEvent(R0,i*7+Math.floor(R0()*6)));
// seed the redirection case at top
EVENTS.unshift(Object.assign(mkEvent(rng(7),3),{a:ACTIONS[4],actor:'rm.user01',role:'Relationship Manager',merchant:'Kofi Brokers Ent.',mid:'40217731',amt:48210.55,approval:'No checker',risk:97,src:'In-house'}));

const INTEG=[
  {n:'MTN MoMo Collections',k:'Mobile money',via:'In-house',ic:'ph-device-mobile',st:'ok',p95:184,up:99.98,err:.21,auth:3,tps:412,cert:142},
  {n:'MTN MoMo Disbursements',k:'Mobile money',via:'In-house',ic:'ph-device-mobile',st:'ok',p95:206,up:99.96,err:.34,auth:1,tps:118,cert:142},
  {n:'Telecel Cash',k:'Mobile money',via:'In-house',ic:'ph-device-mobile',st:'ok',p95:231,up:99.91,err:.44,auth:0,tps:96,cert:61},
  {n:'AirtelTigo Money',k:'Mobile money',via:'Emergent',ic:'ph-device-mobile',st:'warn',p95:612,up:99.42,err:3.8,auth:9,tps:58,cert:23},
  {n:'Visa Acquiring',k:'Card',via:'Emergent',ic:'ph-credit-card',st:'ok',p95:298,up:99.99,err:.12,auth:2,tps:74,cert:211},
  {n:'Mastercard Acquiring',k:'Card',via:'Emergent',ic:'ph-credit-card',st:'ok',p95:311,up:99.97,err:.18,auth:0,tps:51,cert:211},
  {n:'GhIPSS · GIP',k:'Bank transfer',via:'In-house',ic:'ph-bank',st:'ok',p95:402,up:99.93,err:.52,auth:0,tps:37,cert:88},
  {n:'CalBank Settlement API',k:'Settlement',via:'In-house',ic:'ph-bank',st:'warn',p95:520,up:99.88,err:.9,auth:4,tps:6,cert:5},
  {n:'Partner Bank PB-02 · SFTP T+1',k:'Settlement file',via:'In-house',ic:'ph-folder-lock',st:'ok',p95:0,up:100,err:0,auth:0,tps:0,cert:174},
  {n:'Partner Bank PB-03 · SFTP T+1',k:'Settlement file',via:'In-house',ic:'ph-folder-lock',st:'bad',p95:0,up:97.1,err:100,auth:6,tps:0,cert:39},
  {n:'Emergent Orchestrator API',k:'Orchestration',via:'Emergent',ic:'ph-plugs-connected',st:'ok',p95:142,up:99.94,err:.31,auth:11,tps:203,cert:47},
  {n:'Emergent Webhooks (HMAC)',k:'Webhooks',via:'Emergent',ic:'ph-webhooks-logo',st:'warn',p95:88,up:99.9,err:1.7,auth:17,tps:22,cert:47},
  {n:'SMS Gateway (alerts)',k:'Notifications',via:'In-house',ic:'ph-chat-text',st:'ok',p95:640,up:99.7,err:.8,auth:0,tps:15,cert:96},
  {n:'USSD Aggregator *718#',k:'Channel',via:'In-house',ic:'ph-hash',st:'ok',p95:270,up:99.85,err:.6,auth:0,tps:44,cert:122}
];

const FIND=[
  ['F1','No audit-log / activity module in the console','Critical','ISO A.8.15 · SOC 2 CC7.2 · PCI 10','sp','2026-11-30','In progress',55,3],
  ['F2','No maker-checker on Make Transfer, Fund Wallet, Settle All','Critical','ISO A.5.3 · SOC 2 CC6.1 · BoG','yb','2026-12-15','In progress',40,2],
  ['F3','No MFA, password or session settings in console','High','ISO A.8.5 · SOC 2 CC6.1 · PCI 8.4','sp','2026-11-20','Retest',85,4],
  ['F4','Uncontrolled bulk export / Download report','High','ISO A.8.12 · SOC 2 C1.1','ae','2026-12-10','Fix ready',70,2],
  ['F5','MSISDN unmasked as "Customer Number"','High','Act 843 · ISO A.8.11','sp','2026-11-15','Closed',100,5],
  ['F6','Bank account details editable without approval','High','ISO A.8.3 · SOC 2 PI1','yb','2026-12-05','In progress',35,1],
  ['F7','Fee / commission levers change without approval','High','ISO A.8.32 · SOC 2 CC8.1','yb','2026-12-20','Open',10,0],
  ['F8','Free-text reversals not tied to original txn','Medium','SOC 2 PI1.3','yb','2027-01-10','Open',5,0],
  ['F9','Additional SMS recipients — arbitrary numbers','Medium','ISO A.5.14 · Act 843','ae','2026-12-31','Fix ready',75,1],
  ['F10','Settlement file upload validation unknown','Medium','ISO A.8.7 · OWASP','sp','2026-12-12','Retest',80,2],
  ['F11','Shared console for internal + external users','High','ISO A.8.3 · OWASP BOLA','ka','2027-01-31','In progress',30,2],
  ['F12','No access-review / dormant-account workflow','Medium','ISO A.5.18 · SOC 2 CC6.2','ae','2026-11-28','Closed',100,3],
  ['F13','No POS firmware / tamper telemetry','Medium','ISO A.8.1 · PCI 9.5','sp','2027-02-15','Open',0,0],
  ['F14','No retention policy shown (live 3m vs archive)','Low','ISO A.5.33 · Act 843','ae','2026-12-31','Closed',100,2]
].map(a=>({id:a[0],t:a[1],sev:a[2],map:a[3],own:a[4],due:a[5],st:a[6],pct:a[7],ev:a[8]}));
const OWN={F1:'sp',F2:'sp',F3:'sp',F4:'ae',F5:'sp',F6:'ot',F7:'ot',F8:'yb',F9:'ae',F10:'sp',F11:'hc',F12:'ae',F13:'ot',F14:'ae'};FIND.forEach(f=>f.own=OWN[f.id]);

const ALERTS=[
  {sev:'Critical',t:'Settlement triggered 3h after bank a/c change',s:'CR-02 · merchant ••7731 · Settlement Engine',m:3,ic:'ph-warning-octagon',case:true},
  {sev:'Critical',t:'Fund Wallet GHS 62,500 without checker',s:'CR-03 · actor finance.user01 · In-house',m:18,ic:'ph-wallet'},
  {sev:'High',t:'Emergent webhook HMAC rejects > threshold',s:'HI-11 · 17 rejected / 1h · replay nonce reuse ×4',m:26,ic:'ph-webhooks-logo'},
  {sev:'High',t:'Bulk export 18,442 rows — MoMo transactions',s:'HI-04 · user support.user01 (Support) · 21:47 GMT',m:52,ic:'ph-download-simple'},
  {sev:'High',t:'CalBank API certificate expires in 5 days',s:'HI-09 · cert CN=settle.calbank… ',m:71,ic:'ph-certificate'},
  {sev:'Medium',t:'Partner Bank PB-03 settlement file not delivered',s:'MD · T+1 SLA breach · SFTP auth failed ×6',m:94,ic:'ph-folder-lock'},
  {sev:'Medium',t:'Dormant account reactivated (64 days)',s:'MD-03 · bdm.user01 · BDM',m:133,ic:'ph-user-switch'},
  {sev:'Medium',t:'Terminal re-assigned to another merchant',s:'MD-05 · TID ••0193 → Makola Textiles',m:180,ic:'ph-storefront'}
];
const sevC={Critical:'bad',High:'warn',Medium:'info',Low:'grey'};

/* ---------- Charts ---------- */
const ct=$('#ct');
let NOANIM=false;
function spark(data,color,fill=true){
  const W=100,H=30,mx=Math.max(...data),mn=Math.min(...data),rg=(mx-mn)||1;
  const pts=data.map((v,i)=>[i/(data.length-1)*W,H-((v-mn)/rg)*(H-4)-2]);
  const d=pts.map((p,i)=>(i?'L':'M')+p[0].toFixed(2)+' '+p[1].toFixed(2)).join('');
  const id='g'+Math.random().toString(36).slice(2,8);
  const clip=NOANIM?'':`<clipPath id="c${id}"><rect class="rv" x="-2" y="-10" width="${W+4}" height="${H+20}"/></clipPath>`;
  return `<svg class="sp" data-d="${data.map(v=>+(+v).toFixed(4)).join(',')}" data-c="${color}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" width="100%" height="100%"><defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:${color};stop-opacity:.35"/><stop offset="1" style="stop-color:${color};stop-opacity:0"/></linearGradient>${clip}</defs><g ${NOANIM?'':`clip-path="url(#c${id})"`}>${fill?`<path d="${d}L${W} ${H}L0 ${H}Z" fill="url(#${id})"/>`:''}<path d="${d}" fill="none" style="stroke:${color}" stroke-width="1.6" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></g><rect width="${W}" height="${H}" fill="transparent"/></svg>`;
}
const CHARTS={};
function areaChart(el,o){
  el=typeof el==='string'?$('#'+el):el; if(!el)return; CHARTS[el.id]=o;
  const W=el.clientWidth||400,H=el.clientHeight||190,L=o.left??38,B=22,T=8,Rr=o.pill?44:8;
  const n=o.series[0].data.length, all=o.series.flatMap(s=>s.data);
  const ymax=o.ymax??Math.max(...all)*1.15, ymin=0;
  const X=i=>L+i/(n-1)*(W-L-Rr), Y=v=>T+(1-(v-ymin)/(ymax-ymin))*(H-T-B);
  let g='';
  for(let k=0;k<=3;k++){const v=ymin+(ymax-ymin)*k/3,y=Y(v);g+=`<line x1="${L}" x2="${W-Rr}" y1="${y}" y2="${y}" style="stroke:var(--rf-line)" stroke-dasharray="${k?'3 4':''}"/><text x="${L-8}" y="${y+4}" text-anchor="end" style="fill:var(--rf-faint);font-size:10.5px">${o.fy?o.fy(v):Math.round(v)}</text>`}
  const labs=o.labels||[];const step=Math.ceil(n/7);
  labs.forEach((l,i)=>{if(i%step===0||i===n-1)g+=`<text x="${X(i)}" y="${H-5}" text-anchor="middle" style="fill:var(--rf-faint);font-size:10.5px">${l}</text>`});
  if(o.slo!=null)g+=`<line x1="${L}" x2="${W-Rr}" y1="${Y(o.slo)}" y2="${Y(o.slo)}" style="stroke:var(--rf-bad)" stroke-dasharray="5 4" opacity=".7"/>`;
  let paths='';
  o.series.forEach((s,si)=>{
    const id=el.id+'g'+si;
    let lastI=0;const d=s.data.map((v,i)=>{if(v==null)return '';const c=(lastI===0&&!s.data.slice(0,i).some(x=>x!=null))?'M':'L';lastI=i;return c+X(i).toFixed(1)+' '+Y(v).toFixed(1)}).join('');
    if(o.bars){const bw=(W-L-Rr)/n*.62;s.data.forEach((v,i)=>{const after=o.shade&&o.shade(i);paths+=`<rect x="${X(i)-bw/2}" y="${Y(v)}" width="${bw}" height="${Y(0)-Y(v)}" rx="3" style="fill:${after?'var(--rf-c-amber)':s.c}" opacity="${after?.9:.85}"/>`});return}
    paths+=`<defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:${s.c};stop-opacity:${o.series.length>1?.18:.32}"/><stop offset="1" style="stop-color:${s.c};stop-opacity:0"/></linearGradient></defs>`;
    const firstI=Math.max(0,s.data.findIndex(v=>v!=null));if(s.fill!==false)paths+=`<path d="${d}L${X(lastI)} ${Y(0)}L${X(firstI)} ${Y(0)}Z" fill="url(#${id})"/>`;
    paths+=`<path d="${d}" fill="none" style="stroke:${s.c}" stroke-width="${s.w||1.7}" stroke-linejoin="round" ${s.dash?'stroke-dasharray="5 4"':''}/>`;
  });
  let pill='';
  if(o.pill){const s=o.series[0],v=s.data[n-1],y=Y(v);pill=`<g class="${NOANIM?'':'pillg'}"><circle class="live-dot" cx="${X(n-1)}" cy="${y}" r="4" style="fill:${s.c}"/><rect x="${X(n-1)+6}" y="${y-11}" width="${Rr-6+30}" height="22" rx="7" style="fill:${s.c}"/><text x="${X(n-1)+6+(Rr+24)/2}" y="${y+4}" text-anchor="middle" style="fill:#fff;font-size:11px;font-weight:800">${o.fv?o.fv(v):v}</text></g>`}
  const anim=!NOANIM&&!o.noAnim, cid=el.id+'clip';
  el.innerHTML=`<svg width="${W}" height="${H}"><defs>${anim?`<clipPath id="${cid}"><rect class="rv" x="${L-6}" y="-20" width="${W-L-Rr+16}" height="${H+40}"/></clipPath>`:''}</defs>${g}<g ${anim?`clip-path="url(#${cid})"`:''}>${paths}</g><line class="xh" x1="0" x2="0" y1="${T}" y2="${H-B}" style="stroke:var(--rf-divider)" opacity="0"/><g class="hd"></g>${pill}<rect x="${L}" y="0" width="${W-L-Rr}" height="${H}" fill="transparent" class="hov"/></svg>`;
  const svg=el.querySelector('svg'),xh=svg.querySelector('.xh'),hd=svg.querySelector('.hd');
  svg.querySelector('.hov').addEventListener('mousemove',e=>{
    const r=svg.getBoundingClientRect(),i=Math.max(0,Math.min(n-1,Math.round((e.clientX-r.left-L)/(W-L-Rr)*(n-1))));
    xh.setAttribute('x1',X(i));xh.setAttribute('x2',X(i));xh.setAttribute('opacity',1);
    hd.innerHTML=o.bars?'':o.series.filter(s=>s.data[i]!=null).map(s=>`<circle cx="${X(i)}" cy="${Y(s.data[i])}" r="4" style="fill:var(--rf-surface);stroke:${s.c}" stroke-width="2"/>`).join('');
    ct.innerHTML=`<div class="faint" style="margin-bottom:3px">${labs[i]??i}</div>`+o.series.map(s=>`<div style="display:flex;gap:8px;align-items:center"><i class="sw" style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${s.c}"></i>${s.n}<b style="margin-left:auto;padding-left:12px">${s.data[i]==null?'—':o.fv?o.fv(s.data[i]):s.data[i]}</b></div>`).join('');
    ct.style.display='block';ct.style.left=Math.min(e.clientX+14,innerWidth-200)+'px';ct.style.top=(e.clientY-10)+'px';
  });
  svg.querySelector('.hov').addEventListener('mouseleave',()=>{xh.setAttribute('opacity',0);hd.innerHTML='';ct.style.display='none'});
}
function donut(segs,size=120,th=16,center=''){
  const r=(size-th)/2,c=2*Math.PI*r,tot=segs.reduce((a,s)=>a+s.v,0);let off=0;
  const arcs=segs.map(s=>{const len=s.v/tot*c;const a=`<circle cx="${size/2}" cy="${size/2}" r="${r}" fill="none" style="stroke:${s.c}" stroke-width="${th}" stroke-dasharray="${Math.max(0,len-2)} ${c}" stroke-dashoffset="${-off}" transform="rotate(-90 ${size/2} ${size/2})" class="dseg" data-da="1" data-tip="${s.n}: ${s.v}${tot===100?'%':''}"></circle>`;off+=len;return a}).join('');
  return `<svg width="${size}" height="${size}"><circle cx="${size/2}" cy="${size/2}" r="${r}" fill="none" style="stroke:var(--rf-line)" stroke-width="${th}"/>${arcs}${center}</svg>`;
}
function ring(pct,color,size=92,th=9,label){
  const r=(size-th)/2,c=2*Math.PI*r;
  return `<svg width="${size}" height="${size}"><circle cx="${size/2}" cy="${size/2}" r="${r}" fill="none" style="stroke:var(--rf-line)" stroke-width="${th}"/><circle cx="${size/2}" cy="${size/2}" r="${r}" fill="none" style="stroke:${color};transition:stroke-dasharray 1s" stroke-width="${th}" stroke-linecap="round" data-da="1" stroke-dasharray="${c*pct/100} ${c}" transform="rotate(-90 ${size/2} ${size/2})"/><text x="50%" y="50%" text-anchor="middle" dy=".35em" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:${size/5}px">${label??pct+'%'}</text></svg>`;
}
const hoursLabels=n=>Array.from({length:n},(_,i)=>`${pad(Math.floor(i*24/n))}:${pad(Math.round((i*24/n%1)*60))}`);
const dayLabels=n=>Array.from({length:n},(_,i)=>{const d=new Date(Date.now()-(n-1-i)*864e5);return d.toLocaleDateString('en-GB',{day:'2-digit',month:'short'})});

/* ---------- KPI tile ---------- */
function kpi(o){return `<div class="card kpi" style="--k:${o.c}" ${o.go?`data-go="${o.go}"`:''} title="${h(o.tip||'')}"><div class="glow"></div><div class="lbl">${o.ic?`<i class="ph ${o.ic}"></i>`:''}${o.l}</div><div class="val"><span data-kv="${o.id||''}">${o.v}</span><small>${o.s||''}</small></div><div class="spark">${spark(o.d,o.c)}</div><div class="delta" style="color:${o.dc||'var(--rf-ok)'}"><i class="ph ${o.di||'ph-trend-up'}"></i>${o.dl}<span>${o.dn||'vs last period'}</span></div></div>`}

/* ===================== VIEWS ===================== */
const TITLES={management:'Management Center',ai:'AI Automation Center',comms:'Communications Control',wallets:'Wallets',partners:'Partners Center',iso:'ISO 27001:2022',soc2:'SOC 2 Type II',services:'Services',infra:'Infrastructure',metrics:'Metrics & Traces',apikeys:'API Keys',settings:'Settings',overview:'Overview',money:'Money Movement',gateways:'Payment Gateways',incidents:'Threats & Incidents',logs:'Logs Explorer',identity:'Identity & Access',compliance:'Compliance',remediation:'Remediation',changes:'Change & Deploys',pos:'POS & Infrastructure',account:'My Account Security'};
const built={};
function go(v){
  if(!TITLES[v])return;
  $$('.view').forEach(x=>x.classList.toggle('on',x.id==='v-'+v));
  $$('.nav-item[data-go]').forEach(x=>x.classList.toggle('active',x.dataset.go===v));
  $('#pageTitle').textContent=TITLES[v];
  const fresh=!built[v];if(fresh){built[v]=1;(BUILD[v]||(()=>{}))()}else animateIn($('#v-'+v));
  requestAnimationFrame(()=>{redrawCharts();if(v==='overview')drawWires();if(v==='infra')drawFlow()});
  document.body.classList.remove('navopen');
  try{history.replaceState(null,'','#'+v)}catch(e){}scrollTo({top:0});
}
function redrawCharts(){Object.entries(CHARTS).forEach(([id,o])=>{const el=$('#'+id);if(el&&el.offsetParent)areaChart(el,o)})}

const BUILD={};
/* ---------- OVERVIEW ---------- */
BUILD.overview=()=>{
  $('#ovKpis').innerHTML=[
    kpi({l:'Security posture score',ic:'ph-shield-check',v:'78',s:'/ 100',d:wave(30,60,6,3),c:'var(--rf-c-teal)',dl:'+4 pts',go:'compliance',tip:'Controls 40% · Vulns 20% · Identity 20% · Detection 20%'}),
    kpi({l:'Maker-checker coverage',ic:'ph-users-three',v:'38%',s:'target 100%',d:wave(30,30,5,9),c:'var(--rf-c-sky)',dl:'+11%',dn:'since F2 workaround',go:'money',tip:'F2 · ISO A.5.3 | SOC 2 CC6.1'}),
    kpi({l:'Money-movement anomalies',ic:'ph-currency-circle-dollar',v:'7',s:'last 24h',d:wave(30,5,4,21,.08),c:'var(--rf-sea)',dl:'+3',di:'ph-trend-up',dc:'var(--rf-bad)',dn:'vs yesterday',go:'money'}),
    kpi({l:'Open critical incidents',ic:'ph-siren',v:'2',s:'MTTR 3.4h',d:wave(30,3,2,5),c:'var(--rf-bad)',dl:'-1',di:'ph-trend-down',dn:'vs last week',go:'incidents'})
  ].join('');
  $('#ovHealth').innerHTML=[
    kpi({l:'Server uptime',ic:'ph-heartbeat',v:'99.99%',s:'Last 30 days',d:wave(40,50,12,81),c:'var(--rf-ok)',dl:'0.01%',dn:'from last 30 days',go:'services'}),
    kpi({l:'Avg. response time',ic:'ph-timer',v:'142ms',s:'Last 30 days',d:wave(40,50,12,82),c:'var(--rf-c-sky)',dl:'-12ms',di:'ph-trend-down',dn:'from last 30 days',go:'metrics'}),
    kpi({l:'Error rate',ic:'ph-warning',v:'0.02%',s:'Last 30 days',d:wave(40,50,14,83),c:'var(--rf-sea)',dl:'-0.01%',di:'ph-trend-down',dn:'from last 30 days',go:'metrics'}),
    kpi({l:'Throughput',ic:'ph-gauge',v:'2.45K',s:'rps · 30 days',d:wave(40,50,12,84),c:'var(--rf-c-teal)',dl:'8.5%',dn:'from last 30 days',go:'metrics'})
  ].join('');
  areaChart('rtChart',{labels:hoursLabels(48),pill:true,fv:v=>Math.round(v)+'ms',series:[{n:'Avg response',c:'var(--rf-c-sky)',data:wave(48,150,40,19,.03)}]});
  $('#ovDeps').innerHTML=TB(['Service','Version','Env','Status','By','Time'],[['merchant-portal','v3.14.1','Production','ok','sp','2m'],['settlement-engine','v2.9.0','Production','ok','sp','15m'],['emergent-connector','v1.6.3','Production','ok','ot','1h'],['wallet-ova','v1.8.2','Production','bad','sp','4h']].map(r=>`<tr><td><b>${r[0]}</b></td><td class="mono faint">${r[1]}</td><td><span class="dot ok-t"></span> ${r[2]}</td><td><span class="chip ${r[3]}">${r[3]==='ok'?'Success':'Failed'}</span></td><td>${who(r[4],1)}</td><td class="faint">${r[5]} ago</td></tr>`));
  buildArch();
  areaChart('evChart',{labels:hoursLabels(48),series:[{n:'In-house core',c:'var(--inhouse)',data:wave(48,140,60,11,.04)},{n:'Emergent connector',c:'var(--emergent)',data:wave(48,70,40,29,.06)}]});
  areaChart('errChart',{labels:hoursLabels(48),pill:true,slo:1,ymax:1.6,fy:v=>v.toFixed(1)+'%',fv:v=>(+v).toFixed(2)+'%',series:[{n:'Error rate',c:'var(--rf-c-peri)',data:wave(48,.42,.35,17,.05,.05)}]});
  renderOvMoney(); renderOvAlerts();
  $('#ovStatus').innerHTML=INTEG.filter((_,i)=>[0,2,3,4,6,7,10,11,9].includes(i)).map(s=>`<div class="srow"><i class="ph-fill ${s.st==='ok'?'ph-check-circle ok-t':s.st==='warn'?'ph-warning-circle warn-t':'ph-x-circle bad-t'}" style="font-size:17px"></i><span class="nm">${s.n}</span><span class="chip ${s.via==='Emergent'?'emg':'inh'}" style="height:18px;font-size:10px">${s.via}</span><span class="pct ${s.st==='ok'?'':s.st+'-t'}">${s.up.toFixed(2)}%</span></div>`).join('');
  // severity bar
  const sev=[['Critical',2,'var(--rf-bad)',9],['High',7,'var(--rf-c-amber)',24],['Medium',19,'var(--rf-warn)',31],['Low',31,'var(--rf-faint)',36]];
  $('#sevbar').innerHTML=sev.map(s=>`<span style="width:${s[3]}%;background:${s[2]}" title="${s[0]}: ${s[1]}"></span>`).join('');
  $('#sevlist').innerHTML=sev.map(s=>`<span class="sq" style="background:${s[2]}"></span><span>${s[0]}</span><b>${s[3]}%</b><span class="muted" style="text-align:right;font-variant-numeric:tabular-nums">${s[1]} open</span>`).join('');
  $('#topRules').innerHTML=`<thead><tr><th>Rule</th><th class="num">Fired</th><th class="num">True +</th><th class="num">Avg triage</th></tr></thead><tbody>`+[
    ['CR-03 Wallet funding w/o approval',42,'+38','9m'],['HI-04 Bulk export &gt; 5k rows',31,'+22','14m'],['HI-11 Emergent HMAC reject',27,'+19','6m'],['HI-01 Admin login w/o MFA',23,'+23','4m'],['CR-02 A/c change → settle 72h',4,'+3','21m'],['MD-01 New merchant 3× median',11,'+2','33m']
  ].map(r=>`<tr class="click" data-go="incidents"><td>${r[0]}</td><td class="num">${r[1]}</td><td class="num ok-t" style="font-weight:700">${r[2]}</td><td class="num">${r[3]}</td></tr>`).join('')+`</tbody>`;
  areaChart('drChart',{left:30,labels:dayLabels(30),series:[{n:'Auto-contained',c:'var(--rf-accent)',data:wave(30,30,10,51).map((v,i)=>v+(30-i)*.4)}]});
  $('#healFeed').innerHTML=[
    ['ph-check-circle','MSISDN masked on MoMo screens','F5','+evidence'],
    ['ph-gear','Entra ID MFA enforced for Finance','F3','retest'],
    ['ph-wrench','Export reason prompt shipped','F4','+2 PR'],
    ['ph-gear','Retention policy published','F14','closed'],
    ['ph-wrench','Upload MIME + AV scan','F10','retest']
  ].map(r=>`<div class="heal"><i class="ph ${r[0]}"></i><span>${r[1]} — <code>${r[2]}</code></span><span class="r ok-t">${r[3]}</span></div>`).join('');
  const cov=[{n:'Conforming',v:91,c:'var(--rf-c-teal)'},{n:'OFI / minor NC (closed)',v:8,c:'var(--rf-warn)'},{n:'Excluded',v:1,c:'var(--rf-faint)'}];
  $('#covDonut').innerHTML=donut(cov,124,18,`<text x="62" y="58" text-anchor="middle" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:20px">93</text><text x="62" y="76" text-anchor="middle" style="fill:var(--rf-faint);font-size:10px">Annex A</text>`);
  $('#covLegend').innerHTML=cov.map(s=>`<span><span class="sq" style="background:${s.c}"></span>${s.n}<b>${s.v}%</b></span>`).join('')+`<span class="faint" style="font-size:11px;margin-top:4px">ISO 27001 certified May 2026 · SOC 2 Type II day 70</span>`;
  const dora=[['MEAN TIME TO DETECT','11m','ph-trend-down','18%','ok','Elite',4,'312 alerts'],['MEAN TIME TO RESPOND','3.4h','ph-trend-down','7%','ok','High',3,'48 incidents'],['VULN SLA ADHERENCE','71%','ph-trend-up','9%','ok','Mid',2,'143 findings'],['F1–F14 REMEDIATION','21%','ph-trend-up','14%','ok','Low',1,'3 of 14 closed']];
  $('#dora').innerHTML=dora.map(d=>`<div><div class="cap">${d[0]} <i class="ph ph-info"></i></div><div class="v">${d[1]} <small class="${d[4]}-t"><i class="ph ${d[2]}"></i>${d[3]}</small></div><div class="meta"><span>${d[7]}</span><span class="rating"><b style="color:${['','var(--rf-bad)','var(--rf-warn)','var(--rf-info)','var(--rf-ok)'][d[6]]}">${d[5]}</b><span class="segs">${[1,2,3,4].map(k=>`<i style="${k<=d[6]?`background:${['','var(--rf-bad)','var(--rf-warn)','var(--rf-info)','var(--rf-ok)'][d[6]]}`:''}"></i>`).join('')}</span></span></div></div>`).join('');
  renderMiniLog();
};
function moneyRow(e,cols='full'){
  const ap=e.approval==='Checker approved'||e.approval==='Reason given'?'ok':e.approval==='Pending checker'?'warn':'bad';
  const amt=e.amt?`GHS ${fmt(Math.round(e.amt/1000))}k`:'—';
  if(cols==='mini')return `<tr class="click" data-ev="${e.id}"><td><div class="svc"><span class="ic"><i class="ph ${e.a.ic}"></i></span><div><b style="font-size:12.5px">${e.a.k}</b><div class="faint" style="font-size:11px">${e.actor}</div></div></div></td><td class="num">${amt}</td><td><span class="chip ${ap}">${e.approval}</span></td><td class="faint">${ago(e.mins)}</td></tr>`;
  return `<tr class="click" data-ev="${e.id}"><td class="mono faint">${nowT(e.t).slice(0,5)}</td><td><div class="svc"><span class="ic"><i class="ph ${e.a.ic}"></i></span><b style="font-size:12.5px">${e.a.k}</b></div></td><td><div class="who"><div><b>${e.actor}</b><small>${e.role}</small></div></div></td><td>${h(e.merchant.split(' ')[0])} <span class="masked faint">${mMid(e.mid)}</span></td><td class="num">${amt}</td><td><span class="chip ${e.src==='Emergent'?'emg':'inh'}">${e.src}</span></td><td><span class="chip ${ap}">${e.approval}</span></td><td class="num"><b class="${e.risk>80?'bad-t':e.risk>55?'warn-t':''}">${e.risk}</b></td></tr>`;
}
function renderOvMoney(){$('#ovMoney').innerHTML=`<thead><tr><th>Action</th><th class="num">Amount</th><th>Approval</th><th>Time</th></tr></thead><tbody>${EVENTS.slice(0,5).map(e=>moneyRow(e,'mini')).join('')}</tbody>`}
function renderOvAlerts(){$('#ovAlerts').innerHTML=ALERTS.slice(0,5).map(alertRow).join('')}
function alertRow(a,i){return `<div class="alert-row" data-alert="${ALERTS.indexOf(a)}"><div class="ai" style="background:color-mix(in srgb,var(--rf-${sevC[a.sev]==='grey'?'line':sevC[a.sev]}) 16%,transparent);color:var(--rf-${sevC[a.sev]==='info'?'info':sevC[a.sev]})"><i class="ph-fill ${a.ic}"></i></div><div style="min-width:0"><b>${a.t}</b><small>${a.s}</small></div><div class="r"><span class="chip ${sevC[a.sev]}">${a.sev}</span><small>${ago(a.m)}</small></div></div>`}

/* Architecture */
const NODES={
  c1:[['portal','Admin Console','admin.swiftlane.app','ph-browser','ok'],['merch','Merchant Portal','merchant + sub-merchant','ph-storefront','ok'],['pos','POS Fleet · APK','1,284 terminals','ph-device-mobile-camera','warn'],['ussd','USSD · QR','*718#','ph-hash','ok']],
  c2:[['waf','WAF + API Gateway','Kong · 4 instances','ph-shield','ok'],['iam','Auth / IAM','OIDC · Entra ID','ph-key','ok']],
  c3:[['txn','Transaction Engine','Node · 6 pods','ph-arrows-left-right','ok'],['settle','Settlement Engine','T+1 · flag / trigger','ph-bank','bad'],['wallet','Wallet / OVA','float + reversals','ph-wallet','ok'],['db','PostgreSQL + Audit','primary · RLS · hash-chain','ph-database','ok']],
  c4:[['emergent','Emergent Payments','external · mTLS + HMAC','ph-plugs-connected','warn',1],['siem','SIEM / Shield','rules engine · 212 rules','ph-crosshair','ok']],
  c5:[['momo','MTN · Telecel','MoMo direct','ph-device-mobile','ok'],['airtel','AirtelTigo','via Emergent','ph-device-mobile','warn',1],['cards','Visa · Mastercard','via Emergent','ph-credit-card','ok',1],['ghipss','GhIPSS · CalBank','GIP · settlement','ph-bank','warn'],['banks','Partner Banks','SFTP T+1','ph-folder-lock','bad']]
};
const EDGES=[['portal','waf'],['merch','waf'],['pos','waf'],['ussd','waf'],['waf','iam'],['waf','txn'],['waf','settle'],['waf','wallet'],['txn','db'],['settle','db'],['txn','emergent',1],['txn','momo'],['wallet','momo'],['emergent','airtel',1],['emergent','cards',1],['settle','ghipss'],['settle','banks'],['db','siem'],['emergent','siem',1]];
const HOT=['portal','settle','emergent','banks','pos'];
const NINFO={portal:['F1 no audit log · F2 maker-checker · F3 MFA','2 critical alerts'],settle:['INC-2026-0417 open','Redirect pattern on ••7731'],emergent:['HMAC rejects 17/h · nonce reuse ×4','Cert 47 days'],banks:['PB-03 SFTP auth failed ×6','T+1 SLA breach'],pos:['41 terminals no check-in > 7d','3 APK hash mismatches']};
function buildArch(){
  const cols=['Channels','Edge & identity','Swift Lane core (in-house)','External & monitoring','Rails & banks'];
  $('#arch').innerHTML=`<svg class="wires" id="wires"></svg>`+['c1','c2','c3','c4','c5'].map((c,i)=>`<div class="arch-col"><div class="lab">${cols[i]}</div>${NODES[c].map(n=>`<div class="node ${n[5]?'ext':''} ${HOT.includes(n[0])?'hot':''}" id="n-${n[0]}" data-node="${n[0]}" data-tip="${n[1]} · ${n[2]}" style="--nc:${n[5]?'var(--emergent)':i===2?'var(--inhouse)':'var(--rf-accent)'}"><span class="ic"><i class="ph ${n[3]}"></i></span><div style="min-width:0"><b>${n[1]}</b><small>${n[2]}</small></div><span class="st ${n[4]}-t"><span class="dot"></span></span></div>`).join('')}</div>`).join('')+`<div class="pop" id="nodePop"></div>`;
  drawWires();
}
function drawWires(){
  const a=$('#arch'),svg=$('#wires');if(!a||!svg||!a.offsetParent)return;
  const ar=a.getBoundingClientRect();
  let out='';
  EDGES.forEach(([f,t,em])=>{
    const A=$('#n-'+f).getBoundingClientRect(),B=$('#n-'+t).getBoundingClientRect();
    let x1,y1,x2,y2;
    if(Math.abs(A.left-B.left)<20){x1=A.left+A.width*.18-ar.left;y1=A.bottom-ar.top;x2=B.left+B.width*.18-ar.left;y2=B.top-ar.top;out+=`<path class="wire" data-e="${f}|${t}" d="M${x1} ${y1}L${x2} ${y2}"/>`;return}
    x1=A.right-ar.left;y1=A.top+A.height/2-ar.top;x2=B.left-ar.left;y2=B.top+B.height/2-ar.top;
    const mx=(x1+x2)/2,d=`M${x1} ${y1}C${mx} ${y1},${mx} ${y2},${x2} ${y2}`;
    out+=`<path class="wire" data-e="${f}|${t}" d="${d}"/><path class="wire flow ${em?'emg':''}" data-e="${f}|${t}" d="${d}" style="animation-duration:${1+Math.random()}s"/>`;
  });
  // trust boundary around Emergent nodes
  const ext=$$('.node.ext').map(n=>n.getBoundingClientRect());
  svg.innerHTML=out;
  $$('.trust',a).forEach(x=>x.remove());
  const e=$('#n-emergent').getBoundingClientRect();
  const tb=document.createElement('div');tb.className='trust';Object.assign(tb.style,{left:e.left-ar.left-6+'px',top:e.top-ar.top-8+'px',width:e.width+12+'px',height:e.height+14+'px'});tb.innerHTML='<span>Third-party boundary</span>';a.appendChild(tb);
}

/* ---------- MONEY ---------- */
BUILD.money=()=>{
  $('#mmKpis').innerHTML=[
    kpi({l:'Money actions (24h)',ic:'ph-arrows-left-right',v:'1,284',d:wave(30,40,10,2),c:'var(--rf-c-sky)',dl:'+6.2%'}),
    kpi({l:'Without second approver',ic:'ph-user-minus',v:'62%',d:wave(30,60,6,8),c:'var(--rf-bad)',dl:'-11%',di:'ph-trend-down',dn:'F2 in progress'}),
    kpi({l:'Value above GHS 50k',ic:'ph-coins',v:'14',s:'events',d:wave(30,12,6,4,.1),c:'var(--rf-warn)',dl:'+2',dc:'var(--rf-warn)'}),
    kpi({l:'Reversals w/o original ref',ic:'ph-arrow-u-up-left',v:'23',s:'F8',d:wave(30,20,6,14),c:'var(--rf-sea)',dl:'-4',di:'ph-trend-down'})
  ].join('');
  $('#mmFilter').innerHTML='<option value="">All actions</option>'+ACTIONS.map(a=>`<option>${a.k}</option>`).join('');
  renderMoney();
  $('#redirTL').innerHTML=[['02:41','var(--rf-warn)','<b>Edit Settlement Account</b> — ••7731 → bank a/c <span class="masked">•••• 0915</span> by rm.user01 (RM)'],['02:44','var(--rf-faint)','Session from new device · Chrome 129 · Android, IP 41.218.x.x'],['06:12','var(--rf-bad)','<b>Trigger Selected</b> — GHS 48,210.55, same session token, no checker'],['08:09','var(--rf-accent)','CR-02 fired → INC-2026-0417 · settlement held']].map(e=>`<div class="e" style="--c:${e[1]}"><span class="t">${e[0]}</span><span class="d"></span><div>${e[2]}</div></div>`).join('');
  $('#mcRing').innerHTML=ring(38,'var(--rf-c-sky)',104,11);
  $('#mcList').innerHTML=[['Settle All / Trigger',22,'var(--rf-bad)'],['Fund Wallet',41,'var(--rf-warn)'],['OVA Make Transfer',47,'var(--rf-warn)'],['Settlement a/c edits',0,'var(--rf-bad)'],['Exports w/ reason',63,'var(--rf-info)']].map(r=>`<div><div style="display:flex;justify-content:space-between;font-size:12px"><span>${r[0]}</span><b>${r[1]}%</b></div><div class="bar"><span style="width:${r[1]}%;--c:${r[2]}"></span></div></div>`).join('');
  const hb=Array.from({length:24},(_,i)=>Math.round((i>=8&&i<=18?30+Math.sin(i/2)*12:i>=6&&i<=21?12:3)+rng(i+3)()*8+(i===2?14:0)));
  areaChart('hourBars',{left:30,bars:true,labels:Array.from({length:24},(_,i)=>pad(i)+':00'),shade:i=>i<6||i>21,series:[{n:'Actions',c:'var(--rf-c-sky)',data:hb}]});
  $('#feeTbl').innerHTML=`<thead><tr><th>Change</th><th>By</th><th>Before → After</th><th>Ticket</th></tr></thead><tbody>`+[
    ['Surcharge · MTN · Makola Textiles','admin.user01','1.00% → 0.45%','—'],['Commission ratio · PB-02','admin.ops','60/40 → 55/45','CHG-2291'],['Custom cap · Visa · Osu Pharmacy','bdm.user01','GHS 20 → GHS 5','—'],['Who pays · Telecel · Ho Electronics','admin.user01','Customer → Merchant','—']
  ].map(r=>`<tr><td>${r[0]}</td><td>${r[1]}</td><td class="mono">${r[2]}</td><td>${r[3]==='—'?'<span class="chip bad">No ticket</span>':`<span class="chip ok">${r[3]}</span>`}</td></tr>`).join('')+'</tbody>';
};
function renderMoney(){
  const f=$('#mmFilter')?.value||'',s=$('#mmSrc')?.value||'';
  const list=EVENTS.filter(e=>(!f||e.a.k===f)&&(!s||e.src===s)).slice(0,14);
  $('#mmTable').innerHTML=`<thead><tr><th>Time</th><th>Action</th><th>Actor</th><th>Merchant</th><th class="num">Amount</th><th>Source</th><th>Approval</th><th class="num">Risk</th></tr></thead><tbody>${list.map(e=>moneyRow(e)).join('')||'<tr><td colspan="8" class="muted" style="text-align:center;padding:30px">No events for this filter</td></tr>'}</tbody>`;
}

/* ---------- GATEWAYS ---------- */
BUILD.gateways=()=>{renderGw();
  areaChart('latChart',{labels:hoursLabels(48),fv:v=>Math.round(v)+'ms',series:[{n:'In-house rails',c:'var(--inhouse)',data:wave(48,230,60,33,.03)},{n:'Emergent rails',c:'var(--emergent)',data:wave(48,320,90,41,.06)}]});
  $('#emStats').innerHTML=[['Uptime 30d','99.94%'],['HMAC rejects 24h','17'],['Replays blocked','4'],['Open findings','3']].map(s=>`<div><small>${s[0]}</small><b>${s[1]}</b></div>`).join('');
  $('#emKv').innerHTML=[['Auth','OAuth2 client-credentials + mTLS'],['Webhook signing','HMAC-SHA256 · ts + nonce (5 min)'],['IP allowlist','4 CIDRs · last change 02 Oct'],['Key rotation','18 days ago · next in 72 days'],['SOC 2 Type II report','valid to 31 Mar 2027'],['ISO 27001 certificate','<span class="warn-t">expires in 52 days</span>'],['DPA (Act 843)','Signed 14 Jun 2026'],['Schema drift (7d)','<span class="warn-t">1 · settlement.completed v2.3</span>'],['Exit plan','<span class="bad-t">Needs Review</span>']].map(k=>`<dt>${k[0]}</dt><dd>${k[1]}</dd>`).join('');
  $('#flowTbl').innerHTML=`<thead><tr><th>Data element</th><th>Direction</th><th>Classification</th><th>Volume / day</th><th>Controls</th></tr></thead><tbody>`+[
    ['Card auth request (PAN tokenised)','Swift Lane → Emergent','Restricted','≈ 6,400','mTLS · tokenised · no PAN at rest'],['MSISDN + amount (AirtelTigo)','Swift Lane → Emergent','Confidential','≈ 4,100','masked in logs · TLS 1.3'],['Settlement callbacks','Emergent → Swift Lane','Confidential','≈ 9,800','HMAC · nonce · schema validation'],['Merchant KYB summary','Swift Lane → Emergent','Confidential','≈ 12','DPA · purpose-limited'],['Chargeback / dispute files','Emergent → Swift Lane','Restricted','≈ 30','SFTP · PGP · AV scan']
  ].map(r=>`<tr><td>${r[0]}</td><td><span class="chip ${r[1].startsWith('Emergent')?'emg':'inh'}">${r[1]}</span></td><td><span class="chip ${r[2]==='Restricted'?'bad':'warn'}">${r[2]}</span></td><td class="num">${r[3]}</td><td class="muted">${r[4]}</td></tr>`).join('')+'</tbody>';
};
function renderGw(){
  const v=$('#gwSeg .on').dataset.v,q=($('#gwSearch').value||'').toLowerCase();
  const L=INTEG.filter(s=>(!v||s.via===v)&&(!q||s.n.toLowerCase().includes(q)||s.k.toLowerCase().includes(q)));
  const base=INTEG.filter(s=>!v||s.via===v);
  const cnt=k=>base.filter(s=>s.st===k).length;
  $('#gwKpis').innerHTML=[['Total integrations',base.length,'ph-plugs','var(--rf-accent)','All monitored'],['Healthy',cnt('ok'),'ph-check-circle','var(--rf-ok)',Math.round(cnt('ok')/base.length*100)+'%'],['Degraded',cnt('warn'),'ph-warning-circle','var(--rf-warn)',Math.round(cnt('warn')/base.length*100)+'%'],['Down',cnt('bad'),'ph-x-circle','var(--rf-bad)',Math.round(cnt('bad')/base.length*100)+'%']].map(k=>`<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}<small>${k[4]}</small></div></div></div>`).join('');
  $('#gwTable').innerHTML=`<thead><tr><th>Integration</th><th>Via</th><th>Status</th><th class="num">p95</th><th class="num">Uptime</th><th class="num">Error rate</th><th class="num">Auth fails</th><th class="num">Throughput</th><th>Cert / key</th><th>24h</th></tr></thead><tbody>`+L.map((s,i)=>`<tr class="click" data-integ="${INTEG.indexOf(s)}"><td><div class="svc"><span class="ic"><i class="ph ${s.ic}"></i></span><div><b>${s.n}</b><div class="faint" style="font-size:11px">${s.k}</div></div></div></td><td><span class="chip ${s.via==='Emergent'?'emg':'inh'}">${s.via}</span></td><td><span class="chip ${s.st}">${s.st==='ok'?'Operational':s.st==='warn'?'Degraded':'Down'}</span></td><td class="num">${s.p95?s.p95+'ms':'—'}</td><td class="num ${s.up<99.5?'warn-t':'ok-t'}">${s.up.toFixed(2)}%</td><td class="num ${s.err>1?'bad-t':''}">${s.err}%</td><td class="num ${s.auth>5?'warn-t':''}">${s.auth}</td><td class="num">${s.tps?s.tps+' tps':'batch'}</td><td>${s.cert<14?`<span class="chip bad">${s.cert}d</span>`:s.cert<30?`<span class="chip warn">${s.cert}d</span>`:`<span class="faint">${s.cert}d</span>`}</td><td style="width:110px;height:30px"><div style="height:26px;width:100px">${spark(wave(24,s.p95||50,(s.p95||50)*.3,i+7,s.st!=='ok'?.15:0),s.st==='ok'?'var(--rf-ok)':s.st==='warn'?'var(--rf-warn)':'var(--rf-bad)',false)}</div></td></tr>`).join('')+'</tbody>';
  $('#gwCount').textContent=`Showing ${L.length} of ${INTEG.length} integrations`;
}

/* ---------- INCIDENTS ---------- */
let THREAD=[
  {k:'bot',m:64,sys:1,txt:'Rule <b>CR-02</b> matched: settlement account changed on <span class="masked">MID ••7731</span> at 02:41, then <b>Trigger Selected</b> at 06:12 (Δ 3h31m &lt; 72h). Case opened and assigned to Samson (SOC L2). Commander <b>Henry Cobblah</b> paged. Settlement hold requested, awaiting checker.'},
  {k:'ka',m:58,internal:1,txt:'Confirmed from the audit stream. Both actions came from <b>rm.user01</b> (Relationship Manager): same session token, new Android device first seen 02:44. The RM role shouldn\'t be able to trigger settlement at all, so I\'ve logged it as SoD conflict <b>SOD-112</b>.',att:['session_trace_0417.json','sha256: 9f2c…e41a'],re:{'👀':3}},
  {k:'hc',m:52,txt:'Approved: hold the CalBank T+1 file for this MID only; the rest of the batch goes out. Nobody contacts rm.user01 yet. <span class="mention">@Henry Cobblah</span> did the merchant ask for this change through support? <span class="mention">@Samson</span> how did an RM token get through the trigger endpoint?',re:{'👍':4}},
  {k:'yb',m:46,txt:'No ticket on our side and nothing in the shared inbox. The last legitimate change on this merchant was 14 Aug, with a signed letter on file. The GHS 48,2•• settlement is out of tonight\'s batch; the other 311 merchants go as normal.',re:{'✅':2}},
  {k:'sp',m:41,txt:'Found it. The console hides the Trigger button for RM, but <span class="mono">/settlements/trigger</span> only checks that the token is a valid admin token, with no server-side role check. Hotfix PR-4471 adds the RBAC policy to every settlement endpoint, with tests. I can ship it tonight as emergency change <b>CHG-2318</b>.',att:['PR-4471 · +214 −12','CHG-2318'],re:{'🔥':3}},
  {k:'ae',m:35,internal:1,txt:'The BoG CISD notification clock started at 08:30 GMT (24h); I\'m drafting the notice. The DPC notice under Act 843 isn\'t triggered, as no customer PII has left the platform. Henry, CHG-2318 needs your retro-approval within 24h: emergency changes without it were <b>NC-03</b> at the May ISO audit and are a live SOC 2 CC8.1 exception.',re:{'👍':2}},
  {k:'hc',m:30,txt:'CHG-2318 approved in the Management Center. <span class="mention">@Samson</span> please move the F2 maker-checker milestone forward. This is exactly the gap it closes.'},
  {k:'ot',m:24,txt:'Done. The F2 milestone moves from 15 Dec to <b>28 Nov</b>. Samson\'s team takes the capacity by parking the merchant-portal redesign for one sprint. I\'ve updated the plan and the board pack.',re:{'🙏':2}},
  {k:'ta',m:18,txt:'Thank you all; this is the response I want to see. Henry, please send me a one-page brief before 16:00 for the board and the BoG notice. If the redirect is confirmed, we keep the merchant whole from our float and recover later.',re:{'❤️':5}},
  {k:'bot',m:12,sys:1,txt:'Playbook <b>PB-07 Insider fraud</b> · step 3/7 complete: session revoked for rm.user01 (maker: Samson, checker: H. Cobblah). Evidence item #4 sealed and chain-of-custody hash appended.'}
];
const REPLIES=[
  {k:'sp',txt:'Hotfix is in production (CHG-2318). I re-ran the 06:12 request with an RM token and it now gets 403. I\'m also checking the other money endpoints for the same pattern; results within the hour.'},
  {k:'ta',txt:'Noted. Henry, add the root cause and the fix to the brief. The board will ask how long that endpoint was exposed.'},
  {k:'ae',txt:'I\'ll reference the hotfix and the retro-approval in the BoG notice, and add it to the SOC 2 incident disclosure in Section III.'}
];
BUILD.incidents=()=>{renderQueue();renderThread();
  $('#mitre').style.gridTemplateColumns='120px repeat(6,1fr)';
  const tac=['Initial Access','Cred. Access','Priv. Esc.','Collection','Exfiltration','Impact'];
  const rows=[['Valid accounts',[3,4,2,0,0,1]],['Phishing / SIM swap',[2,3,0,0,0,0]],['API abuse (BOLA)',[1,0,1,2,1,0]],['Data via export',[0,0,0,3,2,0]],['Fin. theft',[0,0,0,0,0,4]]];
  $('#mitre').innerHTML='<div></div>'+tac.map(t=>`<div class="h c">${t}</div>`).join('')+rows.map(r=>`<div class="h">${r[0]}</div>`+r[1].map(v=>`<div class="cell" title="${v} detections" style="background:${v?`color-mix(in srgb,var(--rf-bad) ${v*18}%,var(--rf-surface-2))`:'var(--rf-surface-2)'};color:${v>2?'#fff':'var(--rf-muted)'}">${v||''}</div>`).join('')).join('');
  $('#caseTL').innerHTML=[['02:41','var(--rf-warn)','Settlement account edited on MID ••7731 (rm.user01)'],['02:44','var(--rf-faint)','New device registered · Android · 41.218.x.x'],['06:12','var(--rf-bad)','Trigger Selected · GHS 48,210.55 · no checker'],['08:09','var(--rf-accent)','CR-02 fired · case opened'],['08:16','var(--rf-info)','Settlement hold approved (H. Cobblah)'],['08:44','var(--rf-sea)','Root cause: no server-side RBAC (Samson)'],['08:30','var(--rf-bad)','BoG CISD clock started'],['08:49','var(--rf-ok)','Session revoked · PB-07 step 3']].map(e=>`<div class="e" style="--c:${e[1]}"><span class="t">${e[0]}</span><span class="d"></span><div>${e[2]}</div></div>`).join('');
  $('#playbook').innerHTML=[['Contain: hold affected settlement',1],['Preserve audit evidence (hash-sealed)',1],['Revoke sessions (maker-checker)',1],['Verify bank change with merchant out-of-band',0],['Assess SIM swap / ATO vs insider',0],['Regulator notice (BoG CISD 24h)',0],['Lessons learned → F2, F6 remediation (Samson)',0]].map((s,i)=>`<label style="display:flex;gap:10px;align-items:center;padding:9px 4px;border-bottom:1px solid var(--rf-line);font-size:13px"><input type="checkbox" class="rw" ${s[1]?'checked':''}> <span class="faint mono">${i+1}</span> ${s[0]}</label>`).join('');
  $('#evidence').innerHTML=`<thead><tr><th>#</th><th>Item</th><th>SHA-256</th><th>Sealed</th></tr></thead><tbody>`+[['Audit stream extract 02:30–06:30','9f2c41…e41a','08:12'],['Entra sign-in log export','b71d0e…03c9','08:20'],['Settlement batch diff','44aa19…7f02','08:23'],['Session revocation record','c0ffee…91b4','08:49']].map((r,i)=>`<tr><td>${i+1}</td><td>${r[0]}</td><td class="mono faint">${r[1]}</td><td>${r[2]} <i class="ph ph-lock-simple ok-t"></i></td></tr>`).join('')+'</tbody>';
};
function renderQueue(){
  const v=$('#sevSeg .on').dataset.v;const L=ALERTS.filter(a=>!v||a.sev===v);
  $('#alertQueue').innerHTML=L.map(alertRow).join('');$('#aqCount').textContent=`${L.length} open`;
}
function renderThread(){
  $('#thread').innerHTML=THREAD.map((c,i)=>`<div class="cmt ${c.sys?'sys':''} ${c.internal?'internal':''}">${av(c.k)}<div class="body"><div class="meta"><b>${P[c.k].n}</b><span class="chip grey" style="height:18px">${P[c.k].r}</span>${c.internal?'<span class="chip warn" style="height:18px"><i class="ph ph-lock-simple"></i>Internal</span>':''}<span class="t" title="${new Date(Date.now()-c.m*60000).toISOString()}">${ago(c.m)}</span></div><p>${c.txt}</p>${c.att?`<div class="att">${c.att.map(a=>`<span class="chip acc"><i class="ph ph-file"></i>${a}</span>`).join('')}</div>`:''}<div class="reacts">${Object.entries(c.re||{}).map(([e,n])=>`<button class="react" data-re="${i}|${e}">${e} ${n}</button>`).join('')}<button class="react rw" data-re="${i}|👍">+ <i class="ph ph-smiley"></i></button></div></div></div>`).join('');
  $('#cmtN').textContent=THREAD.length;
}
let replyI=0;
function postComment(){
  const t=$('#cmtText').value.trim();if(!t)return toast('Write something first','ph-info','var(--rf-info)');
  const att=$('#attList').dataset.f?[$('#attList').dataset.f]:null;
  THREAD.push({k:ME,m:0,internal:$('#internalChk').checked,txt:h(t).replace(/@([A-Z][a-z]+ [A-Z][a-z]+)/g,'<span class="mention">@$1</span>').replace(/\n/g,'<br>'),att});
  $('#cmtText').value='';$('#attList').innerHTML='';delete $('#attList').dataset.f;renderThread();
  toast('Comment posted','ph-chat-circle-text','var(--rf-ok)','Audit entry #'+(48212+THREAD.length)+' appended to hash chain');
  if(replyI<REPLIES.length){const r=REPLIES[replyI++];setTimeout(()=>{$('#typing').innerHTML=`<span class="dots"><span></span><span></span><span></span></span>${P[r.k].n} is typing…`},900);
    setTimeout(()=>{$('#typing').innerHTML='';THREAD.push({k:r.k,m:0,txt:r.txt});THREAD.forEach(c=>c.m+=0);renderThread();toast(P[r.k].n+' replied','ph-chat-circle-dots','var(--rf-accent)')},3600)}
}

/* ---------- LOGS ---------- */
const LSRC=['swiftlane-admin','auth-iam','emergent-connector','waf','settlement-engine','wallet-ova','pos-mdm','money-monitor','export-guard'];
const LT=[
  ['INFO','auth-iam',()=>`Admin login success user=${pick(['soc.user01','finance.user01','finance.user02','admin.user01'])} mfa=WebAuthn geo=Accra,GH`],
  ['INFO','emergent-connector',()=>`webhook settlement.completed verified hmac=ok nonce=${hex(8)} latency=${40+ri(60)}ms`],
  ['INFO','waf',()=>`GET /api/v2/transactions 200 ${20+ri(80)}ms src=41.${66+ri(30)}.x.x`],
  ['AUDIT','swiftlane-admin',()=>`VIEW Transactions/MoMo user=support.user01 filters=status:failed rows=${50+ri(200)}`],
  ['WARN','waf',()=>`rate-limit 429 /api/v2/merchants/{id} src=102.176.x.x count=${30+ri(60)}/min`],
  ['ERROR','emergent-connector',()=>`HMAC signature mismatch webhook=payout.reversed nonce=${hex(8)} → rejected`],
  ['INFO','settlement-engine',()=>`T+1 file generated partner=PB-02 rows=${300+ri(40)} sha256=${hex(6)}…`],
  ['WARN','pos-mdm',()=>`terminal TID ••${ri(9000)+1000} last check-in ${7+ri(9)}d ago apk=4.2.${ri(3)}`],
  ['INFO','wallet-ova',()=>`Fund Wallet GHS ${fmt(500+ri(9000))} merchant=MID ••${1000+ri(8999)} checker=pending`],
  ['CRIT','money-monitor',()=>`FUND_WALLET GHS ${fmt(50000+ri(30000))} without checker actor=finance.user01 rule=CR-03`],
  ['WARN','export-guard',()=>`Bulk export ${5000+ri(14000)} rows module=Transactions/MoMo user=support.user01 reason=none`],
  ['ERROR','settlement-engine',()=>`SFTP delivery failed partner=PB-03 auth=denied attempt=${1+ri(6)}`],
  ['INFO','auth-iam',()=>`token refresh session=${hex(6)} idle=${ri(14)}m`]
];
function ri(n){return Math.floor(Math.random()*n)} function pick(a){return a[ri(a.length)]} function hex(n){return [...Array(n)].map(()=>'0123456789abcdef'[ri(16)]).join('')}
let LOGS=[],LOGSEQ=0,liveTail=true,selLog=null;
function mkLog(d=new Date(),bias){const w=bias??Math.random();const t=LT[w<.62?ri(4)+(ri(2)?0:4):ri(LT.length)];return {id:++LOGSEQ,t:d,lv:t[0],s:t[1],m:t[2](),rid:'req_'+hex(10),tr:'trace_'+hex(10),host:'ip-10-0-'+ri(9)+'-'+ri(250)}}
if(!window.SL)for(let i=0;i<80;i++)LOGS.unshift(mkLog(new Date(Date.now()-(80-i)*4100)));
BUILD.logs=()=>{$('#lgSrc').innerHTML='<option value="">All sources</option>'+LSRC.map(s=>`<option>${s}</option>`).join('');renderLogs();showLog(LOGS.find(l=>l.lv==='ERROR')||LOGS[0])};
function logFilter(){const s=$('#lgSrc').value,l=$('#lgLv').value,q=$('#lgSearch').value.toLowerCase();return LOGS.filter(x=>(!s||x.s===s)&&(!l||x.lv===l)&&(!q||(x.m+x.s).toLowerCase().includes(q)))}
function renderLogs(){if(!built.logs)return;const L=logFilter();$('#logList').innerHTML=L.slice(0,160).map(x=>`<div class="logline ${selLog===x.id?'sel':''}" data-log="${x.id}"><span class="t">${nowT(x.t)}</span><span class="s">${x.s}</span><span><span class="lv ${x.lv}">${x.lv}</span></span><span class="m">${h(x.m)}</span></div>`).join('');$('#lgCount').textContent=fmt(1241+LOGSEQ)+' logs';}
function showLog(x){if(!x)return;selLog=x.id;
  const j={timestamp:x.t.toISOString(),service:x.s,level:x.lv,message:x.m,request_id:x.rid,trace_id:x.tr,host:x.host,env:'production',tenant:'swiftlane',hash_prev:hex(16)+'…',hash_self:hex(16)+'…'};
  const js=JSON.stringify(j,null,2).replace(/"(\w+)":/g,'<span class="jk">"$1"</span>:').replace(/: "([^"]*)"/g,': <span class="js">"$1"</span>');
  $('#logDetail').innerHTML=`<dl class="kv" style="margin-bottom:12px"><dt>Service</dt><dd>${x.s}</dd><dt>Level</dt><dd><span class="lv ${x.lv}">${x.lv}</span></dd><dt>Timestamp</dt><dd class="mono">${x.t.toISOString().replace('T',' ').slice(0,23)}Z</dd><dt>Request ID</dt><dd class="mono">${x.rid}</dd><dt>Trace ID</dt><dd class="mono">${x.tr}</dd></dl><div class="cap" style="margin-bottom:6px">Message</div><p style="margin:0 0 12px;font-size:13px">${h(x.m)}</p><div class="tabs"><button class="on">JSON</button><button>Raw</button></div><pre class="json">${js}</pre><div style="display:flex;gap:8px;margin-top:12px"><button class="btn primary" onclick="toast('Trace opened','ph-path','var(--rf-accent)','${x.tr} · 7 spans · 412ms')"><i class="ph ph-path"></i>View in traces</button><button class="btn" onclick="navigator.clipboard?.writeText('${x.rid}');toast('Copied request ID','ph-copy')"><i class="ph ph-copy"></i>Copy</button><button class="btn rw" onclick="toast('Detection rule draft created','ph-magic-wand','var(--rf-sea)','From log pattern · needs review')"><i class="ph ph-magic-wand"></i>Make rule</button></div>`;
  $$('.logline').forEach(e=>e.classList.toggle('sel',+e.dataset.log===x.id));}
function renderMiniLog(){const q=($('#miniFilter')?.value||'').toLowerCase();$('#miniLog').innerHTML=LOGS.filter(x=>!q||(x.m+x.s).toLowerCase().includes(q)).slice(0,13).map(x=>`<div><span class="faint">${nowT(x.t)}</span><span style="color:var(--rf-a300)">${x.s.slice(0,13)}</span><span class="${x.lv==='ERROR'||x.lv==='CRIT'?'bad-t':x.lv==='WARN'?'warn-t':''}">${h(x.m)}</span></div>`).join('')}

/* ---------- IDENTITY ---------- */
BUILD.identity=()=>{
  $('#idKpis').innerHTML=[
    kpi({l:'MFA coverage',ic:'ph-fingerprint',v:'61%',s:'enforced at IdP',d:wave(30,50,6,6).map((v,i)=>v+i*.4),c:'var(--rf-c-teal)',dl:'+19%',dn:'since F3 fix'}),
    kpi({l:'Privileged users',ic:'ph-crown',v:'14',s:'Admin + Finance',d:wave(30,13,2,12),c:'var(--rf-c-sky)',dl:'+2',dc:'var(--rf-warn)'}),
    kpi({l:'SoD conflicts open',ic:'ph-git-diff',v:'6',d:wave(30,7,2,16),c:'var(--rf-bad)',dl:'-2',di:'ph-trend-down'}),
    kpi({l:'Dormant > 90 days',ic:'ph-moon',v:'9',s:'3 external',d:wave(30,10,3,22),c:'var(--rf-warn)',dl:'-5',di:'ph-trend-down'})
  ].join('');
  const users=['rm.user01 · RM','finance.user01 · Finance','admin.user01 · Admin','support.user01 · Support','bdm.user01 · BDM','finance.user02 · Finance'];
  const acts=['Create merchant','Edit settlement a/c','Trigger settlement','Fund wallet','Approve funding','Assign Admin role'];
  const M=[[2,2,2,0,0,0],[0,0,1,2,2,0],[2,1,1,1,0,2],[0,0,0,1,0,0],[1,0,0,0,0,0],[0,0,1,2,2,0]];
  $('#sodHm').style.gridTemplateColumns='130px repeat(6,1fr)';
  $('#sodHm').innerHTML='<div></div>'+acts.map(a=>`<div class="h c" style="font-size:9.5px">${a}</div>`).join('')+users.map((u,i)=>`<div class="h" style="text-transform:none;font-size:11.5px;color:var(--rf-text)">${u}</div>`+M[i].map((v,j)=>`<div class="cell" data-sod="${u}|${acts[j]}|${v}" style="background:${v===2?'color-mix(in srgb,var(--rf-bad) 70%,transparent)':v===1?'color-mix(in srgb,var(--rf-warn) 55%,transparent)':'var(--rf-line)'};color:#fff">${v===2?'<i class="ph ph-x"></i>':v===1?'!':''}</div>`).join('')).join('');
  const roles=[['Administrator',6,'var(--rf-bad)'],['Finance',8,'var(--rf-warn)'],['Support',11,'var(--rf-info)'],['Relationship Manager',7,'var(--rf-c-peri)'],['BDM',4,'var(--rf-c-peri)'],['Merchant',612,'var(--rf-c-teal)'],['Sub-Merchant',1490,'var(--rf-c-teal)'],['Partner Bank',9,'var(--emergent)']];
  $('#roleBars').innerHTML=roles.map(r=>`<div style="margin-bottom:9px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${r[0]}</span><b>${fmt(r[1])}</b></div><div class="bar"><span style="width:${Math.max(3,Math.log10(r[1]+1)/3.3*100)}%;--c:${r[2]}"></span></div></div>`).join('')+'<div class="faint" style="font-size:11px">Log scale · internal and external users share one console (F11)</div>';
  $('#signins').innerHTML=`<thead><tr><th>User</th><th>Signal</th><th>From</th><th>Time</th><th>Risk</th></tr></thead><tbody>`+[['rm.user01','New device + money action','Accra → Lagos (impossible travel)','02:44','bad'],['support.user01','Login 21:41, export 21:47','Accra','21:41','warn'],['admin.user01','No MFA (legacy local acct)','Kumasi','09:12','warn'],['pb03.ops','6 failed logins / 10 min','unknown ASN','05:03','bad'],['finance.user01','After-hours funding','Tema','23:18','warn']].map(r=>`<tr><td><b>${r[0]}</b></td><td>${r[1]}</td><td class="muted">${r[2]}</td><td class="mono">${r[3]}</td><td><span class="chip ${r[4]}">${r[4]==='bad'?'High':'Medium'}</span></td></tr>`).join('')+'</tbody>';
  $('#bola').innerHTML=`<thead><tr><th>Test</th><th>Role</th><th>Result</th><th>Last run</th></tr></thead><tbody>`+[['GET other merchant /transactions','Merchant','Pass','06 Nov'],['Sub-merchant reads parent settlement','Sub-Merchant','Fail','06 Nov'],['Partner bank lists other bank files','Partner Bank','Pass','06 Nov'],['Merchant user calls /users','Merchant','Pass','06 Nov'],['Export of another tenant via filter','Sub-Merchant','Needs Review','—']].map(r=>`<tr><td>${r[0]}</td><td>${r[1]}</td><td><span class="chip ${r[2]==='Pass'?'ok':r[2]==='Fail'?'bad':'grey'}">${r[2]}</span></td><td class="muted">${r[3]}</td></tr>`).join('')+'</tbody>';
};

/* ---------- COMPLIANCE ---------- */
BUILD.compliance=()=>{
  const F=[['ISO 27001:2022',94,'var(--rf-c-teal)','Certified May 2026 · S1 readiness'],['SOC 2 Type II',86,'var(--rf-c-sky)','Obs. day 70/181 · 4 exceptions'],['PCI DSS v4.0.1',58,'var(--rf-c-peri)','SAQ-D · 12 reqs'],['BoG CISD',71,'var(--rf-warn)','Next return 15 Dec'],['Act 843 (DPA)',66,'var(--emergent)','DPC reg. renewed']];
  $('#rings').innerHTML=F.map((f,i)=>`<div class="ring" ${i<2?`data-go="${i?'soc2':'iso'}"`:''}>${ring(f[1],f[2])}<b>${f[0]}</b><small>${f[3]}</small></div>`).join('');
  const ctrls=['Central audit logging','Maker-checker','MFA & session','Export control','Data masking','Change mgmt','Vendor (Emergent)','Crypto & keys','Backup / DR','Access reviews'];
  const fw=['ISO','SOC 2','PCI','BoG','Act 843'];
  const S=[[0,0,0,0,1],[0,0,1,0,3],[1,1,1,1,3],[1,1,3,1,1],[2,2,2,2,2],[1,1,1,1,3],[1,1,1,0,1],[2,2,1,2,3],[1,1,1,1,3],[2,2,2,2,3]];
  const lab=['Gap','Partial','Met','N/A'],col=['var(--rf-bad)','var(--rf-warn)','var(--rf-ok)','var(--rf-line)'];
  $('#mapHm').style.gridTemplateColumns='150px repeat(5,1fr)';
  $('#mapHm').innerHTML='<div></div>'+fw.map(f=>`<div class="h c">${f}</div>`).join('')+ctrls.map((c,i)=>`<div class="h" style="text-transform:none;font-size:12px;color:var(--rf-text)">${c}</div>`+S[i].map((v,j)=>`<div class="cell" title="${c} × ${fw[j]}: ${lab[v]}" style="background:color-mix(in srgb,${col[v]} ${v===3?100:42}%,transparent);color:${v===3?'var(--rf-faint)':'var(--rf-text)'};font-size:11px">${lab[v]}</div>`).join('')).join('');
  $('#annex').innerHTML=[['Organizational',37,32,'var(--rf-c-teal)'],['People',8,7,'var(--rf-c-sky)'],['Physical',14,14,'var(--rf-c-peri)'],['Technological',34,29,'var(--rf-warn)']].map(a=>`<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${a[0]}</span><span><b>${a[2]}</b><span class="faint"> / ${a[1]}</span></span></div><div class="bar"><span style="width:${a[2]/a[1]*100}%;--c:${a[3]}"></span></div></div>`).join('');
  $('#pbc').innerHTML=`<thead><tr><th>Request</th><th>Owner</th><th>Due</th></tr></thead><tbody>`+[['Admin user list + roles (sample 25)','ae','14 Nov','warn'],['Change tickets Q3 w/ approvals','sp','18 Nov','ok'],['Wallet funding approvals sample','yb','12 Nov','bad'],['Emergent SOC 2 bridge letter','ae','30 Nov','ok']].map(r=>`<tr><td>${r[0]}</td><td><div class="who">${av(r[1],1)}<small>${P[r[1]].n.split(' ')[0]}</small></div></td><td><span class="chip ${r[3]}">${r[2]}</span></td></tr>`).join('')+'</tbody>';
};

/* ---------- REMEDIATION ---------- */
BUILD.remediation=()=>{
  const st=['Open','In progress','Fix ready','Retest','Closed'];
  const cnt=s=>FIND.filter(f=>f.st===s).length;
  $('#remPipe').innerHTML=[['Detected','14 findings','ok'],['Triage',`${14} owned`,'ok'],['Fix',`${cnt('In progress')+cnt('Open')} in progress`,'run'],['Retest',`${cnt('Retest')+cnt('Fix ready')} queued`,'wait'],['Evidence',`${FIND.reduce((a,f)=>a+f.ev,0)} items`,'wait'],['Closed',`${cnt('Closed')} closed`,'wait']].map(s=>`<div class="st ${s[2]==='ok'?'':s[2]}"><span class="c"><i class="ph${s[2]==='ok'?'-bold ph-check':s[2]==='run'?' ph-circle-notch':' ph-circle-dashed'}"></i></span><b>${s[0]}</b><small>${s[1]}</small></div>`).join('');
  renderRem();
  areaChart('burn',{left:28,labels:['Sep 15','Sep 29','Oct 06','Oct 13','Oct 20','Oct 27','Nov 03','Nov 09','Nov 17','Nov 24','Dec 01','Dec 15'],ymax:16,series:[{n:'Actual',c:'var(--rf-accent)',data:[14,14,13,13,12,11,10,9]},{n:'Plan',c:'var(--rf-faint)',fill:false,dash:1,w:1.2,data:[14,13,12,11,10,9,8,7,6,4,2,0]}].map(s=>({...s,data:s.data.concat(Array(12-s.data.length).fill(null))}))});
  const ow={};FIND.forEach(f=>{ow[f.own]=ow[f.own]||[0,0];ow[f.own][0]++;if(f.st==='Closed')ow[f.own][1]++});
  $('#byOwner').innerHTML=Object.entries(ow).map(([k,v])=>`<div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">${av(k,1)}<div style="flex:1"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${P[k].n}</span><span class="faint">${v[1]}/${v[0]}</span></div><div class="bar"><span style="width:${v[1]/v[0]*100}%;--c:var(--rf-ok)"></span></div></div></div>`).join('');
};
function renderRem(){const v=$('#remSeg .on').dataset.v;
  $('#remTbl').innerHTML=`<thead><tr><th>ID</th><th>Finding</th><th>Risk</th><th>Owner</th><th>Target</th><th>Status</th><th>Progress</th><th class="num">Evidence</th></tr></thead><tbody>`+FIND.filter(f=>!v||f.sev===v).map(f=>`<tr class="click" data-find="${f.id}"><td class="mono"><b>${f.id}</b></td><td style="white-space:normal;min-width:240px"><b style="font-size:12.8px">${f.t}</b><div class="faint" style="font-size:11px">${f.map}</div></td><td><span class="chip ${sevC[f.sev]}">${f.sev}</span></td><td><div class="who">${av(f.own,1)}<small>${P[f.own].n.split(' ')[0]}</small></div></td><td class="mono">${f.due.slice(5)}</td><td><span class="chip ${f.st==='Closed'?'ok':f.st==='Open'?'bad':f.st==='Retest'||f.st==='Fix ready'?'info':'warn'}">${f.st}</span></td><td style="min-width:110px"><div class="bar"><span style="width:${f.pct}%;--c:${f.pct===100?'var(--rf-ok)':'var(--rf-accent)'}"></span></div><small class="faint">${f.pct}%</small></td><td class="num">${f.ev?`<i class="ph ph-paperclip"></i> ${f.ev}`:'<span class="chip grey">Needs Review</span>'}</td></tr>`).join('')+'</tbody>';}

/* ---------- CHANGES ---------- */
BUILD.changes=()=>{
  $('#chKpis').innerHTML=[
    kpi({l:'Deploy success rate',v:'96.4%',s:'30d',d:wave(30,95,2,4),c:'var(--rf-ok)',dl:'+1.2%'}),
    kpi({l:'Total deployments',v:'56',s:'30d',d:wave(30,8,3,8),c:'var(--rf-c-sky)',dl:'+9'}),
    kpi({l:'Blocked by security gates',v:'4',d:wave(30,3,2,10),c:'var(--rf-bad)',dl:'SAST ×2 · secrets ×1 · SCA ×1',di:'ph-shield-warning',dc:'var(--rf-bad)',dn:''}),
    kpi({l:'Emergency changes',v:'2',s:'retro-approved',d:wave(30,2,1,13),c:'var(--rf-warn)',dl:'-1',di:'ph-trend-down'})
  ].join('');
  $('#depPipe').innerHTML=[['Code push','1m 12s','ok'],['SAST','2m 40s','ok'],['SCA + secrets','58s','ok'],['Build','2m 05s','ok'],['DAST (staging)','6m 21s','run'],['CAB approval','pending','wait'],['Deploy prod','—','wait'],['Health check','—','wait']].map(s=>`<div class="st ${s[2]==='ok'?'':s[2]}"><span class="c"><i class="ph${s[2]==='ok'?'-bold ph-check':s[2]==='run'?' ph-circle-notch':' ph-circle-dashed'}"></i></span><b>${s[0]}</b><small>${s[1]}</small></div>`).join('');
  $('#depTbl').innerHTML=`<thead><tr><th>ID</th><th>Service</th><th>Env</th><th>Status</th><th>Version</th><th>Ticket</th><th>By</th><th>Time</th></tr></thead><tbody>`+[['#DEP-1347','merchant-portal','Production','ok','v3.14.1','CHG-2310','sp','2m'],['#DEP-1346','settlement-engine','Production','ok','v2.9.0','CHG-2307','sp','15m'],['#DEP-1345','emergent-connector','Production','ok','v1.6.3','CHG-2305','ka','1h'],['#DEP-1344','admin-console','Staging','ok','v5.2.0-rc1','CHG-2304','sp','3h'],['#DEP-1343','wallet-ova','Production','bad','v1.8.2','CHG-2301','sp','4h'],['#DEP-1342','export-guard','Production','ok','v0.4.0','CHG-2299','ae','6h']].map(r=>`<tr><td class="mono">${r[0]}</td><td><b>${r[1]}</b></td><td>${r[2]}</td><td><span class="chip ${r[3]}">${r[3]==='ok'?'Success':'Failed'}</span></td><td class="mono">${r[4]}</td><td class="mono faint">${r[5]}</td><td><div class="who">${av(r[6],1)}<small>${P[r[6]].n.split(' ')[0]}</small></div></td><td class="faint">${r[7]} ago</td></tr>`).join('')+'</tbody>';
  $('#drift').innerHTML=[['Surcharge % changed · Makola Textiles','admin.user01 · 09:02','F7'],['Commission ratio · Partner Bank PB-02','admin.ops · Fri','F7'],['Settlement a/c · MID ••7731','rm.user01 · 02:41','F6'],['Role → Administrator · user new.user01','admin.user01 · Wed','F12']].map(r=>`<div class="alert-row" data-go="money"><div class="ai" style="background:color-mix(in srgb,var(--rf-bad) 16%,transparent);color:var(--rf-bad)"><i class="ph ph-git-diff"></i></div><div><b>${r[0]}</b><small>${r[1]} · no matching approved change</small></div><div class="r"><span class="chip acc">${r[2]}</span></div></div>`).join('');
};

/* ---------- POS / INFRA ---------- */
const AFRICA=[[-6,35.8],[3,37],[10,37.3],[11,33.5],[20,31],[25,31.6],[32,31.5],[34,28],[37,22],[39,16],[43,12],[51,11.8],[48,5],[42,-1],[40,-10],[40.5,-15],[35,-24],[32.5,-28.5],[27,-33.8],[20,-34.8],[18,-32],[15,-27],[12,-17],[13,-11],[12,-5],[9,-1],[9.5,4],[6,4.3],[2,6.3],[-3,5],[-7.5,4.4],[-11,6.8],[-13,9],[-16.5,12.5],[-17.3,14.7],[-16,19],[-17,21],[-13,27.7],[-10,30],[-9.5,32.5]];
const EUROPE=[[-9.5,37],[-9,43.7],[-1.5,43.5],[-4.5,48.5],[2,51],[8,54],[10,57.5],[14,54],[20,54.5],[28,56],[30,46],[28,41],[24,40],[22,37],[16,38],[18,40],[13,42.5],[12,44.5],[8,44],[3,43.3],[0,39],[-2,36.7],[-5.5,36]];
const ARAB=[[35,30],[36,34],[44,37],[48,30],[51,24],[56,25],[59,22.5],[55,17],[43,12.5],[39.5,16],[35,28]];
const MADA=[[44,-25],[47,-25],[50,-15.5],[49.3,-12],[44,-16.5],[43.3,-22]];
function inPoly(x,y,p){let c=false;for(let i=0,j=p.length-1;i<p.length;j=i++){const[xi,yi]=p[i],[xj,yj]=p[j];if((yi>y)!=(yj>y)&&x<(xj-xi)*(y-yi)/(yj-yi)+xi)c=!c}return c}
function renderMapInto(id){
  const el=$('#'+id),W=el.clientWidth||700,H=420,lon0=-22,lon1=62,lat0=-37,lat1=64;
  const sx=W/(lon1-lon0),sy=H/(lat1-lat0),s=Math.min(sx,sy),ox=(W-(lon1-lon0)*s)/2;
  const P2=(lo,la)=>[ox+(lo-lon0)*s,(lat1-la)*s];
  let dots='';const step=1.25;
  for(let lo=lon0;lo<=lon1;lo+=step)for(let la=lat0;la<=lat1;la+=step){if([AFRICA,EUROPE,ARAB,MADA].some(p=>inPoly(lo,la,p))){const[x,y]=P2(lo,la);dots+=`<circle class="mdot" cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${Math.max(1.1,s*.42)}"/>`}}
  const N=[['Accra · Primary DC','-0.19','5.6','Core + DB primary · 12 nodes','var(--rf-c-teal)'],['Kumasi · DR site','-1.62','6.69','Warm standby · RPO 15m','var(--rf-c-sky)'],['Emergent edge · af-south','28','-26','External · mTLS','var(--emergent)'],['EU-West · SIEM & backups','8.7','50.1','Immutable backups · WORM','var(--rf-c-peri)']];
  const pts=N.map(n=>P2(+n[1],+n[2]));
  const arcs=[[0,1],[0,2],[0,3],[2,3]].map(([a,b])=>{const[x1,y1]=pts[a],[x2,y2]=pts[b];const mx=(x1+x2)/2,my=Math.min(y1,y2)-Math.abs(x2-x1)*.35-30;return `<path class="arc" d="M${x1} ${y1}Q${mx} ${my} ${x2} ${y2}" style="stroke:${N[b][4]}"/>`}).join('');
  const nodes=pts.map((p,i)=>`<g class="mnode"><circle class="halo" cx="${p[0]}" cy="${p[1]}" r="9" style="stroke:${N[i][4]}"/><circle cx="${p[0]}" cy="${p[1]}" r="4.5" style="fill:${N[i][4]}"/></g>`).join('');
  // terminal clusters in Ghana
  const tc=[[-0.2,5.6,40],[-1.6,6.7,22],[-0.85,9.4,9],[-1.75,4.9,12],[0.47,6.6,7]].map(t=>{const[x,y]=P2(t[0],t[1]);return `<circle cx="${x}" cy="${y}" r="${2+t[2]/8}" style="fill:var(--rf-warn)" opacity=".35"/>`}).join('');
  el.innerHTML=`<svg viewBox="0 0 ${W} ${H}">${dots}${tc}${arcs}${nodes}</svg>`+N.map((n,i)=>`<div class="mlabel" style="left:${pts[i][0]}px;top:${pts[i][1]}px;transform:${['translate(14px,-20%)','translate(calc(-100% - 14px),-80%)','translate(14px,-50%)','translate(14px,-50%)'][i]}" title="${n[3]}"><b><span class="dot" style="color:${n[4]}"></span> ${n[0]}</b><span class="faint">${n[3]}</span></div>`).join('');
}
BUILD.pos=()=>{renderMapInto('map');resInto('');
  $('#posKpis').innerHTML=[
    kpi({l:'Fleet compliance',ic:'ph-seal-check',v:'91.8%',d:wave(30,90,2,3),c:'var(--rf-ok)',dl:'+0.6%'}),
    kpi({l:'No check-in > 7 days',ic:'ph-clock-countdown',v:'41',d:wave(30,40,6,5),c:'var(--rf-warn)',dl:'+5',dc:'var(--rf-warn)'}),
    kpi({l:'APK hash mismatch',ic:'ph-fingerprint-simple',v:'3',s:'suspend pending',d:wave(30,2,2,9,.1),c:'var(--rf-bad)',dl:'+2',dc:'var(--rf-bad)'}),
    kpi({l:'Re-assigned (7d)',ic:'ph-arrows-clockwise',v:'12',d:wave(30,10,4,7),c:'var(--rf-sea)',dl:'-3',di:'ph-trend-down'})
  ].join('');
  renderPos();
};
const TERMS=Array.from({length:14},(_,i)=>{const r=rng((i+3)*104729);r();r();const bad=i===2||i===7||i===11,stale=i%4===1;return {tid:'TID ••'+(1000+Math.floor(r()*8999)),bank:['PB-01','PB-02','PB-03'][i%3],m:MERCH[i%MERCH.length],apk:bad?'4.1.9':'4.2.'+(i%3),hash:!bad,ci:stale?`${8+Math.floor(r()*12)}d ago`:`${1+Math.floor(r()*50)}m ago`,stale,root:i===7,geo:['Accra','Kumasi','Tamale','Takoradi','Ho'][i%5]}});
function renderPos(){const f=$('#posFilter').value;
  $('#posTbl').innerHTML=`<thead><tr><th>Terminal</th><th>Partner bank</th><th>Merchant</th><th>Location</th><th>APK</th><th>Hash</th><th>Last check-in</th><th>Tamper</th><th></th></tr></thead><tbody>`+TERMS.filter(t=>!f||(f==='bad'&&(!t.hash||t.root))||(f==='stale'&&t.stale)).map(t=>`<tr><td class="mono"><b>${t.tid}</b></td><td>${t.bank}</td><td>${t.m}</td><td>${t.geo}</td><td class="mono">${t.apk}</td><td>${t.hash?'<span class="chip ok">Match</span>':'<span class="chip bad">Mismatch</span>'}</td><td class="${t.stale?'warn-t':''}">${t.ci}</td><td>${t.root?'<span class="chip bad">Rooted</span>':'<span class="faint">—</span>'}</td><td>${!t.hash||t.root?`<button class="btn sm danger rw" data-suspend="${t.tid}">Suspend…</button>`:''}</td></tr>`).join('')+'</tbody>';}

/* ---------- ACCOUNT ---------- */
BUILD.account=()=>{
  $('#mfa').innerHTML=[['ph-key','YubiKey 5C NFC','WebAuthn · primary','ok','Added 02 Sep'],['ph-device-mobile','Authenticator app','TOTP · fallback','ok','Added 02 Sep'],['ph-chat-text','SMS OTP','Disabled by policy','grey','SIM-swap risk']].map(m=>`<div class="srow"><span class="svc"><span class="ic"><i class="ph ${m[0]}"></i></span></span><div style="flex:1"><b style="font-size:12.8px">${m[1]}</b><div class="faint" style="font-size:11px">${m[2]} · ${m[4]}</div></div><span class="chip ${m[3]}">${m[3]==='ok'?'Active':'Off'}</span></div>`).join('')+'<button class="btn mt rw" style="width:100%;justify-content:center"><i class="ph ph-plus"></i>Register security key</button>';
  renderSess();
};
let SESS=[['This device','Chrome 129 · macOS','Accra, GH','Now',1],['Laptop · SOC-04','Edge 128 · Windows 11','Accra, GH','2h ago',0],['Mobile','Safari · iOS 18','Tema, GH','Yesterday',0]];
function renderSess(){$('#sessTbl').innerHTML=`<thead><tr><th>Session</th><th>Client</th><th>Location</th><th>Last active</th><th></th></tr></thead><tbody>`+SESS.map((s,i)=>`<tr><td><b>${s[0]}</b> ${s[4]?'<span class="chip ok">Current</span>':''}</td><td>${s[1]}</td><td>${s[2]}</td><td class="muted">${s[3]}</td><td>${s[4]?'':`<button class="btn sm danger" data-revoke="${i}">Revoke</button>`}</td></tr>`).join('')+'</tbody>'}


/* ===================== HELPERS (shared) ===================== */
const TB=(head,rows)=>`<thead><tr>${head.map(x=>`<th${x.startsWith('#')?' class="num"':''}>${x.replace(/^#/,'')}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody>`;
const who=(k,short)=>`<div class="who">${av(k,1)}<div><b>${short?P[k].n.split(' ')[0]:P[k].n}</b>${short?'':`<small>${P[k].r}</small>`}</div></div>`;
const rag=r=>`<span class="chip ${r==='G'?'ok':r==='A'?'warn':'bad'}">${r==='G'?'On track':r==='A'?'At risk':'Off track'}</span>`;
const pbar=(p,c)=>`<div style="min-width:90px"><div class="bar"><span style="width:${p}%;--c:${c||(p>=100?'var(--rf-ok)':'var(--rf-accent)')}"></span></div><small class="faint">${p}%</small></div>`;
function auditLog(m){LOGS.unshift({id:++LOGSEQ,t:new Date(),lv:'AUDIT',s:'shield-ui',m,rid:'req_'+hex(10),tr:'trace_'+hex(10),host:'shield-ui'});renderLogs();if($('#v-overview.on'))renderMiniLog()}
const canApprove=()=>ME==='hc'||ME==='ta'||ME==='me';

/* ---------- MANAGEMENT CENTER ---------- */
const TEAMINFO={
  hc:['Platform Commander · ISMS owner','On duty · Accra HQ','ok',['Checker on all response actions','ISMS & risk owner (Clause 5.3)','Board security brief'],7],
  ta:['Executive sponsor · risk appetite','Board prep until 13:00','warn',['Signs SOC 2 management assertion','Chairs ISMS committee','BoG relationship'],3],
  sp:['Engineering · secure SDLC','Shipping CHG-2318 hotfix','ok',['F1 audit log · F2 maker-checker','Pipeline security gates','POS APK signing'],9],
  ot:['Delivery & remediation PMO','In sprint review','ok',['F1–F14 programme plan','Emergent connector hardening','Budget & milestones'],5],
  ae:['Compliance · ISO 27001 & SOC 2','Drafting BoG CISD notice','warn',['BoG CISD & Act 843','Auditor PBC queue','Policy attestations'],6]
};
let APPR=[
  {req:'ka',act:'Hold settlement',tgt:'MID ••7731 · GHS 48,2••',why:'INC-2026-0417 redirect pattern',age:'4m',sla:'15m',st:'pending'},
  {req:'sp',act:'Emergency change retro-approval',tgt:'CHG-2318 · server-side RBAC on /settlements/trigger',why:'Hotfix for INC-2026-0417',age:'22m',sla:'4h',st:'pending'},
  {req:'ad',act:'Break-glass unmask',tgt:'EVT-88412 · settlement a/c',why:'Verify against signed merchant letter',age:'31m',sla:'30m',st:'pending'},
  {req:'ka',act:'Suspend POS terminal',tgt:'TID ••4471 · APK hash mismatch',why:'CR-06 rooted device',age:'1h',sla:'1h',st:'pending'},
  {req:'sp',act:'Rotate client secret',tgt:'Emergent Payments OAuth client',why:'Scheduled 90-day rotation',age:'3h',sla:'24h',st:'pending'},
  {req:'ae',act:'Revoke entitlements',tgt:'Q4 access review · 14 entitlements',why:'Leavers + excess privilege',age:'5h',sla:'2d',st:'pending'}
];
BUILD.management=()=>{
  $('#mgKpis').innerHTML=[
    kpi({l:'TPV today',ic:'ph-coins',v:'GHS 4.82M',d:wave(30,40,8,31),c:'var(--rf-c-sky)',dl:'+7.4%',dn:'vs same day last week'}),
    kpi({l:'Transactions today',ic:'ph-arrows-left-right',v:'61,284',d:wave(30,60,10,32),c:'var(--rf-c-teal)',dl:'+3.1%'}),
    kpi({l:'Active merchants',ic:'ph-storefront',v:'2,102',s:'612 + 1,490 sub',d:wave(30,50,3,33).map((v,i)=>v+i*.3),c:'var(--rf-c-peri)',dl:'+38',dn:'this month'}),
    kpi({l:'Settlement T+1 SLA',ic:'ph-bank',v:'98.7%',d:wave(30,98,1,34),c:'var(--rf-warn)',dl:'-0.6%',di:'ph-trend-down',dc:'var(--rf-warn)',dn:'PB-03 SFTP failure'})
  ].join('');
  $('#team').innerHTML=['hc','ta','sp','ot','ae'].map(k=>{const t=TEAMINFO[k];return `<div class="lead ${k==='hc'?'cmd':''}">${k==='hc'?'<span class="chip acc cmdtag"><i class="ph-fill ph-star"></i>Commander</span>':''}<div style="display:flex;gap:10px;align-items:center">${av(k)}<div style="min-width:0"><b>${P[k].n}</b><small>${P[k].r}</small></div></div><div class="faint" style="font-size:11.5px;margin:8px 0 6px;display:flex;align-items:center;gap:6px"><span class="dot ${t[2]}-t"></span>${t[1]}</div><div class="muted" style="font-size:12px;font-weight:700">${t[0]}</div><ul>${t[3].map(x=>`<li>${x}</li>`).join('')}</ul><div style="display:flex;gap:6px;align-items:center;margin-top:auto"><span class="chip grey">${t[4]} open items</span><button class="btn sm" style="margin-left:auto" data-msg="${k}"><i class="ph ph-chat-circle-text"></i>Message</button></div></div>`}).join('');
  renderAppr();
  $('#govCal').innerHTML=[['10 Nov','ISMS committee (weekly)','Chair: Henry Cobblah','ta'],['12 Nov','SOC 2 PBC batch #4 due','Henry Cobblah','ae'],['15 Nov','F5/F12 retest window','Samson + iSolve','sp'],['20 Nov','Board risk committee','Henry Cobblah presenting','hc'],['15 Dec','SOC 2 interim sample pull #2','Meridian Assurance','ae'],['15 Dec','BoG CISD quarterly return','Henry Cobblah','ae'],['22 Jan','ISO internal audit — Annex A 8.x','Samson','ot'],['10 Feb','Management review (Clause 9.3)','Henry Cobblah','hc']].map(r=>`<div class="srow"><span class="datebox"><b>${r[0].split(' ')[0]}</b><small>${r[0].split(' ')[1]}</small></span><div style="flex:1;min-width:0"><b style="font-size:12.8px">${r[1]}</b><div class="faint" style="font-size:11px">${r[2]}</div></div>${av(r[3],1)}</div>`).join('');
  $('#projTbl').innerHTML=TB(['Project','Lead','Status','Progress','Due','#Budget used'],[
    ['Maker-checker for money movement','F2','sp','A',48,'28 Nov',52],['Central audit log + SIEM feed','F1','sp','G',62,'30 Nov',58],['SOC 2 Type II observation','—','ae','G',39,'28 Feb',35],['ISO 27001 surveillance readiness','—','ae','G',22,'May 27',18],['Emergent connector hardening (mTLS, HMAC v2)','F10','sp','A',71,'15 Dec',80],['Tenant isolation / BOLA fixes','F11','hc','A',30,'31 Jan',26],['POS APK integrity telemetry','F13','ot','R',8,'15 Feb',12]
  ].map(r=>`<tr><td style="white-space:normal;min-width:200px"><b>${r[0]}</b> ${r[1]!=='—'?`<span class="chip acc">${r[1]}</span>`:''}</td><td>${who(r[2],1)}</td><td>${rag(r[3])}</td><td>${pbar(r[4])}</td><td class="mono">${r[5]}</td><td class="num ${r[6]>r[4]+15?'warn-t':''}">${r[6]}%</td></tr>`));
  const RISKS=[['R1','Insider settlement fraud',4,5,'hc'],['R2','Emergent Payments outage',3,4,'ot'],['R3','Admin account takeover (SIM swap)',3,5,'sp'],['R4','Data leak via bulk export',3,4,'ae'],['R5','POS terminal tampering',2,3,'ot'],['R6','Regulatory notice missed',2,4,'ae']];
  let cells='';for(let l=5;l>=1;l--)for(let i=1;i<=5;i++){const s=l*i,c=s>=15?'var(--rf-bad)':s>=8?'var(--rf-warn)':'var(--rf-ok)';const here=RISKS.filter(r=>r[2]===l&&r[3]===i);cells+=`<div class="rc" style="background:color-mix(in srgb,${c} ${12+s*2}%,transparent)" title="L${l} × I${i} = ${s}">${here.map(r=>`<span class="rdot">${r[0]}</span>`).join('')}</div>`}
  $('#rr').innerHTML=cells;
  $('#rrList').innerHTML=RISKS.map(r=>`<span><b style="margin:0;padding:0;width:24px">${r[0]}</b>${r[1]}<b>${r[2]*r[3]}</b></span>`).join('')+'<span class="faint" style="font-size:11px">Rows = likelihood, columns = impact</span>';
  $('#actTbl').innerHTML=TB(['#','Decision / action','Owner','Due','Status'],[
    ['A-41','Bring F2 maker-checker forward to 28 Nov; park merchant-portal redesign one sprint','ot','28 Nov','In progress'],['A-42','Server-side RBAC on all settlement endpoints (not just UI hiding)','sp','12 Nov','In progress'],['A-43','Credit merchant from float if redirect is confirmed; recover later','yb','On confirmation','Pending'],['A-44','Add Emergent right-to-audit clause at renewal (ISO OFI-05)','ae','31 Dec','Open'],['A-45','Quarterly SIM-swap check on staff MFA numbers with MTN/Telecel','hc','30 Nov','Open'],['A-39','Publish data retention schedule (F14)','ae','25 Oct','Done']
  ].map(r=>`<tr><td class="mono faint">${r[0]}</td><td style="white-space:normal;min-width:260px">${r[1]}</td><td>${who(r[2],1)}</td><td class="mono">${r[3]}</td><td><span class="chip ${r[4]==='Done'?'ok':r[4]==='Open'?'grey':r[4]==='Pending'?'warn':'info'}">${r[4]}</span></td></tr>`));
};
function renderAppr(){const p=APPR.filter(a=>a.st==='pending').length;$('#apprN').textContent=p+' pending';
  $('#apprTbl').innerHTML=TB(['Requested by','Action','Target','Age','Decision'],APPR.map((a,i)=>`<tr><td>${who(a.req,1)}</td><td style="white-space:normal;min-width:150px"><b>${a.act}</b><div class="faint" style="font-size:11px">${a.why}</div></td><td style="white-space:normal;min-width:150px" class="muted">${a.tgt}</td><td class="mono ${parseInt(a.age)>parseInt(a.sla)&&a.age.slice(-1)===a.sla.slice(-1)?'bad-t':''}">${a.age}<div class="faint" style="font-size:10.5px">SLA ${a.sla}</div></td><td>${a.st==='pending'?`<div style="display:flex;gap:6px"><button class="btn sm primary rw" data-appr="${i}|approve"><i class="ph ph-check"></i>Approve</button><button class="btn sm rw" data-appr="${i}|reject">Reject</button></div>`:`<span class="chip ${a.st==='approved'?'ok':'bad'}">${a.st==='approved'?'Approved':'Rejected'} · ${P[a.by].n.split(' ')[0]}</span>`}</td></tr>`))}

/* ---------- AI AUTOMATION ---------- */
let AUTOS=[['Hold settlement on redirect pattern','CR-02','Hold + open case','Commander',4,100,1],['Revoke session on impossible travel','HI-02','Revoke + notify user','Auto',12,100,1],['Enrich alert with merchant history','All alerts','Attach context pack','Auto',1840,99.6,1],['HMAC reject burst → purge nonce cache','HI-11','Purge + page Dev on-call','Auto',27,96.3,1],['Bulk export > 5k rows → require reason','HI-04','Block + ask reason','Auto',31,100,1],['Draft BoG CISD notice','Critical incident','Draft for Compliance','Compliance',2,100,1],['Suspend POS on APK hash mismatch','CR-06','MDM suspend','Commander',3,100,1],['Auto-close benign login alerts','HI-01 known device','Close with note','Auto',412,98.1,0]];
BUILD.ai=()=>{
  $('#aiKpis').innerHTML=[
    kpi({l:'Automations live',ic:'ph-robot',v:'24',s:'7 need a checker',d:wave(30,20,3,41),c:'var(--rf-accent)',dl:'+3'}),
    kpi({l:'Runs today',ic:'ph-lightning',v:'3,412',d:wave(30,60,12,42),c:'var(--rf-c-sky)',dl:'+12%'}),
    kpi({l:'Auto-contained alerts',ic:'ph-shield-check',v:'64.2%',d:wave(30,55,6,43).map((v,i)=>v+i*.3),c:'var(--rf-c-teal)',dl:'+5.1%'}),
    kpi({l:'Analyst hours saved',ic:'ph-clock-countdown',v:'41h',s:'per week',d:wave(30,35,6,44),c:'var(--rf-warn)',dl:'+6h'})
  ].join('');
  renderAutos();
  $('#modelTbl').innerHTML=TB(['Model','#Precision','#Recall','#Drift (PSI)','Trained','Status'],[['Fraud score v3.2','0.91','0.84','0.04','02 Nov','ok'],['Login anomaly v1.7','0.88','0.79','0.07','28 Oct','ok'],['Settlement redirect detector','0.95','0.71','0.02','15 Oct','ok'],['Export anomaly v1.1','0.76','0.83','0.14','12 Sep','warn'],['Merchant onboarding risk','0.81','0.77','0.22','30 Aug','bad']].map(r=>`<tr><td><b>${r[0]}</b></td><td class="num">${r[1]}</td><td class="num">${r[2]}</td><td class="num ${r[5]!=='ok'?r[5]+'-t':''}">${r[3]}</td><td class="mono faint">${r[4]}</td><td><span class="chip ${r[5]}">${r[5]==='ok'?'Healthy':r[5]==='warn'?'Watch drift':'Retrain'}</span></td></tr>`));
  renderAiReview();
  areaChart('autoChart',{labels:dayLabels(30),series:[{n:'Automated',c:'var(--rf-accent)',data:wave(30,110,25,45).map((v,i)=>v+i*1.2)},{n:'Analyst-handled',c:'var(--rf-c-teal)',data:wave(30,70,15,46).map((v,i)=>Math.max(20,v-i*.6))}]});
  $('#aiChips').innerHTML=['Summarise INC-2026-0417','How is Emergent doing?','ISO surveillance risks','SOC 2 exceptions','Wallet float status','Who approves what?'].map(q=>`<button class="react" data-ask="${q}">${q}</button>`).join('');
  CHAT=[{me:0,t:`Good morning, Henry. Overnight: <b>2 critical</b> alerts, INC-2026-0417 is open with settlement held, and the Emergent webhook HMAC rejects are above threshold. Ask me anything about the platform.`}];renderChat();
};
function renderAutos(){$('#autoTbl').innerHTML=TB(['Automation','Trigger','Action','Approval','#Runs 24h','#Success','On'],AUTOS.map((a,i)=>`<tr><td><b>${a[0]}</b></td><td class="mono faint">${a[1]}</td><td class="muted">${a[2]}</td><td>${a[3]==='Auto'?'<span class="chip grey">Auto</span>':`<span class="chip acc">${a[3]}</span>`}</td><td class="num">${fmt(a[4])}</td><td class="num ${a[5]<98?'warn-t':''}">${a[5]}%</td><td><button class="tg rw ${a[6]?'on':''}" data-auto="${i}" aria-label="toggle"></button></td></tr>`))}
let AIREV=[['Fraud score v3.2','MID ••2210 · new merchant, 6.1× peer volume day 3',0.87,'Hold settlement + KYB recheck'],['Login anomaly v1.7','pb03.ops · 6 failures then success from new ASN',0.79,'Force password reset + MFA re-enrol'],['Export anomaly v1.1','support.user01 · 18,442 rows at 21:47',0.72,'Open data-leak case'],['Settlement redirect detector','MID ••0915 · a/c change, no settle yet',0.64,'Watch 72h']];
function renderAiReview(){$('#aiReview').innerHTML=AIREV.map((r,i)=>`<div class="alert-row" style="cursor:default"><div class="ai" style="background:color-mix(in srgb,var(--rf-accent) 16%,transparent);color:var(--rf-a300)"><i class="ph ph-brain"></i></div><div style="min-width:0;flex:1"><b>${r[1]}</b><small>${r[0]} · score ${r[2]} · suggests: ${r[3]}</small><div style="display:flex;gap:6px;margin-top:6px">${r[4]?`<span class="chip ${r[4]==='Accepted'?'ok':'grey'}">${r[4]} by ${P[ME].n.split(' ')[0]}</span>`:`<button class="btn sm primary rw" data-airev="${i}|Accepted">Accept</button><button class="btn sm rw" data-airev="${i}|Overridden">Override</button>`}</div></div><div class="r"><b class="${r[2]>.8?'bad-t':'warn-t'}" style="font-family:Sora;font-size:16px">${Math.round(r[2]*100)}</b></div></div>`).join('')}
let CHAT=[];
const AIA=[
  [/0417|incident|redirect|settle/i,'INC-2026-0417: the settlement account on MID ••7731 was changed at 02:41 and <b>Trigger Selected</b> ran at 06:12 from the same session (rm.user01, RM). Settlement of GHS 48,2•• is <b>held</b>. Root cause from Samson: the trigger endpoint had no server-side role check; hotfix CHG-2318 is awaiting your retro-approval. BoG CISD notice clock: <b>about 22h left</b>, drafted by Henry.'],
  [/emergent/i,'Emergent Payments: 99.94% uptime (30d), p95 142ms on the orchestrator API. <b>17 HMAC rejects</b> and 4 blocked replays in 24h, all from webhook payout.reversed. Their ISO certificate expires in <b>52 days</b>; the SOC 2 report is valid to Mar 2027. The exit plan is still "Needs Review". Owner: Samson.'],
  [/iso|surveillance|27001/i,'ISO 27001:2022 was certified in May 2026 (0 major, 3 minor NCs, all closed and verified on 12 Aug). Watch-list for the May 2027 surveillance: <b>A.8.15 logging (F1)</b>, A.5.3 segregation of duties (F2), A.8.5 authentication (F3), A.8.12 DLP (F4) and A.8.32 change management, which was NC-03 last time and was nearly repeated with CHG-2318.'],
  [/soc|exception|pbc/i,'SOC 2 Type II: day 70 of 181 of the observation period. <b>4 exceptions</b> so far: CC5 segregation of duties on settlement (F2, with a compensating detective control), CC6 late deprovisioning (2/25), CC7 a missed weekly log review and CC8 an emergency change without approval (CHG-2318). 4 PBC requests are open; the next is due 12 Nov (wallet funding approval sample).'],
  [/wallet|float|ova/i,'Total float is <b>GHS 12.84M</b>: MTN 7.21M, Telecel 3.06M, AirtelTigo 2.57M (via Emergent). Telecel is near its low-balance threshold. 2 reconciliation breaks are open, the largest GHS 3,410.20 on MTN from 07 Nov.'],
  [/approv|who|commander|role/i,'Henry Cobblah (Commander) is the checker for all response actions, with Henry Cobblah as backup. Samson owns engineering fixes, Samson the remediation programme and Henry Cobblah regulator notices and audits. <b>6 approvals</b> are waiting in the Management Center.'],
  [/mfa|login|identity/i,'MFA coverage is 61%, enforced at Entra ID for Finance and Admin. One legacy local account (admin.user01) still has no MFA. There is 1 impossible-travel sign-in (rm.user01, linked to INC-2026-0417) and 6 open SoD conflicts.']
];
function renderChat(){$('#chat').innerHTML=CHAT.map(c=>`<div class="msg ${c.me?'me':''}">${c.me?'':'<span class="aiav"><i class="ph-fill ph-sparkle"></i></span>'}<div class="bubble">${c.t}</div></div>`).join('');$('#chat').scrollTop=1e6}
function askAI(q){q=(q||$('#aiIn').value).trim();if(!q)return;$('#aiIn').value='';CHAT.push({me:1,t:h(q)});CHAT.push({me:0,t:'<span class="typing"><span class="dots"><span></span><span></span><span></span></span></span>'});renderChat();
  setTimeout(()=>{CHAT.pop();const a=AIA.find(x=>x[0].test(q));CHAT.push({me:0,t:(a?a[1]:`Here's the current picture: posture score <b>78/100</b>, 2 open critical incidents, maker-checker coverage 38%, and F1–F14 remediation at 3 of 14 closed. Try asking about Emergent, ISO, SOC 2, wallets or INC-2026-0417.`)+'<div class="faint" style="font-size:10.5px;margin-top:6px">Sources: dashboard data · demo answers</div>'});renderChat()},1100)}

/* ---------- COMMUNICATIONS ---------- */
let NOTICES=[['08:52','BoG (CISD)','Initial incident notice INC-2026-0417','ae','Draft','Email + portal'],['08:40','Board','Critical incident heads-up','hc','Sent','Email'],['08:31','Merchant ••7731','Settlement hold notice','yb','Sent','SMS + email'],['Yesterday','Partner Bank PB-03','SFTP key mismatch escalation','sp','Acknowledged','Email'],['07 Nov','Emergent Payments','HMAC reject trend: request for RCA','ot','Awaiting reply','Email'],['04 Nov','All staff','Phishing awareness: SIM-swap scams','ae','Sent','Email']];
BUILD.comms=()=>{
  $('#cmKpis').innerHTML=[
    kpi({l:'Messages sent (24h)',ic:'ph-paper-plane-tilt',v:'182,440',d:wave(30,60,10,51),c:'var(--rf-c-sky)',dl:'+4.0%'}),
    kpi({l:'Delivery rate',ic:'ph-check-circle',v:'97.6%',d:wave(30,97,1,52),c:'var(--rf-ok)',dl:'+0.3%'}),
    kpi({l:'OTP failures',ic:'ph-password',v:'1.2%',d:wave(30,1.2,.5,53,.05),c:'var(--rf-warn)',dl:'+0.4%',dc:'var(--rf-warn)',dn:'Telecel route slow'}),
    kpi({l:'Unverified SMS recipients',ic:'ph-chat-text',v:'7',s:'F9',d:wave(30,8,2,54),c:'var(--rf-bad)',dl:'-2',di:'ph-trend-down'})
  ].join('');
  $('#chanTbl').innerHTML=TB(['Channel','Provider','#Sent 24h','#Delivered','#Latency','Sender security','Status'],[['ph-chat-text','SMS (alerts + OTP)','Local aggregator',121880,98.1,'2.4s','Sender ID "Swift Lane" registered','ok'],['ph-envelope-simple','Email','Transactional ESP',38210,99.2,'1.1s','SPF ✓ DKIM ✓ DMARC p=reject','ok'],['ph-whatsapp-logo','WhatsApp Business','BSP partner',14320,96.4,'3.8s','Verified business ✓','ok'],['ph-hash','USSD *718#','Aggregator',6930,95.0,'0.9s','Session PIN masking ✓','warn'],['ph-bell-ringing','Push (merchant app)','FCM / APNs',1100,93.7,'0.6s','Token rotation 30d','ok']].map(r=>`<tr><td><div class="svc"><span class="ic"><i class="ph ${r[0]}"></i></span><b>${r[1]}</b></div></td><td class="muted">${r[2]}</td><td class="num">${fmt(r[3])}</td><td class="num ${r[4]<96?'warn-t':''}">${r[4]}%</td><td class="num">${r[5]}</td><td class="muted" style="font-size:12px">${r[6]}</td><td><span class="chip ${r[7]}">${r[7]==='ok'?'Healthy':'Degraded'}</span></td></tr>`));
  areaChart('dlvChart',{left:34,labels:hoursLabels(48),ymax:100,fy:v=>Math.round(v)+'%',fv:v=>(+v).toFixed(1)+'%',pill:true,series:[{n:'Delivered',c:'var(--rf-ok)',data:wave(48,97.5,1.2,55).map(v=>Math.min(99.9,v))}]});
  renderNotices();
  $('#smsWatch').innerHTML=TB(['Merchant','Extra recipient','Added by','Verified','Action'],[['Kofi Brokers Ent. ••7731','+233 ••• ••• 908','rm.user01 · 02:39','No','bad'],['Makola Textiles ••1621','+233 ••• ••• 117','admin.user01 · 04 Nov','No','bad'],['Osu Pharmacy ••5427','+233 ••• ••• 340','support.user01 · 01 Nov','Yes (owner)','ok'],['Labadi Beach Resort ••0174','+233 ••• ••• 662','bdm.user01 · 29 Oct','No','warn']].map(r=>`<tr><td>${r[0]}</td><td class="masked">${r[1]}</td><td class="muted">${r[2]}</td><td><span class="chip ${r[4]}">${r[3]}</span></td><td>${r[4]!=='ok'?'<button class="btn sm rw" data-resp="Remove SMS recipient">Remove…</button>':''}</td></tr>`));
  $('#phish').innerHTML=[['Finance',14,'var(--rf-bad)'],['Support',11,'var(--rf-warn)'],['Relationship mgmt',9,'var(--rf-warn)'],['Engineering',3,'var(--rf-ok)'],['Leadership',0,'var(--rf-ok)']].map(r=>`<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${r[0]}</span><b>${r[1]}%</b></div><div class="bar"><span style="width:${r[1]*5}%;--c:${r[2]}"></span></div></div>`).join('')+'<div class="faint" style="font-size:11.5px">64 sent · 6 clicked (9.4%) · 31 reported (48%) · next campaign 02 Dec</div>';
};
function renderNotices(){$('#noticeTbl').innerHTML=TB(['Time','To','Subject','Owner','Channel','Status'],NOTICES.map(r=>`<tr><td class="mono faint">${r[0]}</td><td><b>${r[1]}</b></td><td style="white-space:normal;min-width:180px">${r[2]}</td><td>${who(r[3],1)}</td><td class="muted">${r[5]}</td><td><span class="chip ${r[4]==='Sent'||r[4]==='Acknowledged'?'ok':r[4]==='Draft'?'warn':r[4]==='Pending approval'?'acc':'grey'}">${r[4]}</span></td></tr>`))}

/* ---------- WALLETS ---------- */
let LEDGER=[];
(()=>{const r=rng(77);const ty=['Funding','Funding','Reversal','Payout','Funding','Payout'];for(let i=0;i<14;i++){const t=ty[Math.floor(r()*ty.length)];const a=ACTORS[Math.floor(r()*5)];LEDGER.push({t:nowT(new Date(Date.now()-i*23*60000)).slice(0,5),ty:t,ova:['MTN','Telecel','AirtelTigo'][Math.floor(r()*3)],m:MERCH[Math.floor(r()*MERCH.length)],mid:String(Math.floor(1000+r()*8999)),amt:Math.round((t==='Payout'?2000+r()*30000:500+r()*15000)*100)/100,by:a[0],chk:r()<.45?'finance.user02':null,ref:t==='Reversal'?(r()<.5?'ORD-'+Math.floor(r()*9e6):null):'—'})}})();
BUILD.wallets=()=>{
  $('#wlKpis').innerHTML=[
    kpi({l:'Total float',ic:'ph-wallet',v:'GHS 12.84M',d:wave(30,12.5,.6,61),c:'var(--rf-accent)',dl:'+2.2%'}),
    kpi({l:'MTN OVA',ic:'ph-device-mobile',v:'GHS 7.21M',d:wave(30,7,.4,62),c:'var(--rf-warn)',dl:'+1.8%'}),
    kpi({l:'Telecel OVA',ic:'ph-device-mobile',v:'GHS 3.06M',s:'near threshold',d:wave(30,3.4,.3,63).map((v,i)=>v-i*.012),c:'var(--rf-bad)',dl:'-9.4%',di:'ph-trend-down',dc:'var(--rf-bad)'}),
    kpi({l:'AirtelTigo OVA',ic:'ph-plugs-connected',v:'GHS 2.57M',s:'via Emergent',d:wave(30,2.5,.2,64),c:'var(--emergent)',dl:'+0.7%'})
  ].join('');
  areaChart('floatChart',{left:34,labels:dayLabels(30),fy:v=>v.toFixed(1),fv:v=>'GHS '+(+v).toFixed(2)+'M',series:[{n:'MTN',c:'var(--rf-warn)',data:wave(30,7,.4,62)},{n:'Telecel',c:'var(--rf-bad)',data:wave(30,3.4,.3,63).map((v,i)=>v-i*.012)},{n:'AirtelTigo',c:'var(--emergent)',data:wave(30,2.5,.2,64)}]});
  $('#floatTh').innerHTML=[['MTN OVA',7.21,4,'ok'],['Telecel OVA',3.06,3,'warn'],['AirtelTigo OVA',2.57,1.5,'ok'],['Card settlement reserve',1.12,.8,'ok']].map(r=>`<div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${r[0]}</span><b class="${r[3]==='warn'?'warn-t':''}">GHS ${r[1]}M</b></div><div class="bar" style="position:relative"><span style="width:${Math.min(100,r[1]/(r[2]*2.2)*100)}%;--c:var(--rf-${r[3]})"></span></div><small class="faint">Low-balance alert at GHS ${r[2]}M</small></div>`).join('')+'<button class="btn rw" style="width:100%;justify-content:center" data-resp="Request Telecel float top-up"><i class="ph ph-arrow-circle-up"></i>Request Telecel top-up (Finance)</button>';
  renderLedger();
  $('#recon').innerHTML=TB(['Date','OVA','#Ledger','#Statement','#Diff','Status'],[['08 Nov','MTN','1,204,881.40','1,204,881.40','0.00','ok'],['08 Nov','Telecel','402,117.95','402,117.95','0.00','ok'],['07 Nov','MTN','1,188,220.15','1,184,809.95','3,410.20','bad'],['07 Nov','AirtelTigo','298,450.00','298,210.00','240.00','warn'],['06 Nov','Telecel','391,004.60','391,004.60','0.00','ok']].map(r=>`<tr><td class="mono">${r[0]}</td><td>${r[1]}</td><td class="num mono">${r[2]}</td><td class="num mono">${r[3]}</td><td class="num mono ${r[5]!=='ok'?r[5]+'-t':''}">${r[4]}</td><td><span class="chip ${r[5]}">${r[5]==='ok'?'Matched':r[5]==='bad'?'Break · investigating':'Timing diff'}</span></td></tr>`));
};
function renderLedger(){const f=$('#wlFilter').value;$('#ledger').innerHTML=TB(['Time','Type','OVA','Merchant','#Amount','Maker / checker','Original ref'],LEDGER.filter(l=>!f||l.ty===f).map(l=>`<tr><td class="mono faint">${l.t}</td><td><span class="chip ${l.ty==='Reversal'?'warn':l.ty==='Payout'?'info':'acc'}">${l.ty}</span></td><td>${l.ova}</td><td>${l.m.split(' ')[0]} <span class="masked faint">••${l.mid}</span></td><td class="num">GHS ${l.amt.toLocaleString('en-GB',{minimumFractionDigits:2})}</td><td>${l.by} / ${l.chk?l.chk:'<span class="bad-t">none</span>'}</td><td>${l.ref===null?'<span class="chip bad">Missing (F8)</span>':`<span class="mono faint">${l.ref}</span>`}</td></tr>`))}

/* ---------- PARTNERS ---------- */
const PARTNERS=[['Emergent Payments','Processor','T1','Card + AirtelTigo orchestration','99.9%','Mar 27','Expiring (52d)','Valid','Signed',74,'ot','Feb 27'],['MTN MoMo','Telco','T1','Collections + disbursements','99.95%','n/a','Valid','n/a','Signed',86,'hc','Jan 27'],['Telecel Cash','Telco','T1','Collections','99.9%','n/a','Valid','n/a','Signed',81,'hc','Jan 27'],['AirtelTigo Money','Telco','T2','Collections via Emergent','99.5%','n/a','n/a','n/a','via Emergent',70,'ot','Mar 27'],['CalBank','Bank','T1','Settlement API','99.9%','Valid','Valid','Valid','Signed',83,'yb','Dec 26'],['Partner Bank PB-02','Bank','T2','SFTP T+1 settlement','99.5%','n/a','Valid','n/a','Signed',79,'yb','Apr 27'],['Partner Bank PB-03','Bank','T2','SFTP T+1 settlement','99.5%','n/a','Expired','n/a','Pending',58,'yb','Overdue'],['Visa','Scheme','T1','Card acquiring (via Emergent)','n/a','n/a','n/a','AoC valid','n/a',90,'ae','Jun 27'],['Mastercard','Scheme','T1','Card acquiring (via Emergent)','n/a','n/a','n/a','AoC valid','n/a',90,'ae','Jun 27'],['GhIPSS','Switch','T1','GIP instant transfers','99.9%','n/a','Valid','n/a','Signed',88,'yb','May 27'],['Cloud IaaS (af-south)','Infrastructure','T1','Hosting, KMS, backups','99.99%','Valid','Valid','Valid','Signed',92,'sp','Aug 27']];
BUILD.partners=()=>{
  $('#ptKpis').innerHTML=[
    kpi({l:'Active partners',ic:'ph-handshake',v:'11',d:wave(30,10,1,71),c:'var(--rf-accent)',dl:'+1',dn:'Emergent onboarded'}),
    kpi({l:'Tier-1 critical',ic:'ph-star',v:'8',d:wave(30,8,1,72),c:'var(--rf-c-sky)',dl:'0'}),
    kpi({l:'Assurance expiring < 60d',ic:'ph-certificate',v:'2',s:'Emergent ISO, PB-03',d:wave(30,2,1,73),c:'var(--rf-warn)',dl:'+1',dc:'var(--rf-warn)'}),
    kpi({l:'DPAs signed',ic:'ph-file-text',v:'9 / 11',d:wave(30,8,1,74),c:'var(--rf-ok)',dl:'+1'})
  ].join('');
  renderPartners();
  const C=[{n:'MTN MoMo (direct)',v:46,c:'var(--rf-warn)'},{n:'Emergent (cards + AT)',v:24,c:'var(--emergent)'},{n:'Telecel',v:17,c:'var(--rf-bad)'},{n:'GhIPSS / banks',v:13,c:'var(--rf-c-sky)'}];
  $('#concDonut').innerHTML=donut(C,124,18,`<text x="62" y="58" text-anchor="middle" style="fill:var(--rf-faint);font-size:10px">Top partner</text><text x="62" y="76" text-anchor="middle" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:16px">46%</text>`);
  $('#concLegend').innerHTML=C.map(s=>`<span><span class="sq" style="background:${s.c}"></span>${s.n}<b>${s.v}%</b></span>`).join('')+'<span class="faint" style="font-size:11px">Appetite: no single partner above 50% of TPV</span>';
  $('#ptReview').innerHTML=TB(['Partner','Review','Owner','Due','Status'],[['Partner Bank PB-03','Annual DDQ + ISO evidence','yb','Overdue 9d','bad'],['Emergent Payments','ISO certificate renewal evidence','ot','31 Dec','warn'],['CalBank','Annual vendor review','yb','15 Dec','info'],['MTN MoMo','API security attestation','hc','20 Jan','grey']].map(r=>`<tr><td><b>${r[0]}</b></td><td>${r[1]}</td><td>${who(r[2],1)}</td><td class="mono">${r[3]}</td><td><span class="chip ${r[4]}">${r[4]==='bad'?'Overdue':r[4]==='warn'?'Due soon':r[4]==='info'?'Scheduled':'Planned'}</span></td></tr>`));
};
function renderPartners(){const f=$('#ptType').value;$('#ptTbl').innerHTML=TB(['Partner','Type','Tier','Services','SLA','SOC 2','ISO 27001','PCI','DPA','Risk score','Owner','Next review'],PARTNERS.filter(p=>!f||p[1]===f).map(p=>{const c=v=>v==='n/a'||v==='via Emergent'?`<span class="faint">${v}</span>`:/Expir|Pending|Overdue/.test(v)?`<span class="chip ${/Expired|Overdue/.test(v)?'bad':'warn'}">${v}</span>`:`<span class="chip ok">${v}</span>`;return `<tr class="click" data-partner="${PARTNERS.indexOf(p)}"><td><b>${p[0]}</b>${p[0].startsWith('Emergent')?' <span class="chip emg">pinned</span>':''}</td><td>${p[1]}</td><td><span class="chip ${p[2]==='T1'?'acc':'grey'}">${p[2]}</span></td><td class="muted" style="white-space:normal;min-width:160px">${p[3]}</td><td class="num">${p[4]}</td><td>${c(p[5])}</td><td>${c(p[6])}</td><td>${c(p[7])}</td><td>${c(p[8])}</td><td>${pbar(p[9],p[9]<65?'var(--rf-bad)':p[9]<80?'var(--rf-warn)':'var(--rf-ok)').replace('%</small>','</small>')}</td><td>${who(p[10],1)}</td><td class="mono ${p[11]==='Overdue'?'bad-t':''}">${p[11]}</td></tr>`}))}

/* ---------- ISO 27001 ---------- */
const ANNEX=`5.1 Policies for information security|5.2 Information security roles and responsibilities|5.3 Segregation of duties|5.4 Management responsibilities|5.5 Contact with authorities|5.6 Contact with special interest groups|5.7 Threat intelligence|5.8 Information security in project management|5.9 Inventory of information and other associated assets|5.10 Acceptable use of information and other associated assets|5.11 Return of assets|5.12 Classification of information|5.13 Labelling of information|5.14 Information transfer|5.15 Access control|5.16 Identity management|5.17 Authentication information|5.18 Access rights|5.19 Information security in supplier relationships|5.20 Addressing information security within supplier agreements|5.21 Managing information security in the ICT supply chain|5.22 Monitoring, review and change management of supplier services|5.23 Information security for use of cloud services|5.24 Information security incident management planning and preparation|5.25 Assessment and decision on information security events|5.26 Response to information security incidents|5.27 Learning from information security incidents|5.28 Collection of evidence|5.29 Information security during disruption|5.30 ICT readiness for business continuity|5.31 Legal, statutory, regulatory and contractual requirements|5.32 Intellectual property rights|5.33 Protection of records|5.34 Privacy and protection of PII|5.35 Independent review of information security|5.36 Compliance with policies, rules and standards for information security|5.37 Documented operating procedures|6.1 Screening|6.2 Terms and conditions of employment|6.3 Information security awareness, education and training|6.4 Disciplinary process|6.5 Responsibilities after termination or change of employment|6.6 Confidentiality or non-disclosure agreements|6.7 Remote working|6.8 Information security event reporting|7.1 Physical security perimeters|7.2 Physical entry|7.3 Securing offices, rooms and facilities|7.4 Physical security monitoring|7.5 Protecting against physical and environmental threats|7.6 Working in secure areas|7.7 Clear desk and clear screen|7.8 Equipment siting and protection|7.9 Security of assets off-premises|7.10 Storage media|7.11 Supporting utilities|7.12 Cabling security|7.13 Equipment maintenance|7.14 Secure disposal or re-use of equipment|8.1 User endpoint devices|8.2 Privileged access rights|8.3 Information access restriction|8.4 Access to source code|8.5 Secure authentication|8.6 Capacity management|8.7 Protection against malware|8.8 Management of technical vulnerabilities|8.9 Configuration management|8.10 Information deletion|8.11 Data masking|8.12 Data leakage prevention|8.13 Information backup|8.14 Redundancy of information processing facilities|8.15 Logging|8.16 Monitoring activities|8.17 Clock synchronization|8.18 Use of privileged utility programs|8.19 Installation of software on operational systems|8.20 Networks security|8.21 Security of network services|8.22 Segregation of networks|8.23 Web filtering|8.24 Use of cryptography|8.25 Secure development life cycle|8.26 Application security requirements|8.27 Secure system architecture and engineering principles|8.28 Secure coding|8.29 Security testing in development and acceptance|8.30 Outsourced development|8.31 Separation of development, test and production environments|8.32 Change management|8.33 Test information|8.34 Protection of information systems during audit testing`.split('|').map(s=>{const i=s.indexOf(' ');return {id:s.slice(0,i),t:s.slice(i+1)}});
const NC={'5.18':'NC-01','8.32':'NC-03'};
const OFI={'5.7':'OFI-01','5.23':'OFI-02','8.12':'OFI-03','8.16':'OFI-04','5.19':'OFI-05','6.3':'OFI-06','8.15':'OFI-07'};
const WATCH={'8.15':'F1','5.3':'F2','8.5':'F3','8.12':'F4','8.11':'F5','8.3':'F6 · F11','8.32':'F7','5.18':'F12','8.1':'F13','5.33':'F14','8.7':'F10','5.14':'F9'};
ANNEX.forEach((c,i)=>{const th=c.id[0];c.theme={5:'Organizational',6:'People',7:'Physical',8:'Technological'}[th];
  c.res=c.id==='8.30'?'Excluded':NC[c.id]?'Minor NC':OFI[c.id]?'OFI':'Conforming';
  c.watch=WATCH[c.id]||null;
  c.own=th==='6'?'ae':th==='7'?'ot':th==='8'?(['8.15','8.16','8.2','8.5','8.3'].includes(c.id)?'hc':'sp'):(['5.19','5.20','5.21','5.22','5.23','5.8'].includes(c.id)?'ot':['5.1','5.2','5.4','5.3','5.24','5.25','5.26','5.27','5.7'].includes(c.id)?'hc':'ae');
  c.impl=c.res==='Excluded'?'—':c.res==='Minor NC'?'Implemented (CAPA closed)':c.watch&&['8.15','5.3','8.5'].includes(c.id)?'Partially implemented':'Implemented';
  c.ev=c.res==='Excluded'?0:2+((i*7)%5); c.ref='EV-ISO-'+String(100+i).padStart(4,'0');
  c.rev=['14 May','15 May','13 May','16 May'][i%4];
});
BUILD.iso=()=>{
  $('#certKv').innerHTML=[['Certificate no.','ISMS-GH 788214'],['Certification body','Certa Assurance International (accredited)'],['Audit type','Stage 2 initial certification'],['Stage 1','10–11 Mar 2026'],['Stage 2 (on-site)','12–16 May 2026 · 6 auditor-days'],['Lead auditor','Lead auditor (certification body)'],['Technical expert','Technical expert (certification body)'],['Issued','30 May 2026'],['Valid until','29 May 2029'],['Next surveillance','May 2027 (S1)'],['ISMS owner','Henry Cobblah, CTO'],['Top management','Henry Cobblah, CTO']].map(k=>`<dt>${k[0]}</dt><dd>${k[1]}</dd>`).join('');
  $('#isoStats').innerHTML=[['Major NCs','0','ok'],['Minor NCs','3','warn'],['OFIs','7','info'],['Strengths','9','ok']].map(s=>`<div><small>${s[0]}</small><b class="${s[2]}-t">${s[1]}</b></div>`).join('');
  $('#isoPipe').innerHTML=[['Gap analysis','Nov 2025','ok'],['Stage 1','Mar 2026','ok'],['Stage 2','May 2026','ok'],['Certified','30 May 2026','ok'],['Surveillance 1','May 2027','run'],['Surveillance 2','May 2028','wait'],['Recertification','May 2029','wait']].map(s=>`<div class="st ${s[2]==='ok'?'':s[2]}"><span class="c"><i class="ph${s[2]==='ok'?'-fill ph-check-circle':s[2]==='run'?' ph-circle-notch':' ph-circle-dashed'}"></i></span><b>${s[0]}</b><small>${s[1]}</small></div>`).join('');
  $('#clauseTbl').innerHTML=TB(['Clause','Requirement area','Auditor result','Key evidence reviewed'],[['4','Context of the organisation','Conforming','Context register, interested parties incl. BoG, DPC, partner banks; scope v3.2'],['5','Leadership','Conforming · strength','CEO-chaired ISMS committee minutes; IS policy signed by Henry Cobblah'],['6','Planning','Conforming','Risk methodology, risk register (42 risks), treatment plan, SoA v3.2, 2026 objectives'],['7','Support','Conforming · OFI-06','Competence matrix, awareness records (94%), document control'],['8','Operation','Conforming','Risk treatment evidence, change records, supplier assessments'],['9','Performance evaluation','Minor NC (NC-02)','Internal audit programme did not cover Annex A 8.x in the cycle'],['10','Improvement','Conforming','CAPA log, lessons learned from 2 incidents']].map(r=>`<tr><td class="mono"><b>${r[0]}</b></td><td>${r[1]}</td><td><span class="chip ${r[2].startsWith('Minor')?'warn':r[2].includes('OFI')?'info':'ok'}">${r[2]}</span></td><td class="muted" style="white-space:normal;min-width:240px;font-size:12px">${r[3]}</td></tr>`));
  $('#isoThemes').innerHTML=['Organizational','People','Physical','Technological'].map(t=>{const L=ANNEX.filter(c=>c.theme===t),cf=L.filter(c=>c.res==='Conforming').length,o=L.filter(c=>c.res==='OFI').length,n=L.filter(c=>c.res==='Minor NC').length,x=L.filter(c=>c.res==='Excluded').length;return `<div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span><b>${t}</b> <span class="faint">${L.length}</span></span><span class="faint">${cf} ✓ · ${o} OFI · ${n} NC${x?` · ${x} excl.`:''}</span></div><div class="sevbar" style="height:8px;margin:5px 0 0"><span style="width:${cf/L.length*100}%;background:var(--rf-ok)"></span><span style="width:${o/L.length*100}%;background:var(--rf-info)"></span><span style="width:${n/L.length*100}%;background:var(--rf-warn)"></span><span style="width:${x/L.length*100}%;background:var(--rf-faint)"></span></div></div>`}).join('')+`<div class="faint" style="font-size:11.5px">92 applicable · 1 excluded (8.30 Outsourced development: all development is in-house)</div>`;
  $('#isoStrengths').innerHTML=['Leadership commitment: CEO chairs the ISMS committee','Risk register tied to payment-specific threats (SIM swap, settlement fraud)','Card data tokenised; PAN never stored (A.8.11, A.8.24)','Backups tested quarterly with documented restores (A.8.13)','Supplier tiering, with Emergent assessed before go-live (A.5.19)','Incident playbooks rehearsed (tabletop, Mar 2026)'].map(s=>`<div class="heal"><i class="ph-fill ph-check-circle ok-t"></i><span>${s}</span></div>`).join('');
  $('#ncTbl').innerHTML=TB(['NC','Clause / control','Finding','Root cause','Corrective action','Owner','Closed','Evidence'],[['NC-01','A.5.18 Access rights','Q1 access review had no evidence for partner-bank users of the console','Review scope excluded external users','Quarterly review now covers Merchant, Sub-Merchant and Partner Bank roles; Q2 review completed','ae','02 Jul','EV-ISO-0412'],['NC-02','Clause 9.2 Internal audit','Internal audit programme did not cover Annex A 8.x technological controls in the cycle','Auditor capacity, no technical auditor','iSolve engaged for technical internal audit; programme revised to a 3-year full-coverage plan','ot','18 Jul','EV-ISO-0431'],['NC-03','A.8.32 Change management','2 of 9 sampled emergency changes not retrospectively approved','Emergency procedure lacked a retro-approval step','Emergency change procedure v2: retro-approval within 24h by the Commander; CAB tracks it','sp','12 Aug','EV-ISO-0455']].map(r=>`<tr><td class="mono"><b>${r[0]}</b></td><td>${r[1]}</td><td style="white-space:normal;min-width:200px">${r[2]}</td><td class="muted" style="white-space:normal;min-width:150px;font-size:12px">${r[3]}</td><td style="white-space:normal;min-width:220px;font-size:12px">${r[4]}</td><td>${who(r[5],1)}</td><td><span class="chip ok">${r[6]}</span></td><td class="mono faint">${r[7]}</td></tr>`));
  $('#ofiTbl').innerHTML=TB(['OFI','Control','Observation','Status'],[['OFI-01','A.5.7','Formalise threat-intel sources (telco fraud bulletins, BoG alerts)','Done'],['OFI-02','A.5.23','Document cloud exit strategy','In progress'],['OFI-03','A.8.12','Add DLP controls to report downloads','In progress (F4)'],['OFI-04','A.8.16','Expand monitoring use-cases for admin console','In progress (F1)'],['OFI-05','A.5.19','Add right-to-audit clause for Emergent Payments','Open'],['OFI-06','6.3','Extend awareness training to partner-bank users','Done'],['OFI-07','A.8.15','Centralise log retention (12 months online)','In progress (F1)']].map(r=>`<tr><td class="mono">${r[0]}</td><td class="mono">${r[1]}</td><td style="white-space:normal;min-width:220px">${r[2]}</td><td><span class="chip ${r[3]==='Done'?'ok':r[3]==='Open'?'grey':'info'}">${r[3]}</span></td></tr>`));
  $('#watchTbl').innerHTML=TB(['Control','Walkthrough finding','Risk to S1'],ANNEX.filter(c=>c.watch).map(c=>`<tr class="click" data-iso="${c.id}"><td><b class="mono">A.${c.id}</b> ${c.t}</td><td><span class="chip acc">${c.watch}</span></td><td><span class="chip ${['8.15','5.3','8.5','8.32'].includes(c.id)?'bad':'warn'}">${['8.15','5.3','8.5','8.32'].includes(c.id)?'High':'Medium'}</span></td></tr>`));
  renderSoa();
  $('#iaTbl').innerHTML=TB(['Audit','Scope','Auditor','When','Status'],[['IA-2026-04','Annex A 8.x technical controls','iSolve Africa','Jun 2026','Done'],['IA-2026-05','Supplier mgmt incl. Emergent','Samson','Sep 2026','Done'],['IA-2026-06','Access control & identity','iSolve Africa','Dec 2026','Planned'],['IA-2027-01','Annex A 8.x (logging, change)','iSolve Africa','Jan 2027','Planned'],['IA-2027-02','Clauses 4–10 full','Henry Cobblah','Mar 2027','Planned']].map(r=>`<tr><td class="mono">${r[0]}</td><td>${r[1]}</td><td>${r[2]}</td><td class="mono">${r[3]}</td><td><span class="chip ${r[4]==='Done'?'ok':'grey'}">${r[4]}</span></td></tr>`));
  $('#mrev').innerHTML=`<dl class="kv"><dt>Last review</dt><dd>21 Apr 2026 (pre-Stage 2)</dd><dt>Chair</dt><dd>Henry Cobblah, CTO</dd><dt>Presented by</dt><dd>Henry Cobblah, CTO &amp; ISMS</dd><dt>Next review</dt><dd>10 Feb 2027</dd></dl><div class="cap mt" style="margin-bottom:6px">Inputs for next review (9.3.2)</div>${['Audit results: certification and 3 closed NCs','Walkthrough findings F1–F14 and remediation status','Incidents incl. INC-2026-0417','SOC 2 Type II interim exceptions (4)','Supplier performance: Emergent Payments','Risk register and treatment status','Resource needs: SOC L2 hire, SIEM licence'].map(s=>`<div class="heal"><i class="ph ph-caret-right"></i><span>${s}</span></div>`).join('')}`;
};
function renderSoa(){const th=$('#soaTheme').value,rs=$('#soaRes').value,q=$('#soaQ').value.toLowerCase();
  const L=ANNEX.filter(c=>(!th||c.theme===th)&&(!rs||(rs==='Watch'?c.watch:c.res===rs))&&(!q||(c.id+' '+c.t).toLowerCase().includes(q)));
  $('#soaTbl').innerHTML=TB(['Control','Title','Theme','Applicable','Implementation','Audit result','Owner','#Evidence','Reviewed'],L.map(c=>`<tr class="click" data-iso="${c.id}"><td class="mono"><b>A.${c.id}</b></td><td style="white-space:normal;min-width:230px">${c.t}${c.watch?` <span class="chip acc" title="Walkthrough finding">${c.watch}</span>`:''}</td><td class="muted">${c.theme}</td><td>${c.res==='Excluded'?'<span class="chip grey">No</span>':'<span class="chip ok">Yes</span>'}</td><td class="${c.impl.startsWith('Partially')?'warn-t':''}" style="font-size:12px">${c.impl}</td><td><span class="chip ${c.res==='Conforming'?'ok':c.res==='OFI'?'info':c.res==='Minor NC'?'warn':'grey'}">${c.res}${NC[c.id]?' · '+NC[c.id]:OFI[c.id]?' · '+OFI[c.id]:''}</span></td><td>${who(c.own,1)}</td><td class="num">${c.ev||'—'}</td><td class="mono faint">${c.res==='Excluded'?'—':c.rev}</td></tr>`));
  $('#soaCount').textContent=`Showing ${L.length} of 93 controls`;}
function isoDrawer(id){const c=ANNEX.find(x=>x.id===id);openDrawer(`<div class="dh"><div style="flex:1"><div style="display:flex;gap:6px;flex-wrap:wrap"><span class="mono faint">ISO/IEC 27001:2022 · A.${c.id}</span><span class="chip ${c.res==='Conforming'?'ok':c.res==='OFI'?'info':c.res==='Minor NC'?'warn':'grey'}">${c.res}</span>${c.watch?`<span class="chip acc">Watch · ${c.watch}</span>`:''}</div><h3 style="font-size:17px;margin-top:6px">${c.t}</h3><div class="muted" style="font-size:12px">${c.theme} control</div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><dl class="kv"><dt>Applicable</dt><dd>${c.res==='Excluded'?'No: no outsourced development':'Yes'}</dd><dt>Implementation</dt><dd>${c.impl}</dd><dt>Owner</dt><dd>${P[c.own].n}</dd><dt>Evidence</dt><dd>${c.ev} items · ${c.ref}</dd><dt>Audited</dt><dd>${c.rev} 2026 (Stage 2)</dd><dt>Maps to</dt><dd>${c.theme==='Technological'?'SOC 2 CC6/CC7 · PCI DSS':'SOC 2 CC1–CC5'}</dd></dl>
  <div class="card" style="background:var(--rf-surface-2);padding:12px"><div class="cap" style="margin-bottom:4px">Auditor note (Stage 2)</div><p style="margin:0;font-size:13px">${NC[c.id]?'Minor nonconformity raised. See the CAPA table; closed and verified by the CB on 12 Aug 2026.':OFI[c.id]?'Conforming, with an opportunity for improvement noted.':c.res==='Excluded'?'Exclusion justified and accepted.':'Control design and operation sampled; no exceptions noted.'}</p></div>
  ${c.watch?`<div class="card" style="background:color-mix(in srgb,var(--rf-warn) 10%,var(--rf-surface-2));padding:12px;font-size:12.8px"><b>Surveillance risk:</b> the November walkthrough finding ${c.watch} shows a gap in the Swift Lane console for this control. Track it in Remediation before May 2027.</div>`:''}
  <div class="thread"><div class="cmt">${av(c.own)}<div class="body"><div class="meta"><b>${P[c.own].n}</b><span class="chip grey" style="height:18px">${P[c.own].r}</span><span class="t">3d ago</span></div><p>${c.watch?'Evidence for May was policy-level. The console gap needs a technical fix; Samson has it in the sprint plan.':'Evidence refreshed for the SOC 2 window as well, so we test once and satisfy both.'}</p></div></div><div class="cmt">${av('hc')}<div class="body"><div class="meta"><b>${P.hc.n}</b><span class="chip grey" style="height:18px">Commander</span><span class="t">2d ago</span></div><p>${c.watch?'Agreed. I want this green before the internal audit in January so we are not surprised at surveillance.':'Good. Keep the evidence dated and linked; no "Compliant" status without it.'}</p></div></div></div></div>`)}

/* ---------- SOC 2 ---------- */
const TSC=[['CC1','Control environment','ae'],['CC2','Communication & information','ae'],['CC3','Risk assessment','hc'],['CC4','Monitoring activities','hc'],['CC5','Control activities','hc'],['CC6','Logical & physical access','sp'],['CC7','System operations','hc'],['CC8','Change management','sp'],['CC9','Risk mitigation (vendors)','ot'],['A1','Availability','sp'],['PI1','Processing integrity','yb'],['C1','Confidentiality','ae']];
const CTL=`CC1|Board/ISMS committee oversees security; meets monthly with minutes|Monthly
CC1|Code of conduct acknowledged by all staff at hire and annually|Annual
CC1|Background checks for privileged staff before access|Per event
CC1|Org chart and security roles reviewed annually|Annual
CC2|Information security policies published and attested|Annual
CC2|Customer and merchant security commitments in terms of service|Per event
CC2|Incident reporting channel communicated to staff and merchants|Continuous
CC3|Annual risk assessment including fraud risk|Annual
CC3|Risk register reviewed quarterly by ISMS committee|Quarterly
CC3|Vendor risk assessed before onboarding|Per event
CC4|Internal audit programme executed per plan|Per plan
CC4|Control deficiencies tracked to remediation (CAPA)|Continuous
CC5|Policies define control activities for money movement|Annual
CC5|Segregation of duties on settlement and wallet funding|Continuous
CC6|Unique user IDs; shared accounts prohibited|Continuous
CC6|MFA required for all console administrators|Continuous
CC6|Access provisioned on approved request|Per event
CC6|Access removed within 24h of termination|Per event
CC6|Quarterly user access reviews incl. external tenants|Quarterly
CC6|Privileged access restricted and reviewed monthly|Monthly
CC6|Data encrypted in transit (TLS 1.2+) and at rest (AES-256)|Continuous
CC6|Data masking on PAN, MSISDN and bank accounts|Continuous
CC6|Physical access to Accra DC restricted and logged|Continuous
CC7|Vulnerability scans monthly; criticals fixed in 7 days|Monthly
CC7|Security events logged centrally and reviewed weekly|Weekly
CC7|Detection rules alert on high-risk admin actions|Continuous
CC7|Incidents handled per response plan and post-mortem|Per event
CC7|Annual penetration test (web, API, POS APK)|Annual
CC8|Changes approved by CAB before production|Per event
CC8|Emergency changes retro-approved within 24h|Per event
CC8|Code reviewed and SAST/SCA gates pass before deploy|Per event
CC8|Separate dev, staging, production environments|Continuous
CC9|Critical vendors reviewed annually (SOC 2 / ISO)|Annual
CC9|Business insurance and vendor contracts include security terms|Annual
A1|Capacity monitored with alerting thresholds|Continuous
A1|Backups daily; restores tested quarterly|Quarterly
A1|DR plan tested annually; RTO 4h, RPO 15m|Annual
PI1|Settlement files reconciled daily against ledger|Daily
PI1|Reversals linked to original transaction reference|Per event
PI1|Fee/commission changes approved and logged|Per event
C1|Confidential data classified and labelled|Continuous
C1|Bulk exports require reason and are logged|Per event
C1|Confidential data disposed of per retention schedule|Quarterly`.split('\n').map((l,i)=>{const[c,d,f]=l.split('|');return {c,d,f,id:`${c}-${String(i+1).padStart(2,'0')}`}});
const EXC={'CC6':[17,'2 of 25 leavers removed after 3 and 5 days'],'CC8':[29,'1 of 40 emergency changes had no retro-approval (CHG-2318 pending)'],'CC7':[24,'Weekly log review missed for week 41']};
CTL.forEach((c,i)=>{const r=rng(i*31+7);c.own=TSC.find(t=>t[0]===c.c)[2];
  const exc=Object.values(EXC).find(e=>e[0]===i);c.pop=c.f==='Continuous'?'System':c.f==='Annual'?1:c.f==='Quarterly'?1:c.f==='Monthly'?2:c.f==='Weekly'?10:Math.floor(20+r()*40);
  c.sample=typeof c.pop==='number'?Math.min(c.pop,c.f==='Per event'?25:c.pop):'Config';
  c.test=['Inspection','Inquiry + inspection','Reperformance','Observation'][Math.floor(r()*4)];
  c.st=exc?'Exception':['PI1','C1'].includes(c.c)&&i%3===0?'In testing':c.f==='Annual'&&i%2?'Not yet tested':'No exceptions';
  c.note=exc?exc[1]:'';
  if(c.d.includes('MFA required'))c.st='In testing',c.note='Console lacked native MFA (F3); IdP enforcement in place from 18 Oct, so testing covers the post-fix period';
  if(c.d.includes('Segregation of duties'))c.st='Exception',c.note='Settle All / Trigger had no second approver (F2); mitigated by compensating detective control CR-02/03';});
let ctlFilter='';
BUILD.soc2=()=>{
  $('#socKv').innerHTML=[['Report','SOC 2 Type II (AT-C 205)'],['Service auditor','Meridian Assurance LLP (licensed CPA firm)'],['Observation period','01 Sep 2026 – 28 Feb 2027'],['Report expected','April 2027'],['Trust Services Criteria','Security · Availability · PI · Confidentiality'],['Privacy','Out of scope (covered by Act 843 programme)'],['Type I report','Unqualified opinion · as of 30 Jun 2026 · issued 22 Aug 2026'],['Management assertion','Signed by Henry Cobblah &amp; Henry Cobblah (CTO)'],['Bridge letter','Issued to partner banks, valid to 31 Aug 2026 · renewal due'],['Subservice orgs','Emergent Payments, Cloud IaaS (carve-out)'],['Engagement lead','Henry Cobblah'],['Executive sponsor','Henry Cobblah']].map(k=>`<dt>${k[0]}</dt><dd style="white-space:normal">${k[1]}</dd>`).join('');
  const start=new Date('2026-09-01'),end=new Date('2027-02-28'),now=new Date('2026-11-09');const tot=Math.round((end-start)/864e5)+1,day=Math.round((now-start)/864e5)+1;
  $('#obsDay').textContent=`Day ${day} of ${tot}`;
  const months=['Sep','Oct','Nov','Dec','Jan','Feb'];
  $('#obs').innerHTML=`<div class="obsbar"><span style="width:${day/tot*100}%"></span><i style="left:${day/tot*100}%"></i></div><div class="obsm">${months.map(m=>`<span>${m}</span>`).join('')}</div><div class="obsev">${[['Kick-off',0,'ok'],['Interim pull #1 · 15 Oct',25,'ok'],['Interim pull #2 · 15 Dec',58,'grey'],['Final fieldwork · Mar',100,'grey']].map(e=>`<span style="left:${e[1]}%" class="chip ${e[2]}">${e[0]}</span>`).join('')}</div>`;
  const ex=CTL.filter(c=>c.st==='Exception').length;
  $('#socStats').innerHTML=[['Controls',CTL.length,''],['Tested',CTL.filter(c=>c.st==='No exceptions'||c.st==='Exception').length,'ok'],['Exceptions',ex,'warn'],['Readiness','86%','ok']].map(s=>`<div><small>${s[0]}</small><b class="${s[2]}-t">${s[1]}</b></div>`).join('');
  $('#tscTbl').innerHTML=TB(['Criterion','Description','#Controls','#Tested','#Exceptions','Readiness','Owner'],TSC.map(t=>{const L=CTL.filter(c=>c.c===t[0]),te=L.filter(c=>c.st==='No exceptions'||c.st==='Exception').length,e=L.filter(c=>c.st==='Exception').length,rd=Math.round(((te-e*.6)/L.length)*100*.6+40);return `<tr class="click" data-tsc="${t[0]}"><td class="mono"><b>${t[0]}</b></td><td>${t[1]}</td><td class="num">${L.length}</td><td class="num">${te}</td><td class="num ${e?'warn-t':''}">${e}</td><td>${pbar(rd,rd<70?'var(--rf-warn)':'var(--rf-ok)')}</td><td>${who(t[2],1)}</td></tr>`}));
  renderCtl();
  $('#socExc').innerHTML=CTL.filter(c=>c.st==='Exception').map(c=>`<div class="exc"><div style="display:flex;gap:8px;align-items:center"><span class="mono"><b>${c.id}</b></span><span class="chip warn">Exception</span><span class="faint" style="margin-left:auto;font-size:11px">Owner ${P[c.own].n}</span></div><b style="font-size:12.8px;display:block;margin-top:4px">${c.d}</b><p class="muted" style="margin:4px 0 6px;font-size:12.5px">${c.note}</p><div class="cmt" style="grid-template-columns:26px 1fr">${av(c.own,1)}<div class="body" style="padding:8px 10px"><b style="font-size:12px">Management response</b><p style="font-size:12.5px">${c.c==='CC6'?'Leaver workflow now triggered from the HR feed, with auto-disable at 24h. Effective 20 Oct.':c.c==='CC8'?'Retro-approval of CHG-2318 by the Commander is in progress. Emergency procedure v2 enforces approval within 24h.':c.c==='CC7'?'Review is now automated by the Shield weekly report with sign-off by SOC L2. Backfilled review done 14 Oct.':'Maker-checker (F2) ships 28 Nov. Until then, detective rules CR-02/CR-03 alert on every settlement trigger and funding without approval.'}</p></div></div></div>`).join('');
  const PB=[['PBC-31','Population of leavers Sep–Oct + removal dates','ae','Done','02 Nov'],['PBC-32','Wallet funding approvals sample (25)','yb','Open','12 Nov'],['PBC-33','CAB minutes + emergency change list','sp','Open','14 Nov'],['PBC-34','Vulnerability scan reports Sep–Oct','sp','Done','30 Oct'],['PBC-35','Settlement reconciliations (sample 20 days)','yb','In review','15 Nov'],['PBC-36','Incident tickets + post-mortems','hc','Open','18 Nov'],['PBC-37','Emergent Payments SOC 2 report + bridge letter','ot','Open','20 Nov'],['PBC-38','Backup restore test evidence Q3','sp','Done','28 Oct']];
  $('#pbcN').textContent=PB.filter(p=>p[3]!=='Done').length+' open';
  $('#socPbc').innerHTML=TB(['ID','Request','Owner','Due','Status'],PB.map(p=>`<tr><td class="mono">${p[0]}</td><td style="white-space:normal;min-width:180px">${p[1]}</td><td>${who(p[2],1)}</td><td class="mono">${p[4]}</td><td><span class="chip ${p[3]==='Done'?'ok':p[3]==='Open'?'warn':'info'}">${p[3]}</span></td></tr>`));
  $('#sysDesc').innerHTML=[['Overview of services',1],['Principal service commitments & system requirements',1],['Components: infrastructure, software, people, data, procedures',1],['Control environment, risk assessment, monitoring',1],['Subservice organisations (carve-out)',1],['Complementary user entity controls',1],['Significant changes during the period',0],['Incidents during the period (incl. INC-2026-0417)',0]].map(s=>`<div class="heal"><i class="ph${s[1]?'-fill ph-check-circle ok-t':' ph-circle-dashed warn-t'}"></i><span>${s[0]}</span><span class="r ${s[1]?'ok-t':'warn-t'}">${s[1]?'Drafted':'Open'}</span></div>`).join('');
  $('#subsvc').innerHTML=[['Emergent Payments','Card and AirtelTigo processing orchestration','CSOC: Emergent maintains logical access, change management and HMAC key management for its platform','SOC 2 Type II valid to Mar 2027'],['Cloud IaaS (af-south)','Hosting, KMS, managed DB, backups','CSOC: physical security and environmental controls at data centres','SOC 2 Type II + ISO 27001 valid']].map(s=>`<div class="exc"><b>${s[0]}</b><div class="muted" style="font-size:12px">${s[1]}</div><p style="font-size:12px;margin:6px 0">${s[2]}</p><span class="chip ok">${s[3]}</span></div>`).join('');
  $('#cuec').innerHTML=['Merchants restrict console access to authorised staff and review it monthly','Merchants notify Swift Lane of bank account changes via the signed letter process','Partner banks protect their SFTP credentials and report compromise within 24h','Partner banks reconcile T+1 settlement files on receipt','Merchants protect POS terminals from tampering and report loss','Merchants do not share admin credentials'].map(s=>`<div class="heal"><i class="ph ph-user-circle-check"></i><span style="font-size:12.5px">${s}</span></div>`).join('');
};
function renderCtl(){const st=$('#ctlSt').value,q=$('#ctlQ').value.toLowerCase();const L=CTL.filter(c=>(!ctlFilter||c.c===ctlFilter)&&(!st||c.st===st)&&(!q||(c.id+c.d).toLowerCase().includes(q)));
  $('#ctlFilterLbl').innerHTML=ctlFilter?`${ctlFilter} · <button class="link" id="clrTsc">clear</button>`:'All criteria';
  $('#ctlTbl').innerHTML=TB(['Control','Description','Frequency','Test','#Population','#Sample','Result','Owner'],L.map(c=>`<tr title="${h(c.note)}"><td class="mono"><b>${c.id}</b></td><td style="white-space:normal;min-width:260px">${c.d}${c.note?`<div class="faint" style="font-size:11px">${c.note}</div>`:''}</td><td>${c.f}</td><td class="muted">${c.test}</td><td class="num">${c.pop}</td><td class="num">${c.sample}</td><td><span class="chip ${c.st==='No exceptions'?'ok':c.st==='Exception'?'warn':c.st==='In testing'?'info':'grey'}">${c.st}</span></td><td>${who(c.own,1)}</td></tr>`));}

/* ---------- SERVICES ---------- */
const SVCS=[['API Gateway','Kong','ok',98,99.98,'1.24K rps','3/3'],['Auth Service','Node.js · OIDC','ok',112,100,'320 rps','2/2'],['Admin Console','Next.js','ok',145,99.97,'85 rps','2/2'],['Transaction Engine','Node.js','ok',168,99.97,'560 rps','6/6'],['Settlement Engine','Python','warn',420,99.82,'40 rps','2/2'],['Wallet / OVA Service','Node.js','ok',131,99.99,'210 rps','3/3'],['Emergent Connector','Go · mTLS','warn',200,99.5,'90 rps','2/2'],['Notification Service','Node.js','ok',120,99.9,'180 rps','2/2'],['PostgreSQL','Primary + replica','ok',2,99.99,'—','2/2'],['Redis Cluster','3 nodes','ok',1,100,'—','3/3'],['Evidence Store','Object storage · WORM','ok',45,100,'—','1/1'],['SFTP Settlement Gateway','PB-03 route','bad',0,97.1,'0','0/1']];
BUILD.services=()=>{const c=k=>SVCS.filter(s=>s[2]===k).length;
  $('#svKpis').innerHTML=[['Total services',SVCS.length,'ph-stack','var(--rf-accent)','All running'],['Healthy',c('ok'),'ph-check-circle','var(--rf-ok)',Math.round(c('ok')/12*100)+'%'],['Degraded',c('warn'),'ph-warning-circle','var(--rf-warn)',Math.round(c('warn')/12*100)+'%'],['Down',c('bad'),'ph-x-circle','var(--rf-bad)',Math.round(c('bad')/12*100)+'%']].map(k=>`<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}<small>${k[4]}</small></div></div></div>`).join('');
  renderSvc();};
function renderSvc(){const q=$('#svQ').value.toLowerCase(),f=$('#svSt').value;const L=SVCS.filter(s=>(!f||s[2]===f)&&(!q||s[0].toLowerCase().includes(q)));
  $('#svTbl').innerHTML=TB(['Service','Status','#Response time','#Uptime','#Throughput','#Instances','Last 24h',''],L.map((s,i)=>`<tr><td><div class="svc"><span class="ic"><i class="ph ${s[0].includes('SQL')||s[0].includes('Redis')?'ph-database':s[0].includes('Gateway')?'ph-shield':s[0].includes('Emergent')?'ph-plugs-connected':'ph-cube'}"></i></span><div><b>${s[0]}</b><div class="faint" style="font-size:11px">${s[1]}</div></div></div></td><td><span class="chip ${s[2]}">${s[2]==='ok'?'Operational':s[2]==='warn'?'Degraded':'Down'}</span></td><td class="num">${s[3]?s[3]+'ms':'—'}</td><td class="num ${s[4]<99.5?'bad-t':s[4]<99.9?'warn-t':'ok-t'}">${s[4]}%</td><td class="num">${s[5]}</td><td class="num">${s[6]}</td><td style="width:110px"><div style="height:24px;width:100px">${spark(wave(24,s[3]||20,(s[3]||20)*.3,i+90,s[2]!=='ok'?.15:0),`var(--rf-${s[2]})`,false)}</div></td><td><button class="iconbtn" data-resp="Restart ${s[0]} (via change ticket)" title="Actions"><i class="ph ph-dots-three-vertical"></i></button></td></tr>`));
  $('#svCount').textContent=`Showing ${L.length} of ${SVCS.length} services`;}

/* ---------- INFRASTRUCTURE ---------- */
const FLOW={cols:[['Users',[['f-users','Users','Admins · merchants · POS','ph-users','ok']]],['Edge',[['f-cdn','CDN + WAF','DDoS · bot rules','ph-cloud','ok'],['f-lb','Load Balancer','L7 · TLS 1.3','ph-arrows-split','ok']]],['Application services',[['f-console','Admin Console','Next.js','ph-browser','ok'],['f-api','API Gateway','Kong','ph-shield','ok'],['f-auth','Auth Service','OIDC · MFA','ph-key','ok'],['f-txn','Payment Service','Txn engine','ph-credit-card','ok'],['f-settle','Settlement Service','T+1','ph-bank','warn'],['f-notif','Notification Service','SMS · email','ph-bell','ok']]],['Data layer',[['f-pg','PostgreSQL','Primary · RLS','ph-database','ok'],['f-redis','Redis Cluster','3 nodes','ph-lightning','ok'],['f-s3','Evidence Store','WORM','ph-archive','ok'],['f-audit','Audit Log','Hash-chained','ph-link','ok']]],['External services',[['f-emg','Emergent Payments','Processor','ph-plugs-connected','warn'],['f-mtn','MTN MoMo','Mobile money','ph-device-mobile','ok'],['f-ghipss','GhIPSS / Banks','Settlement','ph-bank','bad'],['f-sms','SMS Gateway','Alerts · OTP','ph-chat-text','ok']]]],
  edges:[['f-users','f-cdn'],['f-cdn','f-lb'],['f-lb','f-console'],['f-lb','f-api'],['f-api','f-auth'],['f-api','f-txn'],['f-api','f-settle'],['f-api','f-notif'],['f-console','f-auth'],['f-auth','f-pg',1],['f-auth','f-redis',1],['f-txn','f-pg',1],['f-settle','f-pg',1],['f-settle','f-s3',1],['f-txn','f-audit',1],['f-txn','f-emg'],['f-txn','f-mtn'],['f-settle','f-ghipss'],['f-notif','f-sms']]};
let ZOOM=1;
BUILD.infra=()=>{
  $('#flow').innerHTML=`<svg class="wires" id="flowWires"></svg>`+FLOW.cols.map(c=>`<div class="fcol"><div class="lab">${c[0]}</div>${c[1].map(n=>`<div class="node ${n[0]==='f-emg'?'ext':''}" id="${n[0]}" data-fnode="${n[1]}|${n[2]}|${n[4]}" data-tip="${n[1]} · ${n[2]}"><span class="ic"><i class="ph ${n[3]}"></i></span><div style="min-width:0"><b>${n[1]}</b><small>${n[2]}</small></div><span class="st ${n[4]}-t"><span class="dot"></span></span></div>`).join('')}</div>`).join('');
  $('#minimap').innerHTML=`<div class="mm">${FLOW.cols.map(c=>`<div>${c[1].map(n=>`<i class="${n[4]}"></i>`).join('')}</div>`).join('')}</div><span class="mmv"></span>`;
  drawFlow();
  renderMapInto('map2');resInto('2');
};
function drawFlow(){const w=$('#flow'),svg=$('#flowWires');if(!w||!w.offsetParent)return;const wr=w.getBoundingClientRect();let out='';
  FLOW.edges.forEach(([f,t,dep])=>{const A=$('#'+f).getBoundingClientRect(),B=$('#'+t).getBoundingClientRect();
    const x1=(A.right-wr.left)/ZOOM,y1=(A.top+A.height/2-wr.top)/ZOOM,x2=(B.left-wr.left)/ZOOM,y2=(B.top+B.height/2-wr.top)/ZOOM;
    if(x2<x1){const d=`M${(A.left-wr.left)/ZOOM+20} ${(A.bottom-wr.top)/ZOOM}L${(B.left-wr.left)/ZOOM+20} ${(B.top-wr.top)/ZOOM}`;out+=`<path class="wire" d="${d}"/>`;return}
    const mx=(x1+x2)/2,d=`M${x1} ${y1}C${mx} ${y1},${mx} ${y2},${x2} ${y2}`;
    out+=dep?`<path class="wire" data-e="${f}|${t}" style="stroke-dasharray:4 4" d="${d}"/>`:`<path class="wire" data-e="${f}|${t}" d="${d}"/><path class="wire flow ${t==='f-emg'?'emg':''}" data-e="${f}|${t}" d="${d}"/>`});
  svg.innerHTML=out;}
function setZoom(z){ZOOM=Math.max(.6,Math.min(1.4,z));$('#flow').style.transform=`scale(${ZOOM})`;$('#zLbl').textContent=Math.round(ZOOM*100)+'%';$('.mmv').style.transform=`scale(${1/ZOOM})`;drawFlow()}
const INFTBL={
  nodes:[['Node','Role','Zone','CPU','Memory','Pods','Status'],[['ip-10-0-1-21','app','Accra-a','42%','61%','18','ok'],['ip-10-0-1-34','app','Accra-a','38%','58%','16','ok'],['ip-10-0-2-11','app','Accra-b','71%','77%','19','warn'],['ip-10-0-2-40','data','Accra-b','29%','82%','4','ok'],['ip-10-0-3-08','edge','Accra-a','22%','31%','6','ok'],['dr-kms-01','DR standby','Kumasi','6%','24%','12','ok']]],
  cont:[['Container','Image','Node','Restarts','Image scan','Status'],[['txn-engine-6f9c','swiftlane/txn:2.14.0','ip-10-0-1-21','0','0 critical','ok'],['settlement-7b2a','swiftlane/settle:2.9.0','ip-10-0-2-11','3','1 high','warn'],['emergent-conn-4d1e','swiftlane/emg-conn:1.6.3','ip-10-0-1-34','1','0 critical','ok'],['admin-console-9a0b','swiftlane/console:5.1.8','ip-10-0-1-34','0','2 medium','ok'],['sftp-gw-pb03','swiftlane/sftp:1.2.0','ip-10-0-3-08','14','0 critical','bad']]],
  db:[['Database','Engine','Size','Replication lag','Encryption','Last backup','Status'],[['swiftlane_core','PostgreSQL 16','412 GB','0.4s','AES-256 · KMS','02:00 today ✓','ok'],['swiftlane_archive','PostgreSQL 16','2.1 TB','—','AES-256 · KMS','Sun ✓','ok'],['audit_chain','PostgreSQL 16 (append-only)','38 GB','0.2s','AES-256 · KMS','02:00 today ✓','ok'],['session_cache','Redis 7','6 GB','—','TLS','n/a','ok']]],
  net:[['Network','CIDR','Purpose','Ingress rules','Flow logs','Status'],[['vpc-prod','10.0.0.0/16','Production','WAF only','On','ok'],['subnet-data','10.0.2.0/24','Databases','App subnet only','On','ok'],['subnet-dmz','10.0.3.0/24','Edge / SFTP','Partner IP allowlist (12)','On','warn'],['vpn-emergent','IPsec + mTLS','Emergent link','4 CIDRs','On','ok']]],
  sto:[['Bucket','Use','Size','Versioning','WORM','Public access','Status'],[['evidence-vault','Audit evidence','184 GB','On','Compliance 7y','Blocked','ok'],['settlement-files','T+1 files','92 GB','On','Governance 1y','Blocked','ok'],['backups-eu-west','DB backups (offsite)','3.4 TB','On','Compliance 35d','Blocked','ok'],['exports-temp','Report downloads','12 GB','Off','—','Blocked','warn']]]
};
function renderInf(k){const t=INFTBL[k];$('#infTbl').innerHTML=TB(t[0],t[1].map(r=>`<tr>${r.slice(0,-1).map((c,i)=>`<td class="${i?'':'mono'}">${i?c:`<b>${c}</b>`}</td>`).join('')}<td><span class="chip ${r[r.length-1]}">${r[r.length-1]==='ok'?'Healthy':r[r.length-1]==='warn'?'Degraded':'Down'}</span></td></tr>`))}

/* ---------- METRICS & TRACES ---------- */
const MET=[['CPU Usage','%',42,18,'var(--rf-ok)','ph-cpu'],['Memory Usage','%',68,10,'var(--rf-c-sky)','ph-memory'],['Network I/O','GB/s',1.24,.4,'var(--rf-c-peri)','ph-wifi-high'],['Disk I/O','MB/s',320,90,'var(--rf-warn)','ph-hard-drives'],['Request Rate','K rps',2.45,.6,'var(--rf-c-teal)','ph-arrows-down-up'],['Response Time','ms',142,40,'var(--inhouse)','ph-timer'],['Error Rate','%',.31,.2,'var(--rf-bad)','ph-warning'],['Throughput','tps',1180,260,'var(--rf-accent)','ph-gauge']];
let metI=0;
BUILD.metrics=()=>{renderMet();
  $('#mtTiles').innerHTML=`<div class="card" style="display:flex;align-items:center;gap:12px"><div>${ring(68,'var(--rf-c-sky)',78,8)}</div><div><small class="muted" style="font-weight:700">Memory Usage</small><div class="faint" style="font-size:11px">43.5 / 64 GB</div></div></div>`+[['Network I/O','1.24 GB/s',2,'var(--rf-c-peri)'],['Disk I/O','320 MB/s',3,'var(--rf-warn)'],['Request Rate','2.45K rps',4,'var(--rf-c-teal)']].map(r=>`<div class="card"><small class="muted" style="font-weight:700">${r[0]}</small><div style="font-family:Sora;font-size:21px;font-weight:600">${r[1]}</div><div style="height:30px">${spark(wave(24,50,15,r[2]+200),r[3])}</div></div>`).join('');
  $('#trTbl').innerHTML=TB(['Trace ID','Root span','Service','#Duration','#Spans','Status','When'],TRACES.map((t,i)=>`<tr class="click" data-trace="${i}"><td class="mono">${t[0]}</td><td><b>${t[1]}</b></td><td>${t[2]}</td><td class="num ${t[3]>800?'warn-t':''}">${t[3]}ms</td><td class="num">${t[4]}</td><td><span class="chip ${t[5]}">${t[5]==='ok'?'OK':t[5]==='warn'?'Slow':'Error'}</span></td><td class="faint">${t[6]}</td></tr>`));};
const TRACES=[['trace_3c4f588a2d','POST /v2/collections/momo','api-gateway',412,7,'ok','12s ago'],['trace_a1b2c3d4e5','POST /v2/cards/authorize','emergent-connector',1240,9,'warn','40s ago'],['trace_9f2c41e41a','POST /settlements/trigger','settlement-engine',388,6,'bad','08:12'],['trace_77d0a9be13','GET /v2/transactions','api-gateway',96,4,'ok','1m ago'],['trace_c0ffee91b4','POST /webhooks/emergent','emergent-connector',88,5,'bad','2m ago'],['trace_5e5e12aa90','POST /wallet/fund','wallet-ova',230,6,'ok','3m ago']];
function renderMet(){$('#mtList').innerHTML=MET.map((m,i)=>`<button class="nav-item ${i===metI?'active':''}" data-met="${i}" style="height:36px"><i class="ph ${m[5]}"></i>${m[0]}</button>`).join('');
  const m=MET[metI];$('#mtTitle').textContent=`${m[0]} (${m[1]})`;
  areaChart('mtChart',{labels:hoursLabels(96),pill:true,fy:v=>m[2]<10?v.toFixed(1):Math.round(v),fv:v=>(m[2]<10?(+v).toFixed(2):Math.round(v))+(m[1]==='%'?'%':''),ymax:m[1]==='%'&&m[2]>10?100:undefined,series:[{n:m[0],c:m[4],data:wave(96,m[2],m[3],metI*11+5,.03,0)}]});}
function traceDrawer(i){const t=TRACES[i];const spans=[[t[2],0,t[3]],['auth-svc · verify token',4,22],['rbac · check role',28,6],['postgres · SELECT',36,18],[t[2].includes('emergent')?'emergent · POST /authorize':'rails · request',60,Math.round(t[3]*.6)],['audit-log · append',t[3]-40,12],['response',t[3]-20,18]].slice(0,t[4]);
  openDrawer(`<div class="dh"><div style="flex:1"><div class="mono faint">${t[0]}</div><h3 style="font-size:17px">${t[1]}</h3><div style="display:flex;gap:6px;margin-top:6px"><span class="chip ${t[5]}">${t[3]}ms</span><span class="chip grey">${t[4]} spans</span></div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><div class="wf">${spans.map(s=>`<div class="wfr"><span class="mono" style="font-size:11px">${s[0]}</span><div class="wft"><span style="left:${s[1]/t[3]*100}%;width:${Math.max(1.5,s[2]/t[3]*100)}%"></span></div><span class="mono faint" style="font-size:11px">${s[2]}ms</span></div>`).join('')}</div>${t[5]==='bad'?`<div class="card" style="background:color-mix(in srgb,var(--rf-bad) 10%,var(--rf-surface-2));padding:12px;font-size:12.8px">${t[1].includes('settle')?'This is the 06:12 Trigger Selected call from INC-2026-0417. The rbac span returned <b>allow</b> for role RM because the endpoint had no server-side policy. Fixed by CHG-2318.':'HMAC signature mismatch: the request was rejected before processing, so no state changed.'}</div>`:''}</div>`)}

/* ---------- API KEYS ---------- */
let KEYS=[['Emergent Payments OAuth client','Outbound · client-credentials','sp','payments:write settlements:read','18 Sep','2m ago','72d','ok'],['Emergent webhook HMAC secret','Inbound signature','sp','webhooks:verify','18 Sep','40s ago','72d','ok'],['MTN MoMo API (collections)','Outbound','sp','collections','02 Aug','1s ago','25d','warn'],['CalBank settlement API','Outbound · mTLS','yb','settlement:submit','14 May','1h ago','5d','bad'],['Partner Bank PB-03 SFTP key','Outbound SFTP','yb','sftp:put','01 Mar','2d ago','Rotated by bank','bad'],['SIEM ingestion token','Internal','hc','logs:write','01 Oct','1s ago','52d','ok'],['Merchant API · Kofi Brokers ••7731','Merchant','ka','transactions:read','11 Jan','Revoked today','—','grey']];
BUILD.apikeys=()=>{
  $('#akKpis').innerHTML=[['Active keys','46','ph-key','var(--rf-accent)'],['Expiring < 30d','3','ph-clock-countdown','var(--rf-warn)'],['Unused > 90d','5','ph-moon','var(--rf-faint)'],['Leaked-secret scans','0 hits','ph-shield-check','var(--rf-ok)']].map(k=>`<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}</div></div></div>`).join('');renderKeys();};
function renderKeys(){$('#akTbl').innerHTML=TB(['Name','Type','Key','Scopes','Owner','Created','Last used','Expires','Status',''],KEYS.map((k,i)=>`<tr><td><b>${k[0]}</b></td><td class="muted">${k[1]}</td><td class="masked">bp_${k[7]==='grey'?'revoked':'live'}_••••${hex(4)}</td><td class="mono faint" style="font-size:11px">${k[3]}</td><td>${who(k[2],1)}</td><td class="mono">${k[4]}</td><td class="faint">${k[5]}</td><td class="${k[7]==='bad'?'bad-t':k[7]==='warn'?'warn-t':''}">${k[6]}</td><td><span class="chip ${k[7]}">${k[7]==='ok'?'Active':k[7]==='warn'?'Rotate soon':k[7]==='bad'?'Action needed':'Revoked'}</span></td><td>${k[7]!=='grey'?`<button class="btn sm rw" data-resp="Rotate ${k[0]}"><i class="ph ph-arrows-clockwise"></i>Rotate</button>`:''}</td></tr>`))}

/* ---------- SETTINGS ---------- */
BUILD.settings=()=>{
  $('#thr').innerHTML=[['Wallet funding / OVA transfer threshold','GHS',50000,'CR-03'],['Business hours start (GMT)','',"06:00",'HI-01'],['Business hours end (GMT)','',"22:00",'HI-01'],['Bulk export row limit','rows',5000,'HI-04'],['Exports per user per hour','',3,'HI-04'],['Settlement-redirect window','hours',72,'CR-02'],['Failed logins before alert (10 min)','',5,'HI-01'],['BoG CISD notification SLA','hours',24,'Reg'],['DPC (Act 843) notification SLA','hours',72,'Reg'],['Session idle timeout','min',15,'A.8.5']].map(r=>`<div class="frow"><label>${r[0]} <span class="chip grey" style="height:18px">${r[3]}</span></label><div style="display:flex;align-items:center;gap:6px"><input class="inp rw" value="${r[2]}" style="width:110px;text-align:right" data-thr>${r[1]?`<span class="faint" style="font-size:12px;width:36px">${r[1]}</span>`:'<span style="width:36px"></span>'}</div></div>`).join('');
  $('#maskPol').innerHTML=[['Card PAN','First 6 / last 4'],['MSISDN','Last 3 digits'],['Bank account','Last 4 digits'],['TIN','Fully masked'],['Email','j***@domain'],['API keys / tokens','Never shown'],['Unmask','Break-glass · reason · 15 min · Commander alerted']].map(r=>`<div class="srow"><span class="nm">${r[0]}</span><span class="muted" style="font-size:12px">${r[1]}</span><button class="tg on" disabled aria-label="locked"></button></div>`).join('');
  $('#routing').innerHTML=[['Critical','hc','ka','SMS + push + email'],['High','ka','ad','Push + email'],['Medium','ad','ka','Email digest'],['Regulator clocks','ae','hc','SMS + email'],['Engineering (CI / deploy)','sp','ot','Chat + email']].map(r=>`<div class="srow"><span class="chip ${r[0]==='Critical'?'bad':r[0]==='High'?'warn':'grey'}" style="width:140px;justify-content:center">${r[0]}</span><div class="who" style="flex:1">${av(r[1],1)}<small>${P[r[1]].n} → backup ${P[r[2]].n.split(' ')[0]}</small></div><span class="faint" style="font-size:11.5px">${r[3]}</span></div>`).join('');
};

/* ---------- shared map + resources ---------- */
function resInto(sfx){const res=[{n:'Compute',v:42,c:'var(--rf-c-sky)'},{n:'Memory',v:27,c:'var(--rf-c-teal)'},{n:'Storage',v:19,c:'var(--rf-c-peri)'},{n:'Network',v:12,c:'var(--emergent)'}];
  $('#resDonut'+sfx).innerHTML=donut(res,118,15,`<text x="59" y="56" text-anchor="middle" style="fill:var(--rf-faint);font-size:10px">Total</text><text x="59" y="74" text-anchor="middle" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:15px">24 nodes</text>`);
  $('#resLegend'+sfx).innerHTML=res.map(r=>`<span><span class="sq" style="background:${r.c}"></span>${r.n}<b>${r.v}%</b></span>`).join('');
  $('#resTiles'+sfx).innerHTML=[['CPU','42%','var(--rf-c-sky)',4],['Memory','68%','var(--rf-c-teal)',5],['Disk','55%','var(--rf-c-peri)',6]].map(r=>`<div class="card" style="padding:10px 12px"><small class="muted" style="font-weight:700">${r[0]}</small><div style="font-family:Sora;font-size:19px;font-weight:600">${r[1]}</div><div style="height:30px">${spark(wave(24,50,20,r[3]),r[2])}</div></div>`).join('');}

/* ===================== DRAWER (event detail) ===================== */
function openDrawer(html){$('#drawer').innerHTML=html;$('#drawer').classList.add('on');$('#scrim').classList.add('on');$('#drawer').setAttribute('aria-hidden','false')}
function closeAll(){['#drawer','#scrim','#modal','#palette'].forEach(s=>$(s).classList.remove('on'));$$('.dd').forEach(d=>d.classList.remove('on'));$('#nodePop')?.classList.remove('on')}
let unmasked=null,bgTimer=null;
function eventDrawer(id){
  const e=EVENTS.find(x=>x.id===id);if(!e)return;
  const um=unmasked&&unmasked.id===id;
  const ap=e.approval==='Checker approved'||e.approval==='Reason given'?'ok':e.approval==='Pending checker'?'warn':'bad';
  openDrawer(`<div class="dh"><div class="svc"><span class="ic" style="width:40px;height:40px;font-size:20px"><i class="ph ${e.a.ic}"></i></span></div><div style="flex:1"><div class="mono faint">${e.id} · ${e.t.toISOString().replace('T',' ').slice(0,19)} GMT</div><h3 style="font-size:17px">${e.a.k}</h3><div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap"><span class="chip ${ap}">${e.approval}</span><span class="chip ${e.src==='Emergent'?'emg':'inh'}">${e.src}</span><span class="chip acc">${e.a.f}</span><span class="chip ${e.risk>80?'bad':e.risk>55?'warn':'grey'}">Risk ${e.risk}</span></div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db">
    <dl class="kv"><dt>Actor</dt><dd>${e.actor} <span class="faint">(${e.role})</span></dd><dt>IP / device</dt><dd>${e.ip} · ${e.device}</dd><dt>Merchant</dt><dd>${e.merchant} · <span class="masked">${mMid(e.mid)}</span></dd>
    <dt>Amount</dt><dd>${e.amt?'GHS '+e.amt.toLocaleString('en-GB',{minimumFractionDigits:2}):'—'}</dd>
    <dt>Settlement a/c</dt><dd class="masked ${um?'unmasked':''}">${um?unmasked.acct:mAcct(e.acct)}</dd>
    <dt>Customer MSISDN</dt><dd class="masked ${um?'unmasked':''}">${um?'+'+e.msisdn:mMsisdn(e.msisdn)}</dd>
    <dt>Narration</dt><dd>${e.narration}</dd><dt>Original txn</dt><dd>${e.a.k.includes('Reversal')?(e.orig?`<span class="mono">${e.orig}</span>`:'<span class="bad-t">Not linked (F8)</span>'):'n/a'}</dd>
    <dt>Maker / checker</dt><dd>${e.actor} / ${e.approval==='Checker approved'?'finance.user02':'<span class="bad-t">—</span>'}</dd></dl>
    ${um?`<div class="card" style="background:color-mix(in srgb,var(--rf-warn) 10%,var(--rf-surface-2));padding:10px 12px;font-size:12.5px"><i class="ph ph-timer warn-t"></i> Break-glass window: <b class="mono" id="bgLeft"></b> remaining · Commander alerted · reason logged</div>`:
    `<button class="btn rw" id="unmaskBtn" style="justify-self:start"><i class="ph ph-eye"></i>Reveal masked fields (break-glass)</button>`}
    <div><div class="cap" style="margin-bottom:8px">Rules matched</div><div style="display:flex;gap:6px;flex-wrap:wrap">${e.risk>80?'<span class="chip bad">CR-02 A/c change → settle</span>':''}${e.approval==='No checker'?'<span class="chip bad">CR-03 No second approver</span>':''}${e.amt&&e.amt>50000?'<span class="chip warn">CR-04 Above GHS 50k</span>':''}${e.a.k.includes('Reversal')&&!e.orig?'<span class="chip warn">HI-05 Reversal w/o ref</span>':''}<span class="chip grey">Logged · hash ${hex(8)}…</span></div></div>
    <div><div class="cap" style="margin-bottom:8px">Response actions <span class="faint" style="text-transform:none;letter-spacing:0;font-weight:600">· go to approval, never direct to production</span></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn danger rw" data-resp="Hold settlement"><i class="ph ph-hand"></i>Hold settlement</button><button class="btn rw" data-resp="Revoke user session"><i class="ph ph-sign-out"></i>Revoke session</button><button class="btn rw" data-open-case><i class="ph ph-siren"></i>Open case</button><button class="btn rw" data-resp="Mark as expected"><i class="ph ph-check"></i>Mark expected</button></div></div>
    <div><div class="cap" style="margin-bottom:8px">Analyst notes</div><div class="thread">
      <div class="cmt">${av('ad')}<div class="body"><div class="meta"><b>${P.ad.n}</b><span class="chip grey" style="height:18px">${P.ad.r}</span><span class="t">${ago(e.mins+4)}</span></div><p>${e.approval==='No checker'?`No second approver recorded. ${e.actor} has done ${2+e.risk%5} similar actions this week — escalating to L2.`:`Looks routine, matches the merchant's usual pattern. Leaving open for L2 sign-off.`}</p></div></div>
      ${e.risk>80?`<div class="cmt">${av('ka')}<div class="body"><div class="meta"><b>${P.ka.n}</b><span class="chip grey" style="height:18px">${P.ka.r}</span><span class="t">${ago(Math.max(0,e.mins-1))}</span></div><p>Linked to INC-2026-0417. Do not release; Henry Cobblah is the checker.</p></div></div>`:''}
    </div></div>
  </div>`);
  if(um)tickBg();
}
function tickBg(){const el=$('#bgLeft');if(!el||!unmasked)return;const s=Math.max(0,Math.round((unmasked.until-Date.now())/1000));el.textContent=`${pad(Math.floor(s/60))}:${pad(s%60)}`}
function breakGlass(id){
  $('#modal').innerHTML=`<div style="display:flex;gap:12px;align-items:flex-start"><div class="ai" style="width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:color-mix(in srgb,var(--rf-warn) 18%,transparent);color:var(--rf-warn);font-size:22px"><i class="ph-fill ph-lock-key-open"></i></div><div><h3>Break-glass unmask</h3><p class="muted" style="margin:4px 0 0;font-size:12.8px">Reveals masked fields on <b>${id}</b> for 15 minutes. Your reason, identity and device are logged and the Commander (Henry Cobblah) is alerted.</p></div></div>
  <label>Reason (min 20 characters)</label><textarea class="inp" id="bgReason" placeholder="e.g. Verifying bank account against signed merchant letter for INC-2026-0417"></textarea>
  <label>Linked case / ticket</label><input class="inp" id="bgTicket" style="width:100%" value="INC-2026-0417">
  <label style="display:flex;gap:8px;align-items:center;color:var(--rf-text)"><input type="checkbox" id="bgAck"> I confirm this is necessary and proportionate (Act 843 s.19)</label>
  <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px"><button class="btn" data-close>Cancel</button><button class="btn primary" id="bgGo"><i class="ph ph-key"></i>Authenticate &amp; reveal</button></div>`;
  $('#modal').classList.add('on');$('#scrim').classList.add('on');
  $('#bgGo').onclick=()=>{
    if($('#bgReason').value.trim().length<20)return toast('Reason too short','ph-warning','var(--rf-warn)','At least 20 characters are required');
    if(!$('#bgAck').checked)return toast('Please confirm the declaration','ph-warning','var(--rf-warn)');
    $('#bgGo').innerHTML='<i class="ph ph-fingerprint"></i>Touch your security key…';$('#bgGo').disabled=true;
    setTimeout(()=>{const e=EVENTS.find(x=>x.id===id);unmasked={id,acct:e.acct.replace(/(\d{3})(\d{3})(\d+)/,'$1 $2 $3'),until:Date.now()+15*60000};
      $('#modal').classList.remove('on');eventDrawer(id);toast('Break-glass granted · 15 min','ph-lock-key-open','var(--rf-warn)','Logged to audit chain · Henry Cobblah alerted');
      $('#bgHist').innerHTML=`<div class="srow"><i class="ph ph-lock-key-open warn-t"></i><span class="nm">${id} · ${h($('#bgTicket').value)}</span><span class="faint">just now</span></div>`;
      LOGS.unshift({id:++LOGSEQ,t:new Date(),lv:'AUDIT',s:'swiftlane-admin',m:`BREAK_GLASS unmask event=${id} actor=${P[ME].n} ticket=${$('#bgTicket').value} window=15m`,rid:'req_'+hex(10),tr:'trace_'+hex(10),host:'shield-ui'});renderLogs();renderMiniLog();
    },1300);
  };
}

/* ===================== PALETTE ===================== */
const PAL=[...Object.entries(TITLES).map(([k,v])=>({t:v,ic:'ph-arrow-right',s:'View',run:()=>go(k)})),
  ...FIND.map(f=>({t:`${f.id} — ${f.t}`,ic:'ph-wrench',s:f.sev,run:()=>{go('remediation');setTimeout(()=>findDrawer(f.id),120)}})),
  ...INTEG.map(i=>({t:i.n,ic:'ph-plugs',s:i.via,run:()=>{go('gateways');$('#gwSearch').value=i.n.split(' ')[0];renderGw()}})),
  {t:'Open INC-2026-0417 (settlement redirection)',ic:'ph-siren',s:'Case',run:()=>go('incidents')},
  {t:'Toggle light / dark theme',ic:'ph-moon-stars',s:'Action',run:()=>toggleTheme()},
  {t:'Live tail logs',ic:'ph-terminal-window',s:'Action',run:()=>go('logs')}];
let palI=0;
function openPal(){$('#palette').classList.add('on');$('#scrim').classList.add('on');$('#palIn').value='';palI=0;renderPal();setTimeout(()=>$('#palIn').focus(),30)}
function renderPal(){const q=$('#palIn').value.toLowerCase();const L=PAL.filter(p=>!q||p.t.toLowerCase().includes(q)||p.s.toLowerCase().includes(q)).slice(0,12);palI=Math.min(palI,L.length-1);
  $('#palRes').innerHTML=L.map((p,i)=>`<div class="it ${i===palI?'on':''}" data-pi="${PAL.indexOf(p)}"><i class="ph ${p.ic}"></i>${h(p.t)}<small>${p.s}</small></div>`).join('')||'<div class="it muted">No results</div>'}

/* ===================== MISC UI ===================== */
function toast(t,ic='ph-check-circle',c='var(--rf-accent)',sub=''){const d=document.createElement('div');d.className='toast';d.style.setProperty('--c',c);d.innerHTML=`<i class="ph-fill ${ic}"></i><div><b>${t}</b>${sub?`<span class="muted" style="font-size:12px">${sub}</span>`:''}</div>`;$('#toasts').appendChild(d);setTimeout(()=>{d.style.transition='opacity .3s';d.style.opacity=0;setTimeout(()=>d.remove(),300)},3800)}
function toggleTheme(){const html=document.documentElement,n=html.dataset.rfTheme==='dark'?'light':'dark';html.dataset.rfTheme=n;$('#themeBtn i').className='ph '+(n==='dark'?'ph-moon-stars':'ph-sun');try{localStorage.setItem('sl-dc-theme',n)}catch(e){}}
function findDrawer(id){const f=FIND.find(x=>x.id===id);openDrawer(`<div class="dh"><div style="flex:1"><div style="display:flex;gap:6px"><span class="mono faint">${f.id}</span><span class="chip ${sevC[f.sev]}">${f.sev}</span><span class="chip grey">${f.st}</span></div><h3 style="font-size:17px;margin-top:6px">${f.t}</h3><div class="sub muted" style="font-size:12px">${f.map}</div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><dl class="kv"><dt>Owner</dt><dd>${P[f.own].n}</dd><dt>Target date</dt><dd>${f.due}</dd><dt>Progress</dt><dd>${f.pct}%</dd><dt>Evidence</dt><dd>${f.ev} items</dd><dt>Retest</dt><dd>${f.st==='Closed'?'<span class="ok-t">Passed</span>':f.st==='Retest'?'<span class="info-t">Scheduled</span>':'<span class="faint">Not yet</span>'}</dd></dl><div class="bar"><span style="width:${f.pct}%"></span></div><div class="cap">Updates</div><div class="thread"><div class="cmt">${av(f.own)}<div class="body"><div class="meta"><b>${P[f.own].n}</b><span class="t">2d ago</span></div><p>${f.st==='Closed'?'Fix verified in production. Evidence is uploaded and iSolve passed the retest.':f.pct>50?'Fix is in staging. Waiting for the retest slot with iSolve next week.':'Scoped with the dev team. Design for the change is in review, target date holds for now.'}</p></div></div><div class="cmt">${av('hc')}<div class="body"><div class="meta"><b>${P.hc.n}</b><span class="t">1d ago</span></div><p>${f.sev==='Critical'?'This stays at the top of the board pack until it\'s closed. Weekly update to me and Henry, please.':'Thanks. Keep the evidence linked so it counts for the SOC 2 window.'}</p></div></div></div></div>`)}

/* ===================== EVENTS ===================== */
document.addEventListener('click',e=>{
  const t=e.target;
  const g=t.closest('[data-go]');if(g&&!t.closest('.drawer')){go(g.dataset.go);return}
  if(t.closest('[data-close]')||t===$('#scrim')){closeAll();return}
  const ev=t.closest('[data-ev]');if(ev){eventDrawer(ev.dataset.ev);return}
  if(t.closest('#unmaskBtn')){const id=$('#drawer .mono').textContent.split(' ')[0];breakGlass(id);return}
  if(t.closest('[data-open-case]')){closeAll();go('incidents');return}
  const rs=t.closest('[data-resp]');if(rs){toast(rs.dataset.resp+' — approval requested','ph-users-three','var(--rf-info)','Maker: '+P[ME].n+' · Checker: '+(ME==='hc'?'Henry Cobblah':'Henry Cobblah (Commander)'));return}
  const al=t.closest('[data-alert]');if(al){const a=ALERTS[+al.dataset.alert];if(a.case||$('#v-incidents.on')==null){go('incidents')}toast(a.t,'ph-siren',`var(--rf-${sevC[a.sev]==='grey'?'faint':sevC[a.sev]})`,a.s);return}
  const nd=t.closest('[data-node]');if(nd){const id=nd.dataset.node,p=$('#nodePop'),ar=$('#arch').getBoundingClientRect(),r=nd.getBoundingClientRect();const info=NINFO[id]||['No open alerts','Healthy'];p.innerHTML=`<b style="font-size:13px">${nd.querySelector('b').textContent}</b><div class="faint" style="margin-bottom:8px">${nd.querySelector('small').textContent}</div><dl class="kv"><dt>Status</dt><dd class="${HOT.includes(id)?'bad-t':'ok-t'}">${HOT.includes(id)?'Attention':'Healthy'}</dd><dt>Signals</dt><dd style="white-space:normal">${info[0]}</dd><dt>Note</dt><dd>${info[1]}</dd><dt>p95</dt><dd>${80+ri(300)}ms</dd></dl>`;p.style.left=Math.min(r.left-ar.left,ar.width-260)+'px';p.style.top=(r.bottom-ar.top+6)+'px';p.classList.add('on');e.stopPropagation();return}
  if(!t.closest('#nodePop'))$('#nodePop')?.classList.remove('on');
  const gi=t.closest('[data-integ]');if(gi){const s=INTEG[+gi.dataset.integ];openDrawer(`<div class="dh"><div class="svc"><span class="ic" style="width:40px;height:40px;font-size:20px"><i class="ph ${s.ic}"></i></span></div><div style="flex:1"><h3 style="font-size:17px">${s.n}</h3><div style="display:flex;gap:6px;margin-top:6px"><span class="chip ${s.st}">${s.st==='ok'?'Operational':s.st==='warn'?'Degraded':'Down'}</span><span class="chip ${s.via==='Emergent'?'emg':'inh'}">${s.via}</span></div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><div id="dLat" style="height:180px;position:relative"></div><dl class="kv"><dt>Type</dt><dd>${s.k}</dd><dt>Uptime 30d</dt><dd>${s.up}%</dd><dt>Error rate</dt><dd>${s.err}%</dd><dt>Auth failures 24h</dt><dd>${s.auth}</dd><dt>Cert / key expiry</dt><dd>${s.cert} days</dd><dt>Transport</dt><dd>${s.via==='Emergent'?'mTLS + OAuth2 · HMAC webhooks':'TLS 1.3 · IP allowlist · API key in Vault'}</dd></dl><div class="thread"><div class="cmt">${av('sp')}<div class="body"><div class="meta"><b>${P.sp.n}</b><span class="chip grey" style="height:18px">Dev Team Head</span><span class="t">35m ago</span></div><p>${s.st==='bad'?'SFTP key on their side was rotated without notice. Raised with the bank\'s ops desk, ticket open. Files for 08 Nov are queued.':s.st==='warn'?'Latency is up since the Emergent maintenance window last night. They\'ve acknowledged; watching the error budget.':'No issues. Cert renewal is scheduled in the change calendar.'}</p></div></div></div></div>`);requestAnimationFrame(()=>areaChart('dLat',{labels:hoursLabels(48),fv:v=>Math.round(v)+'ms',series:[{n:'p95',c:s.via==='Emergent'?'var(--emergent)':'var(--inhouse)',data:wave(48,s.p95||120,(s.p95||120)*.3,s.n.length,s.st!=='ok'?.1:0)}]}));return}
  const ap=t.closest('[data-appr]');if(ap){const[i,d]=ap.dataset.appr.split('|');if(!canApprove())return toast('Only the Commander can approve','ph-lock-simple','var(--rf-warn)','Checker for response actions: Henry Cobblah (backup: Henry Cobblah)');const a=APPR[+i];a.st=d==='approve'?'approved':'rejected';a.by=ME;renderAppr();auditLog(`APPROVAL ${a.st.toUpperCase()} "${a.act}" target="${a.tgt}" checker=${P[ME].n} maker=${P[a.req].n}`);toast(`${a.act}: ${a.st}`,d==='approve'?'ph-check-circle':'ph-x-circle',d==='approve'?'var(--rf-ok)':'var(--rf-bad)','Maker '+P[a.req].n+' · checker '+P[ME].n+' · audit-logged');return}
  const mg=t.closest('[data-msg]');if(mg){toast('Message to '+P[mg.dataset.msg].n,'ph-chat-circle-text','var(--rf-accent)','Opened in Communications Control');go('comms');return}
  const au=t.closest('[data-auto]');if(au){const a=AUTOS[+au.dataset.auto];a[6]=a[6]?0:1;renderAutos();auditLog(`AUTOMATION ${a[6]?'ENABLED':'DISABLED'} "${a[0]}" by ${P[ME].n}`);toast(`${a[0]}: ${a[6]?'enabled':'disabled'}`,'ph-robot','var(--rf-accent)','Change logged');return}
  const ar=t.closest('[data-airev]');if(ar){const[i,d]=ar.dataset.airev.split('|');AIREV[+i][4]=d;renderAiReview();toast('AI suggestion '+d.toLowerCase(),'ph-brain','var(--rf-accent)','Feedback goes into the next model training');return}
  const ak=t.closest('[data-ask]');if(ak){askAI(ak.dataset.ask);return}
  const pt=t.closest('[data-partner]');if(pt){const p=PARTNERS[+pt.dataset.partner];openDrawer(`<div class="dh"><div style="flex:1"><div style="display:flex;gap:6px"><span class="chip ${p[2]==='T1'?'acc':'grey'}">${p[2]}</span><span class="chip grey">${p[1]}</span></div><h3 style="font-size:17px;margin-top:6px">${p[0]}</h3><div class="muted" style="font-size:12px">${p[3]}</div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><div style="display:flex;align-items:center;gap:16px">${ring(p[9],p[9]<65?'var(--rf-bad)':p[9]<80?'var(--rf-warn)':'var(--rf-ok)',96,10)}<dl class="kv" style="flex:1"><dt>SLA</dt><dd>${p[4]}</dd><dt>SOC 2</dt><dd>${p[5]}</dd><dt>ISO 27001</dt><dd>${p[6]}</dd><dt>PCI</dt><dd>${p[7]}</dd><dt>DPA</dt><dd>${p[8]}</dd><dt>Owner</dt><dd>${P[p[10]].n}</dd><dt>Next review</dt><dd>${p[11]}</dd></dl></div><div class="thread"><div class="cmt">${av(p[10])}<div class="body"><div class="meta"><b>${P[p[10]].n}</b><span class="t">2d ago</span></div><p>${p[0].startsWith('Emergent')?'Their ISO certificate expires in 52 days. I\'ve asked for the renewal audit date and the bridge letter. The right-to-audit clause (ISO OFI-05) goes into the renewal draft.':p[11]==='Overdue'?'Their DDQ is 9 days overdue and the SFTP key was rotated without notice. Escalated to their head of operations.':'Annual review is on track; evidence is in the vault.'}</p></div></div><div class="cmt">${av('hc')}<div class="body"><div class="meta"><b>${P.hc.n}</b><span class="chip grey" style="height:18px">Commander</span><span class="t">1d ago</span></div><p>${p[9]<65?'If this isn\'t fixed by Friday, we move settlement for their merchants to CalBank as a contingency.':'Thanks. Keep it on the quarterly vendor review.'}</p></div></div></div></div>`);return}
  const io=t.closest('[data-iso]');if(io){isoDrawer(io.dataset.iso);return}
  const ts=t.closest('[data-tsc]');if(ts){ctlFilter=ts.dataset.tsc;renderCtl();$('#ctlTbl').scrollIntoView({behavior:'smooth',block:'center'});return}
  if(t.closest('#clrTsc')){ctlFilter='';renderCtl();return}
  const mt=t.closest('[data-met]');if(mt){metI=+mt.dataset.met;renderMet();return}
  const tr=t.closest('[data-trace]');if(tr){traceDrawer(+tr.dataset.trace);return}
  const fn=t.closest('[data-fnode]');if(fn){const[a,b,c]=fn.dataset.fnode.split('|');toast(a,'ph-cube',c==='ok'?'var(--rf-ok)':c==='warn'?'var(--rf-warn)':'var(--rf-bad)',`${b} · ${c==='ok'?'Healthy':c==='warn'?'Degraded':'Down'} · p95 ${80+ri(200)}ms`);return}
  const fd=t.closest('[data-find]');if(fd){findDrawer(fd.dataset.find);return}
  const lg=t.closest('[data-log]');if(lg){showLog(LOGS.find(x=>x.id===+lg.dataset.log));return}
  const sd=t.closest('[data-sod]');if(sd){const[u,a,v]=sd.dataset.sod.split('|');toast(v==='2'?'SoD conflict':v==='1'?'Excess privilege':'No conflict',v==='2'?'ph-x-circle':'ph-info',v==='2'?'var(--rf-bad)':v==='1'?'var(--rf-warn)':'var(--rf-ok)',`${u} → ${a}`);return}
  const re=t.closest('[data-re]');if(re&&!document.body.classList.contains('readonly')){const[i,em]=re.dataset.re.split('|');const c=THREAD[+i];c.re=c.re||{};c.re[em]=(c.re[em]||0)+1;renderThread();return}
  const pi=t.closest('[data-pi]');if(pi){closeAll();PAL[+pi.dataset.pi].run();return}
  const sp=t.closest('[data-suspend]');if(sp){toast('Suspend '+sp.dataset.suspend+' — approval requested','ph-hand','var(--rf-info)','Checker: Henry Cobblah (Commander) · via MDM API');return}
  const rv=t.closest('[data-revoke]');if(rv){SESS.splice(+rv.dataset.revoke,1);renderSess();toast('Session revoked','ph-sign-out','var(--rf-ok)');return}
  if(t.closest('[data-export]')){toast('Export queued with reason prompt','ph-download-simple','var(--rf-info)','Masked CSV · row count + file hash logged');return}
  const seg=t.closest('.seg button');if(seg){$$('button',seg.parentElement).forEach(b=>b.classList.toggle('on',b===seg));const p=seg.parentElement;
    if(p.id==='gwSeg')renderGw();else if(p.id==='sevSeg')renderQueue();else if(p.id==='remSeg')renderRem();
    else if(p.id==='archMode'){$('#arch').classList.toggle('threat',seg.textContent.includes('Threat'))}
    else if(p.hasAttribute('data-range')){(window.slRange||reseedOverview)(seg.textContent)}}
  const tb=t.closest('.tabs button');if(tb){$$('button',tb.parentElement).forEach(b=>b.classList.toggle('on',b===tb));if(tb.dataset.i){const k=tb.dataset.i;$('[data-ipane="ov"]').hidden=k!=='ov';$('[data-ipane="tbl"]').hidden=k==='ov';if(k!=='ov')renderInf(k);else requestAnimationFrame(drawFlow)}if(tb.dataset.t){$$('#caseCard [data-pane]').forEach(p=>p.hidden=p.dataset.pane!==tb.dataset.t)}}
  if(!t.closest('.dd')&&!t.closest('#bellBtn')&&!t.closest('#userBtn'))$$('.dd').forEach(d=>d.classList.remove('on'));
});
function reseedOverview(r){const n={'24h':48,'7d':42,'30d':30,'90d':45}[r]||48,seed=r.length*13+n,labels=r==='24h'?hoursLabels(n):dayLabels(n);
  areaChart('evChart',{labels,series:[{n:'In-house core',c:'var(--inhouse)',data:wave(n,140,60,seed,.04)},{n:'Emergent connector',c:'var(--emergent)',data:wave(n,70,40,seed+5,.06)}]});
  areaChart('errChart',{labels,pill:true,slo:1,ymax:1.6,fy:v=>v.toFixed(1)+'%',fv:v=>(+v).toFixed(2)+'%',series:[{n:'Error rate',c:'var(--rf-c-peri)',data:wave(n,.42,.35,seed+9,.05,.05)}]});
  toast('Range: '+r,'ph-calendar','var(--rf-accent)')}
$$('[data-reseed]').forEach(s=>s.addEventListener('change',()=>{const o=CHARTS[s.dataset.reseed];o.series.forEach((x,i)=>x.data=wave(x.data.length,x.data.reduce((a,b)=>a+b)/x.data.length,Math.max(...x.data)/2.5,Math.floor(Math.random()*999),.05,o.slo?0.05:0));if(s.value.includes('7'))o.labels=dayLabels(o.series[0].data.length);else o.labels=hoursLabels(o.series[0].data.length);areaChart(s.dataset.reseed,o)}));

$('#navToggle').onclick=()=>innerWidth<=1100?document.body.classList.toggle('navopen'):(document.body.classList.toggle('mini'),setTimeout(()=>{redrawCharts();drawWires()},250));
$('#themeBtn').onclick=toggleTheme;
$('#termBtn').onclick=()=>go('logs');
$('#openPalette').onclick=openPal;
$('#palIn').addEventListener('input',()=>{palI=0;renderPal()});
$('#palIn').addEventListener('keydown',e=>{const items=$$('#palRes [data-pi]');if(e.key==='ArrowDown'){palI=Math.min(palI+1,items.length-1);renderPal();e.preventDefault()}else if(e.key==='ArrowUp'){palI=Math.max(palI-1,0);renderPal();e.preventDefault()}else if(e.key==='Enter'&&items[palI]){closeAll();PAL[+items[palI].dataset.pi].run()}});
document.addEventListener('keydown',e=>{if((e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==='k'){e.preventDefault();openPal()}if(e.key==='Escape')closeAll();if(e.key==='Enter'&&(e.metaKey||e.ctrlKey)&&document.activeElement===$('#cmtText'))postComment()});
$('#bellBtn').onclick=()=>{const d=$('#bellDD');d.innerHTML=`<div class="ddh">Notifications<button class="link" style="margin-left:auto" id="markRead">Mark all read</button></div>`+ALERTS.slice(0,5).map(a=>`<div class="opt" data-alert="${ALERTS.indexOf(a)}"><span class="chip ${sevC[a.sev]}" style="width:66px;justify-content:center">${a.sev}</span><div><b style="font-size:12.5px">${a.t}</b><small>${ago(a.m)}</small></div></div>`).join('');d.classList.toggle('on');$('#userDD').classList.remove('on');$('#markRead').onclick=()=>{$('#bellN').style.display='none';d.classList.remove('on')}};
$('#userBtn').onclick=()=>{const d=$('#userDD');d.innerHTML=`<div class="ddh">Switch role (demo)</div>`+[['hc','Commander · full control'],['ta','CEO · executive view'],['ae','Compliance Lead'],['ka','SOC Analyst L2'],['ext','External Auditor · read-only']].map(([k,s])=>`<div class="opt" data-role="${k}">${av(k,1)}<div><b>${P[k].n}</b><small>${s}</small></div>${ME===k?'<i class="ph ph-check" style="margin-left:auto"></i>':''}</div>`).join('')+`<div class="opt" data-go="account"><i class="ph ph-shield-check" style="font-size:18px"></i>My account security</div><div class="opt" onclick="toast('Signed out (demo)','ph-sign-out')"><i class="ph ph-sign-out" style="font-size:18px"></i>Sign out</div>`;d.classList.toggle('on');$('#bellDD').classList.remove('on');
  $$('[data-role]',d).forEach(o=>o.onclick=()=>{ME=o.dataset.role;$('#meName').textContent=P[ME].n;$('#meRole').textContent=P[ME].r;$('#meAv').textContent=P[ME].i||ini(P[ME].n);$('#meAv').style.background=P[ME].c;document.body.classList.toggle('readonly',ME==='ext');$('#sideName').textContent=P[ME].n;$('#sideAv').textContent=P[ME].i||ini(P[ME].n);$('#sideAv').style.background=P[ME].c;d.classList.remove('on');toast('Now viewing as '+P[ME].r,'ph-user-switch','var(--rf-accent)',ME==='ext'?'Read-only · scoped · auto-expiring':'Role change logged')})};
$('#envBtn').onclick=()=>{const p=$('#envName').textContent==='Production';$('#envName').textContent=p?'Staging (synthetic)':'Production';toast('Environment: '+$('#envName').textContent,'ph-stack','var(--rf-info)',p?'Non-production uses synthetic data only':'')};
$('#postCmt').onclick=postComment;
$('#cmdBrief').onclick=()=>toast('Command brief generated','ph-file-text','var(--rf-accent)','For Henry Cobblah · 1 page · INC-2026-0417, F2, ISO S1 watch-list');
$('#aiSend').onclick=()=>askAI();$('#aiIn').addEventListener('keydown',e=>{if(e.key==='Enter')askAI()});
$('#newAuto').onclick=()=>toast('Automation builder','ph-robot','var(--rf-accent)','New automations need Commander approval before going live');
$('#bcSend').onclick=()=>{const aud=$('#bcAud').value;NOTICES.unshift([nowT().slice(0,5),aud,$('#bcMsg').value.slice(0,60)+'…',ME,'Pending approval','Email + SMS']);renderNotices();toast('Broadcast submitted','ph-paper-plane-tilt','var(--rf-info)','Awaiting approval by Henry Cobblah');auditLog(`BROADCAST REQUEST audience="${aud}" by ${P[ME].n}`)};
$('#wlFilter').onchange=renderLedger;$('#ptType').onchange=renderPartners;
$('#ddq').onclick=()=>toast('DDQ sent to Partner Bank PB-03','ph-clipboard-text','var(--rf-info)','Owner Henry Cobblah · due in 10 days');
['soaTheme','soaRes'].forEach(i=>$('#'+i).onchange=renderSoa);$('#soaQ').oninput=renderSoa;
$('#isoReport').onclick=()=>toast('ISO 27001 Stage 2 report','ph-file-pdf','var(--rf-accent)','Certa Assurance · 48 pages · sealed copy in Evidence Vault');
$('#isoSoa').onclick=()=>toast('SoA v3.2 exported','ph-table','var(--rf-ok)','93 controls · SHA-256 manifest attached');
$('#ctlSt').onchange=renderCtl;$('#ctlQ').oninput=renderCtl;
$('#svQ').oninput=renderSvc;$('#svSt').onchange=renderSvc;
$('#zIn').onclick=()=>setZoom(ZOOM+.1);$('#zOut').onclick=()=>setZoom(ZOOM-.1);$('#zFit').onclick=()=>setZoom(1);
$('#infEnv').onchange=e=>toast('Environment: '+e.target.value,'ph-stack','var(--rf-info)');
$('#mtRefresh').onclick=()=>{renderMet();toast('Metrics refreshed','ph-arrows-clockwise')};$('#mtRange').onchange=renderMet;
$('#mtFull').onclick=()=>{const g=$('#mtGrid');g.style.gridTemplateColumns=g.style.gridTemplateColumns.startsWith('0')?'220px minmax(0,1fr)':'0px minmax(0,1fr)';g.firstElementChild.style.display=g.style.gridTemplateColumns.startsWith('0')?'none':'';setTimeout(renderMet,50)};
$('#newKey').onclick=()=>toast('Key request submitted','ph-key','var(--rf-info)','Generated in the vault after Commander approval; never displayed');
$('#saveSet').onclick=()=>{toast('Settings change submitted','ph-floppy-disk','var(--rf-info)','CHG ticket raised · checker Henry Cobblah');auditLog(`SETTINGS CHANGE REQUEST by ${P[ME].n}`)};
$('#attBtn').onclick=()=>{const f='screenshot_'+hex(4)+'.png';$('#attList').dataset.f=f;$('#attList').innerHTML=`<span class="chip acc"><i class="ph ph-file-image"></i>${f}</span>`};
$('#atBtn').onclick=()=>{$('#cmtText').value+=(($('#cmtText').value&&!$('#cmtText').value.endsWith(' '))?' ':'')+'@Henry Cobblah ';$('#cmtText').focus()};
$('#mmFilter').onchange=renderMoney;$('#mmSrc').onchange=renderMoney;
$('#gwSearch').oninput=renderGw;$('#posFilter').onchange=renderPos;
['lgSrc','lgLv'].forEach(i=>$('#'+i).onchange=renderLogs);$('#lgSearch').oninput=renderLogs;
$('#miniFilter').oninput=renderMiniLog;
$('#liveTail').onclick=()=>{liveTail=!liveTail;$('#liveTail').classList.toggle('primary',liveTail);$('#liveTail').innerHTML=liveTail?'<span class="dot pulse"></span>Live tail':'<i class="ph ph-play"></i>Resume tail'};
let feedPaused=false;$('#pauseFeed').onclick=()=>{feedPaused=!feedPaused;$('#pauseFeed').innerHTML=feedPaused?'<i class="ph ph-play"></i>Resume':'<i class="ph ph-pause"></i>Pause'};
$('#boardPack').onclick=()=>toast('Board pack generating','ph-file-pdf','var(--rf-accent)','For Henry Cobblah · prepared by Henry Cobblah');
$('#startReview').onclick=()=>toast('Q4 access review launched','ph-user-check','var(--rf-ok)','1,231 entitlements · owner Henry Cobblah · due 05 Dec');
$('#archRefresh').onclick=()=>{drawWires();toast('Topology refreshed','ph-arrows-clockwise')};
let rz;addEventListener('resize',()=>{clearTimeout(rz);rz=setTimeout(()=>{redrawCharts();drawWires();if($('#v-pos.on'))renderMapInto('map');if($('#v-infra.on')){renderMapInto('map2');drawFlow()}},150)});

/* ===================== LIVE TICKERS ===================== */
let upd=0;
setInterval(()=>{ // logs
  if(window.SL)return;
  const l=mkLog();LOGS.unshift(l);if(LOGS.length>400)LOGS.pop();
  if($('#v-overview.on'))renderMiniLog();
  if(liveTail&&$('#v-logs.on'))renderLogs();
  upd=0;
},2300);
setInterval(()=>{upd++;const u=$('#updAgo');if(u)u.textContent=upd+'s';
  if(unmasked){if(Date.now()>unmasked.until){unmasked=null;toast('Break-glass window closed','ph-lock-key','var(--rf-ok)','Fields re-masked')}else tickBg()}
  const c=$('#clkBog');if(c){const end=new Date();end.setUTCHours(8,30,0,0);end.setTime(end.getTime()+864e5);const s=Math.max(0,Math.floor((end-Date.now())/1000)%86400);c.textContent=`${pad(Math.floor(s/3600))}:${pad(Math.floor(s%3600/60))}:${pad(s%60)}`}
  const sl=$('#sessLeft');if(sl){const s=8*3600-((Date.now()/1000|0)%(8*3600));sl.textContent=`${Math.floor(s/3600)}h ${pad(Math.floor(s%3600/60))}m`}
},1000);
setInterval(()=>{ // new money event
  if(feedPaused||window.SL)return;
  EVENTS.forEach(e=>e.mins++);
  const e=mkEvent(rng(Date.now()%99999),0);EVENTS.unshift(e);if(EVENTS.length>60)EVENTS.pop();
  if(built.overview){renderOvMoney();$('#ovMoney tbody tr')?.classList.add('flash')}
  if(built.money){renderMoney();$('#mmTable tbody tr')?.classList.add('flash')}
  if(e.risk>85){toast('High-risk: '+e.a.k,'ph-warning-octagon','var(--rf-bad)',`${e.actor} · ${e.amt?'GHS '+fmt(Math.round(e.amt)):''} · ${e.approval}`);const b=$('#bellN');b.style.display='';b.textContent=+b.textContent+1}
},8000);


/* ===================== LIVE FEEL ENGINE ===================== */
const easeOut=t=>1-Math.pow(1-t,3);
function parseNum(txt){const m=String(txt).match(/^(\D*?)(-?\d[\d,]*\.?\d*|\.\d+)(.*)$/s);if(!m)return null;const raw=m[2];return {pre:m[1],v:parseFloat(raw.replace(/,/g,'')),dec:(raw.split('.')[1]||'').length,comma:raw.includes(','),suf:m[3]}}
function fmtNum(p,v){const s=p.comma?v.toLocaleString('en-GB',{minimumFractionDigits:p.dec,maximumFractionDigits:p.dec}):v.toFixed(p.dec);return p.pre+s+p.suf}
function tween(el,p,from,to,ms=900,done){el._cu=1;const t0=performance.now();const step=now=>{const k=Math.min(1,(now-t0)/ms);el.textContent=fmtNum(p,from+(to-from)*easeOut(k));if(k<1)requestAnimationFrame(step);else{el._cu=0;done&&done()}};requestAnimationFrame(step)}
function countUp(el){if(el._cu)return;const txt=el.textContent;const p=parseNum(txt);if(!p||!p.v||txt.length>22)return;tween(el,p,0,p.v,1000,()=>{el.textContent=txt})}
function leadSpan(el){const f=el.firstChild;if(!f)return null;if(f.nodeType===1)return f;if(f.nodeType!==3||!f.textContent.trim())return null;const sp=document.createElement('span');f.replaceWith(sp);sp.appendChild(f);return sp}
function animateIn(root){if(NOANIM||!root||!root.querySelectorAll)return;
  const q=sel=>[...(root.matches&&root.matches(sel)?[root]:[]),...root.querySelectorAll(sel)];
  q('.kpi .val,.dora .v').forEach(v=>{const sp=leadSpan(v);sp&&countUp(sp)});
  q('.statmini b,.score').forEach(countUp);
  q('.bar>span,.sevbar>span').forEach(b=>{const w=b.style.width;if(!w)return;b.style.transition='none';b.style.width='0';requestAnimationFrame(()=>requestAnimationFrame(()=>{b.style.transition='width .9s cubic-bezier(.4,0,.2,1)';b.style.width=w}))});
  q('circle[data-da]').forEach((c,i)=>{const t=c.getAttribute('stroke-dasharray');c.style.transition='none';c.style.strokeDasharray='0 9999';requestAnimationFrame(()=>requestAnimationFrame(()=>{c.style.transition=`stroke-dasharray 1s cubic-bezier(.4,0,.2,1) ${i*.08}s`;c.style.strokeDasharray=t}))});
}
new MutationObserver(ms=>{if(NOANIM)return;for(const m of ms)for(const n of m.addedNodes)if(n.nodeType===1&&!n.classList.contains('spc')&&!n.classList.contains('logline'))animateIn(n)}).observe(document.getElementById('main'),{childList:true,subtree:true});

/* hover: sparkline values, rich tooltips, card spotlight */
let spHover=null,tipEl=null;
function placeCt(e,dy=-10){ct.style.display='block';ct.style.left=Math.min(e.clientX+14,innerWidth-ct.offsetWidth-10)+'px';ct.style.top=(e.clientY+dy)+'px'}
document.addEventListener('mousemove',e=>{
  const card=e.target.closest&&e.target.closest('.card');if(card){const r=card.getBoundingClientRect();card.style.setProperty('--mx',(e.clientX-r.left)+'px');card.style.setProperty('--my',(e.clientY-r.top)+'px')}
  const svg=e.target.closest&&e.target.closest('svg.sp');
  if(svg){const host=svg.parentElement,r=svg.getBoundingClientRect(),d=svg.dataset.d.split(',').map(Number),n=d.length;
    const i=Math.max(0,Math.min(n-1,Math.round((e.clientX-r.left)/r.width*(n-1))));const mx=Math.max(...d),mn=Math.min(...d),rg=(mx-mn)||1;
    const x=i/(n-1)*r.width,y=(30-((d[i]-mn)/rg)*26-2)/30*r.height;
    if(!spHover||spHover.parentElement!==host){spHover&&spHover.remove();spHover=document.createElement('div');spHover.className='spc';if(getComputedStyle(host).position==='static')host.style.position='relative';host.appendChild(spHover)}
    spHover.style.left=x+'px';spHover.style.color=svg.dataset.c;spHover.innerHTML=`<i style="top:${y}px;background:${svg.dataset.c}"></i>`;
    const kp=svg.closest('.kpi'),back=n-1-i;let val,lab;
    if(kp){const sp=kp.querySelector('.val>span');const p=parseNum(sp?sp.textContent:'');val=p?fmtNum(p,p.v*d[i]/(d[n-1]||1)):d[i].toFixed(2);lab=back?`${back} day${back>1?'s':''} ago`:'Now · live';const lbl=kp.querySelector('.lbl');lab=`${lbl?lbl.textContent.replace('LIVE','').trim():''} · ${lab}`}
    else{const u=(host.closest('[data-u]')||{dataset:{}}).dataset.u||'ms';val=(d[i]>=100?Math.round(d[i]):d[i].toFixed(1))+u;lab=back?`${back}h ago`:'Now'}
    const prev=i?d[i-1]:d[i],ch=prev?((d[i]-prev)/prev*100):0;
    ct.innerHTML=`<div class="faint" style="margin-bottom:2px">${lab}</div><b>${val}</b> <span class="${ch>=0?'ok-t':'warn-t'}" style="font-size:11px;font-weight:800">${ch>=0?'▲':'▼'} ${Math.abs(ch).toFixed(1)}%</span>`;placeCt(e,-46);return}
  if(spHover){spHover.remove();spHover=null;ct.style.display='none'}
  if(tipEl)placeCt(e,18);
});
document.addEventListener('mouseover',e=>{
  const t=e.target.closest&&e.target.closest('[title],[data-tip]');
  if(t&&!t.closest('svg.sp')){if(t.hasAttribute('title')){t.dataset.tip=t.getAttribute('title');t.removeAttribute('title')}if(t.dataset.tip){tipEl=t;ct.innerHTML=h(t.dataset.tip);placeCt(e,18)}}
  const nd=e.target.closest&&e.target.closest('.node[id]');
  if(nd){const key=nd.id.replace(/^n-/,''),svg=nd.closest('.arch,.flow').querySelector('svg.wires');if(svg){svg.classList.add('focus');$$('.wire',svg).forEach(w=>{const[a,b]=w.dataset.e?w.dataset.e.split('|'):[];const on=a===key||b===key;w.classList.toggle('hl',on);if(on){const o=a===key?b:a;const on2=$('#n-'+o)||$('#'+o);on2&&on2.classList.add('lit')}})}}
});
document.addEventListener('mouseout',e=>{
  if(tipEl&&!tipEl.contains(e.relatedTarget)){tipEl=null;ct.style.display='none'}
  const nd=e.target.closest&&e.target.closest('.node[id]');if(nd&&!nd.contains(e.relatedTarget)){$$('svg.wires.focus').forEach(s=>s.classList.remove('focus'));$$('.wire.hl').forEach(w=>w.classList.remove('hl'));$$('.node.lit').forEach(n=>n.classList.remove('lit'))}
});

/* live KPI ticking + sparkline shift */
const LIVE=[['Throughput',.014],['Avg. response time',.03],['TPV today',.0016,1],['Transactions today',.0011,1],['Messages sent',.0008,1],['Runs today',.0015,1],['Money actions',.0015,1],['Total float',.0012],['MTN OVA',.0015],['Error rate',.18],['Server uptime',0],['Active merchants',0]];
setInterval(()=>{if(document.hidden)return;
  $$('.view.on .kpi').forEach(k=>{const lb=(k.querySelector('.lbl')||{}).textContent||'';const L=LIVE.find(x=>lb.includes(x[0]));if(!L)return;k.classList.add('live');if(!L[1]||k.dataset.real)return;
    const sp=k.querySelector('.val>span');if(!sp||sp._cu||k.matches(':hover'))return;const p=parseNum(sp.textContent);if(!p)return;
    let dlt=p.v*L[1]*(L[2]?(.3+Math.random()):(Math.random()-.5)*2);if(p.dec===0&&Math.abs(dlt)<1)dlt=L[2]?1+Math.floor(Math.random()*3):(Math.random()<.5?-1:1);
    const nv=Math.max(0,p.v+dlt);tween(sp,p,p.v,nv,700);
    const svg=k.querySelector('svg.sp');if(svg){const a=svg.dataset.d.split(',').map(Number);a.push(a[a.length-1]*(nv/(p.v||1)));a.shift();NOANIM=true;svg.parentElement.innerHTML=spark(a,svg.dataset.c);NOANIM=false}
    k.classList.remove('up','down');void k.offsetWidth;k.classList.add(nv>=p.v?'up':'down')});
  const pcts=$$('.view.on .srow .pct');if(pcts.length){const el=pcts[Math.floor(Math.random()*pcts.length)];const p=parseNum(el.textContent);if(p&&p.v<100){const nv=Math.min(99.99,Math.max(95,p.v+(Math.random()<.5?-.01:.01)));el.textContent=fmtNum(p,nv);el.classList.remove('tick');void el.offsetWidth;el.classList.add('tick')}}
},3200);

/* live streaming charts */
const LIVECH=['rtChart','errChart','evChart','mtChart','dlvChart','latChart','floatChart'];
setInterval(()=>{if(document.hidden)return;NOANIM=true;
  LIVECH.forEach(id=>{const el=$('#'+id),o=CHARTS[id];if(!o||o.real||!el||!el.offsetParent||el.matches(':hover'))return;
    o.series.forEach(s=>{const d=s.data;if(d.some(v=>v==null))return;const last=d[d.length-1],avg=d.reduce((a,b)=>a+b,0)/d.length;let nv=last+(avg-last)*.35+(Math.random()-.5)*avg*.14;if(o.ymax)nv=Math.min(o.ymax*.97,nv);d.push(+Math.max(0,nv).toFixed(3));d.shift()});
    if(o.labels)o.labels.push(o.labels.shift());areaChart(el,o)});
  NOANIM=false},2600);

/* header clock */
setInterval(()=>{const u=$('#utc');if(u)u.textContent=nowT()+' UTC'},1000);

/* ===================== INIT ===================== */
try{const th=localStorage.getItem('sl-dc-theme');if(th){document.documentElement.dataset.rfTheme=th;$('#themeBtn i').className='ph '+(th==='dark'?'ph-moon-stars':'ph-sun')}}catch(e){}
function slStart(){go((location.hash||'#overview').slice(1)in TITLES?(location.hash||'#overview').slice(1):'overview');
document.fonts&&document.fonts.ready.then(()=>{redrawCharts();drawWires()});}
if(!window.SL)slStart();
