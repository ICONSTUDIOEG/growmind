<?php
require __DIR__.'/common.php';
$role = gm_role();
if ($role === null) { header('Location: ./'); exit; }
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? t('الاستوديو','Studio',true) : t('العميل','Client',true));
$en = gm_lang() === 'en' ? require __DIR__.'/review_seed_en.php' : null;
$seed = require __DIR__.'/review_seed.php';
$json = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?><!doctype html>
<html lang="<?=gm_lang()?>" dir="<?=gm_dir()?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GrowMind | <?=t('مراجعة المقدمة والمهام','Intro and missions review')?></title><?=gm_brand_head()?>
<meta name="gm-token" content="<?=htmlspecialchars((string)($_SESSION['csrf'] ?? ''))?>">
<style>
:root{--ink:#14263c;--navy:#10293b;--teal:#16776c;--teal-soft:#dcf0ea;--paper:#f3f4f1;--line:#dce4e0;--warn:#fff5db;--warn-line:#eed09b;--bad:#fde8e4;--bad-line:#efb2a6;--muted:#5d6f73}
*{box-sizing:border-box}
body{margin:0;font-family:Tahoma,Arial,sans-serif;color:var(--ink);background:var(--paper);line-height:1.8}
header{background:var(--navy);color:#fff;padding:14px 3vw;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header h1{font-size:clamp(19px,2.6vw,26px);margin:0}
header small{color:#a7dace;display:block;font-size:12px}
header .who{display:flex;align-items:center;gap:10px;font-size:14px;flex-wrap:wrap}
header a{color:#cfe9e2}
main{max-width:1400px;margin:auto;padding:20px 3vw 40px;display:grid;grid-template-columns:290px minmax(0,1fr);gap:20px}
.box{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;box-shadow:0 6px 24px #192c3710}
nav.box{position:sticky;top:14px;align-self:start;max-height:calc(100vh - 28px);overflow:auto;padding:12px}
nav h2{font-size:14px;color:var(--muted);margin:4px 6px 8px}
.item{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:8px;width:100%;text-align:start;border:0;border-radius:10px;background:#f3f6f4;color:var(--ink);padding:9px 10px;margin:4px 0;cursor:pointer;font:inherit;font-size:14px;line-height:1.5}
.item.on{background:#d8ede6;box-shadow:inset -4px 0 var(--teal);font-weight:bold}[dir=ltr] .item.on{box-shadow:inset 4px 0 var(--teal)}
.chip{font:bold 11px/1 Arial,sans-serif;background:#fff;border:1px solid var(--line);border-radius:6px;padding:4px 5px;direction:ltr}
.marks{display:flex;gap:4px;align-items:center}
.dot{width:10px;height:10px;border-radius:50%;background:#c8d1cf}
.dot.approved{background:#2f9e6e}.dot.changes{background:#d9822b}.dot.question{background:#4a74c9}
.flag{font-size:11px;border-radius:8px;padding:1px 6px;background:var(--warn);border:1px solid var(--warn-line)}
.flag.live{background:#e5efff;border-color:#b6cbf2}
.top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
h2.title{font-size:clamp(21px,2.6vw,27px);line-height:1.4;margin:2px 0}
.en{direction:ltr;text-align:start;color:var(--muted);font-family:Arial,sans-serif;font-size:14px}
.badge{display:inline-block;border-radius:20px;background:var(--teal-soft);color:#135e55;padding:2px 11px;font-size:12px;font-weight:bold}
.badge.legacy{background:#eef0f4;color:#4d5a6e}
.brief{font-size:16px;margin:12px 0;padding:12px 14px;background:#edf7f3;border-inline-start:4px solid var(--teal);border-radius:8px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.field h3{font-size:14px;margin:0 0 2px;color:var(--teal)}
.field p{margin:0}
.sub{font-size:13px;color:var(--muted)}
.notes{margin-top:18px}
.notes h3{margin:0 0 8px;font-size:18px}
.statuses{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 10px;border:0;padding:0}
.statuses legend{font-size:14px;font-weight:bold;margin-bottom:4px;padding:0}
.statuses label{display:flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:20px;padding:4px 12px;cursor:pointer;font-size:14px;background:#fbfcfb}
.statuses input{accent-color:var(--teal);margin:0}
.statuses label:has(input:checked){background:var(--teal-soft);border-color:#9fd4c3;font-weight:bold}
textarea{width:100%;min-height:220px;font:16px/1.9 Tahoma,Arial,sans-serif;color:var(--ink);border:1px solid #bfcfc9;background:#fbfcfb;border-radius:10px;padding:12px;resize:vertical}
textarea:focus,button:focus-visible,.item:focus-visible{outline:3px solid #8fd1bd;outline-offset:1px}
.bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:10px}
button{font:inherit;cursor:pointer;border:0;border-radius:9px;padding:9px 16px;background:var(--teal);color:#fff;font-weight:bold}
button.secondary{background:#e6eeeb;color:#1d554e}
button.danger{background:#b3492f}
button:disabled{opacity:.55;cursor:default}
.state{font-size:13px;color:var(--muted)}
.state.dirty{color:#9a5a12;font-weight:bold}
.banner{border-radius:12px;padding:11px 14px;margin:10px 0;border:1px solid var(--warn-line);background:var(--warn);display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.banner.info{background:#e5efff;border-color:#b6cbf2}
.banner.bad{background:var(--bad);border-color:var(--bad-line)}
.banner .acts{display:flex;gap:6px;flex-wrap:wrap}
.banner button{padding:6px 12px;font-size:14px}
details.history{margin-top:16px}
details.history summary{cursor:pointer;font-weight:bold;font-size:14px}
.hist{border-top:1px solid var(--line);padding:8px 0;display:grid;grid-template-columns:1fr auto;gap:6px;align-items:start}
.hist pre{grid-column:1/-1;white-space:pre-wrap;overflow-wrap:anywhere;font:14px/1.8 Tahoma,Arial;background:#f6f8f7;border-radius:8px;padding:8px 10px;margin:0;max-height:180px;overflow:auto}
#toast{position:fixed;bottom:18px;inset-inline-end:18px;background:var(--navy);color:#fff;border-radius:10px;padding:10px 16px;font-size:14px;opacity:0;transform:translateY(8px);transition:.25s;pointer-events:none;max-width:80vw}
#toast.on{opacity:1;transform:none}
dialog{border:0;border-radius:16px;padding:0;width:min(1000px,94vw);box-shadow:0 20px 60px #0006}
dialog::backdrop{background:#0b1b26aa}
.dlg{padding:20px}
.dlg h3{margin:0 0 4px}
.cmp{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:12px 0}
.cmp textarea{min-height:240px;font-size:15px}
.cmp h4{margin:0 0 4px;font-size:14px}
.tr-note{font-size:12px;color:#8a5a12;background:#fff5db;border:1px solid #eed09b;border-radius:8px;padding:2px 8px;display:inline-block;margin-top:4px}details.orig{margin:4px 0 10px;font-size:14px}details.orig summary{cursor:pointer;color:var(--muted)}details.orig p{direction:rtl;text-align:right;margin:6px 0}
.loading{padding:40px;text-align:center;color:var(--muted)}
@media(max-width:860px){main{grid-template-columns:1fr}nav.box{position:static;max-height:300px}.grid,.cmp{grid-template-columns:1fr}}
</style></head>
<body><?=gm_brand_bar()?>
<header>
  <div><small lang="en">GrowMind City · ICON Studio</small><h1><?=t('مراجعة المقدمة والمهام الـ11','Review: the intro and 11 missions')?></h1></div>
  <div class="who"><span><?=t('داخل باسم','Signed in as')?> <b id="me"><?=htmlspecialchars($name)?></b></span><?php if ($role === 'studio') { ?><a href="./"><?=t('مساحة الاستوديو','Studio workspace')?></a><?php } ?><a href="scenes.php"><?=t('السيناريو','Script')?></a><a href="brainstorm.php"><?=t('جلسات العصف الذهني','Brainstorming')?></a><a href="./?logout=1" id="logout"><?=t('خروج','Sign out')?></a></div>
</header>
<main>
  <nav class="box" aria-label="<?=t('المقدمة والمهام','Intro and missions')?>"><h2><?=t('اختر مهمة','Choose a mission')?></h2><div id="list"></div></nav>
  <section class="box" id="view" aria-live="polite"><div class="loading"><?=t('جاري تحميل آخر نسخة محفوظة…','Loading the latest saved version…')?></div></section>
</main>
<div id="toast" role="status"></div>

<dialog id="conflict" aria-labelledby="cf-title"><div class="dlg">
  <h3 id="cf-title"><?=t('فيه نسخة أحدث اتحفظت قبل نسختك','A newer version was saved before yours')?></h3>
  <p class="sub" id="cf-sub"></p>
  <div class="cmp">
    <div><h4 id="cf-theirs-h"><?=t('النسخة المحفوظة','Saved version')?></h4><textarea id="cf-theirs" readonly></textarea></div>
    <div><h4><?=t('نسختك (لم تُحفظ)','Your version (not saved)')?></h4><textarea id="cf-mine" readonly></textarea></div>
  </div>
  <div class="bar">
    <button id="cf-merge"><?=t('ادمج النسختين وراجع قبل الحفظ','Merge both, review before saving')?></button>
    <button class="secondary" id="cf-theirs-btn"><?=t('خُد النسخة المحفوظة واترك نسختي','Take the saved version, drop mine')?></button>
    <button class="danger" id="cf-overwrite"><?=t('احفظ نسختي فوقها','Save mine over it')?></button>
    <button class="secondary" id="cf-cancel"><?=t('إلغاء','Cancel')?></button>
  </div>
  <p class="sub"><?=t('نسختك محفوظة كمسودة على الجهاز ده لحد ما تختار. كل نسخة اتحفظت قبل كده موجودة في سجل المهمة.','Your version is kept as a draft on this device until you choose. Every earlier save is in the mission history.')?></p>
</div></dialog>

<script type="application/json" id="seed"><?=$json($seed)?></script>
<script type="application/json" id="seed-en"><?=$json($en)?></script>
<script>
'use strict';
const SEED = JSON.parse(document.getElementById('seed').textContent);
const EN_SEED = JSON.parse(document.getElementById('seed-en').textContent);
const EN = document.documentElement.lang === 'en';
const tt = (ar, en) => EN ? en : ar;
const TOKEN = document.querySelector('meta[name="gm-token"]').content;
const STATUS = {pending:tt('لم تُراجع بعد','Not reviewed'), approved:tt('موافق','Approved'), changes:tt('يحتاج تعديل','Needs changes'), question:tt('سؤال للاستوديو','Question for the studio')};
const SOURCE = {latest_script:tt('من آخر نص: Before the Final Move','From the latest script: Before the Final Move'), original_client_brief:tt('فكرة من الصورة الأصلية · بانتظار المراجعة','Idea from the original brief · awaiting review')};
const FIELDS = [['objective_proposed_ar','objective',tt('الهدف التعليمي (مقترح)','Learning objective (proposed)')],['mechanism_proposed_ar','mechanism',tt('الآلية والأدوات (مقترح)','Mechanism and tools (proposed)')],['learner_decision_proposed_ar','decision',tt('قرار الطلاب (مقترح)','Students’ decision (proposed)')],['evidence_proposed_ar','evidence',tt('دليل النجاح (مقترح)','Evidence of success (proposed)')]];
const enOf = id => (EN && EN_SEED && EN_SEED.missions[id]) || null;
const titleOf = m => EN ? m.title_en : m.title_ar;
const LOCALE = EN ? 'en-GB' : 'ar-EG';
const POLL_MS = 15000;

const el = id => document.getElementById(id);
const server = {};     // mission -> last saved copy known from the server
const edits = {};      // mission -> {base, notes, status}: what is in the editor
let presence = [], me = null, current = null, clockSkew = 0, offline = false, pendingNewer = {};

/* ---------- local drafts: unsaved typing survives a refresh or a closed tab ---------- */
const draftKey = id => 'gm-review-draft:' + id;
function readDraft(id){ try{ const d = JSON.parse(localStorage.getItem(draftKey(id)) || 'null'); return d && typeof d.notes === 'string' ? d : null }catch(e){ return null } }
function writeDraft(id){ try{ const e = edits[id]; localStorage.setItem(draftKey(id), JSON.stringify({base:e.base, notes:e.notes, status:e.status, at:new Date().toISOString()})) }catch(e){} }
function dropDraft(id){ try{ localStorage.removeItem(draftKey(id)) }catch(e){} }

/* ---------- helpers ---------- */
function toast(msg){ const t = el('toast'); t.textContent = msg; t.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(()=>t.classList.remove('on'), 3500) }
function when(iso){
  if(!iso) return '';
  const d = new Date(iso), s = Math.max(0, (Date.now() - clockSkew - d) / 1000);
  if(s < 50) return tt('الآن','just now');
  if(s < 3600) return tt('منذ ' + Math.round(s/60) + ' دقيقة', Math.round(s/60) + ' min ago');
  const f = new Intl.DateTimeFormat(LOCALE, {timeZone:'Africa/Cairo', day:'numeric', month:'long', hour:'numeric', minute:'2-digit'});
  return f.format(d);
}
// Dirty = the editor differs from the latest saved copy. If they match, there is nothing to save, whatever the base.
function isDirty(id){ const e = edits[id], s = server[id]; return !!(e && s) && (e.notes !== s.notes || e.status !== s.status) }
function mk(tag, attrs = {}, ...kids){ const n = document.createElement(tag); for(const [k,v] of Object.entries(attrs)) if(k === 'class') n.className = v; else if(k.startsWith('on')) n.addEventListener(k.slice(2), v); else n.setAttribute(k, v); for(const k of kids) if(k != null) n.append(k); return n }

async function api(action, body, query = ''){
  const opts = body === undefined ? {cache:'no-store'} : {method:'POST', headers:{'Content-Type':'application/json','X-GrowMind-Token':TOKEN}, body:JSON.stringify(body), keepalive:action === 'presence'};
  const res = await fetch('review_api.php?action=' + action + query, opts);
  if(res.status === 401){ location.href = './'; throw Error('auth') }
  let data = {}; try{ data = await res.json() }catch(e){}
  if(!res.ok && res.status !== 409) throw Object.assign(Error(data.error || ('HTTP ' + res.status)), {status:res.status});
  return {status:res.status, data};
}

/* ---------- sidebar ---------- */
function renderList(){
  const list = el('list'); list.replaceChildren();
  for(const m of SEED){
    const s = server[m.id] || {status:'pending'}, others = presence.filter(p => p.mission === m.id && !p.me);
    const marks = mk('span', {class:'marks'});
    if(isDirty(m.id)) marks.append(mk('span', {class:'flag', title:tt('تعديلات لم تُحفظ','Unsaved changes')}, tt('غير محفوظ','unsaved')));
    if(others.length) marks.append(mk('span', {class:'flag live', title:others.map(p => p.name + (p.editing ? tt(' (بيعدّل)',' (editing)') : '')).join(tt('، ',', '))}, others.some(p => p.editing) ? '✎ ' + others.length : '👁 ' + others.length));
    marks.append(mk('span', {class:'dot ' + s.status, title:STATUS[s.status]}));
    list.append(mk('button', {class:'item' + (m.id === current ? ' on' : ''), type:'button', 'aria-current':m.id === current ? 'true' : 'false', onclick:() => openMission(m.id)},
      mk('span', {class:'chip'}, m.id === 'INTRO' ? 'INTRO' : m.id), mk('span', {}, titleOf(m)), marks));
  }
}

/* ---------- mission view ---------- */
function openMission(id){
  if(!SEED.some(m => m.id === id)) id = SEED[0].id;
  current = id;
  try{ history.replaceState(null, '', '#' + id) }catch(e){}
  if(!edits[id]) edits[id] = {base:server[id].revision, notes:server[id].notes, status:server[id].status};
  renderMission(); renderList(); heartbeat();
}

function renderMission(){
  const m = SEED.find(x => x.id === current), s = server[current], e = edits[current];
  const view = el('view'); view.replaceChildren();
  view.append(mk('div', {class:'top'},
    mk('div', {}, mk('span', {class:'chip'}, current), ' ', mk('h2', {class:'title'}, titleOf(m)), EN ? mk('div', {class:'en', lang:'ar', dir:'rtl'}, m.title_ar) : mk('div', {class:'en', lang:'en'}, m.title_en)),
    mk('span', {class:'badge' + (m.source === 'latest_script' ? '' : ' legacy')}, SOURCE[m.source] || m.source)));
  const en = enOf(current);
  view.append(mk('p', {class:'brief'}, en ? en.brief : m.brief_ar));
  const grid = mk('div', {class:'grid'});
  for(const [k, ek, label] of FIELDS) if(m[k]) grid.append(mk('div', {class:'field'}, mk('h3', {}, label), mk('p', {}, en && en[ek] ? en[ek] : m[k])));
  view.append(grid);
  if(en){
    // the English is a draft translation: say so, and keep the Arabic source one click away
    view.append(mk('span', {class:'tr-note'}, 'Draft English translation — not yet checked by the studio. The Arabic text is the source.'));
    const orig = mk('details', {class:'orig'}, mk('summary', {}, 'Show the Arabic original'), mk('p', {lang:'ar'}, m.brief_ar));
    for(const [k, , label] of FIELDS) if(m[k]) orig.append(mk('p', {lang:'ar'}, '• ' + m[k]));
    view.append(orig);
  }
  view.append(mk('p', {class:'sub'}, tt('نص المهمة للعرض فقط. اكتب ملاحظاتك وتعديلاتك المطلوبة في الصندوق تحت.','The mission text is read-only. Write your notes and requested changes in the box below — in Arabic or English.')));

  const notes = mk('div', {class:'notes'});
  notes.append(mk('h3', {}, tt('ملاحظاتك على ' + (current === 'INTRO' ? 'المقدمة' : 'المهمة'), 'Your notes on the ' + (current === 'INTRO' ? 'intro' : 'mission'))));
  notes.append(mk('div', {id:'banners'}));
  const fs = mk('fieldset', {class:'statuses'}, mk('legend', {}, tt('حالة المراجعة','Review status')));
  for(const [k, label] of Object.entries(STATUS)){
    const r = mk('input', {type:'radio', name:'status', value:k}); r.checked = e.status === k;
    r.addEventListener('change', () => { edits[current].status = k; changed() });
    fs.append(mk('label', {}, r, label));
  }
  notes.append(fs);
  const ta = mk('textarea', {id:'notes', 'aria-label':tt('الملاحظات','Notes'), dir:'auto', placeholder:tt('اكتب ملاحظاتك هنا… ما الذي يعجبك، ما الذي يجب تغييره، وأي سؤال للاستوديو.','Write your notes here… what you like, what should change, and any question for the studio.')});
  ta.value = e.notes;
  ta.addEventListener('input', () => { edits[current].notes = ta.value; changed() });
  notes.append(ta);
  notes.append(mk('div', {class:'bar'},
    mk('button', {id:'save', type:'button', onclick:save}, tt('حفظ الملاحظات','Save notes')),
    mk('button', {id:'revert', type:'button', class:'secondary', onclick:revert}, tt('تراجع عن تعديلاتي','Undo my changes')),
    mk('span', {id:'state', class:'state'})));
  const hist = mk('details', {class:'history'}, mk('summary', {}, tt('سجل الحفظ لهذه المهمة','Save history for this mission')), mk('div', {id:'hist'}, mk('p', {class:'sub'}, tt('افتح لعرض آخر 20 حفظ.','Open to see the last 20 saves.'))));
  hist.addEventListener('toggle', () => hist.open && loadHistory());
  notes.append(hist);
  view.append(notes);
  refreshChrome();
}

/* save state line, buttons and warning banners */
function refreshChrome(){
  if(!current || !el('state')) return;
  const s = server[current], e = edits[current], dirty = isDirty(current);
  if(!dirty && s.revision > e.base) e.base = s.revision; // same text as the newer copy: nothing to reconcile
  const st = el('state');
  st.className = 'state' + (dirty ? ' dirty' : '');
  st.textContent = dirty ? tt('تعديلات لم تُحفظ بعد','Unsaved changes') : (s.revision ? tt('محفوظ · آخر حفظ بواسطة ','Saved · last saved by ') + s.updated_by + ' · ' + when(s.updated_at) + tt(' · نسخة ',' · version ') + s.revision : tt('لا توجد ملاحظات محفوظة بعد','No saved notes yet'));
  el('save').disabled = !dirty || offline;
  el('revert').disabled = !dirty;

  const b = el('banners'); b.replaceChildren();
  if(offline) b.append(banner('bad', tt('تعذّر الاتصال بالسيرفر. تعديلاتك محفوظة كمسودة على الجهاز ده، وهنحاول تاني تلقائيًا.','Can’t reach the server. Your changes are kept as a draft on this device; we’ll retry automatically.')));
  const others = presence.filter(p => p.mission === current && !p.me);
  const editing = others.filter(p => p.editing), viewing = others.filter(p => !p.editing);
  if(editing.length) b.append(banner('', '✎ ' + editing.map(p => p.name).join(tt(' و',' and ')) + tt(' بيعدّل ملاحظات المهمة دي دلوقتي. اتفقوا مين يكتب علشان التعديلات ماتتعارضش.',' is editing this mission’s notes right now. Agree who writes so your changes don’t clash.')));
  else if(viewing.length) b.append(banner('info', '👁 ' + viewing.map(p => p.name).join(tt(' و',' and ')) + tt(' فاتح المهمة دي دلوقتي.',' has this mission open.')));
  if(s.revision > e.base){
    b.append(banner('', s.updated_by + tt(' حفظ نسخة أحدث (',' saved a newer version (') + when(s.updated_at) + tt(') وأنت بتكتب. قارن قبل ما تحفظ علشان ماتكتبش فوقها.',') while you were typing. Compare before saving so you don’t overwrite it.'),
      [[tt('قارن النسختين','Compare versions'), () => showConflict(s)]]));
  }
  const d = readDraft(current);
  if(d && !dirty && (d.notes !== s.notes || d.status !== s.status) && !e.draftSeen){
    b.append(banner('info', tt('عندك مسودة لم تُحفظ على الجهاز ده (','You have an unsaved draft on this device (') + when(d.at) + ').',
      [[tt('استرجعها','Restore it'), () => { e.notes = d.notes; e.status = d.status; e.base = d.base; e.draftSeen = true; renderMission(); changed(true) }],
       [tt('تجاهلها','Discard'), () => { dropDraft(current); e.draftSeen = true; refreshChrome() }]]));
  }
}
function banner(kind, text, actions = []){
  const acts = mk('span', {class:'acts'});
  for(const [label, fn] of actions) acts.append(mk('button', {type:'button', class:'secondary', onclick:fn}, label));
  return mk('div', {class:'banner ' + kind, role:'alert'}, mk('span', {}, text), actions.length ? acts : null);
}

let presenceTimer = null;
function changed(fromRestore){
  const dirty = isDirty(current);
  if(dirty) writeDraft(current); else dropDraft(current);
  refreshChrome(); renderList();
  if(dirty !== changed.last){ changed.last = dirty; heartbeat() }
}

function revert(){
  const s = server[current];
  Object.assign(edits[current], {base:s.revision, notes:s.notes, status:s.status, draftSeen:true});
  dropDraft(current); renderMission(); renderList(); heartbeat();
}

/* ---------- saving with a revision check ---------- */
async function save(){
  const id = current, e = edits[id];
  if(!isDirty(id)) return;
  el('save').disabled = true; el('state').textContent = tt('جاري الحفظ…','Saving…');
  try{
    const {status, data} = await api('save', {mission:id, revision:e.base, notes:e.notes, status:e.status});
    if(status === 409){ server[id] = data.current; refreshChrome(); renderList(); showConflict(data.current); return }
    server[id] = data.saved;
    Object.assign(edits[id], {base:data.saved.revision, notes:data.saved.notes, status:data.saved.status, draftSeen:true});
    dropDraft(id); offline = false;
    if(id === current){ refreshChrome() } renderList(); heartbeat();
    toast(tt('اتحفظت ملاحظات ','Saved notes for ') + id + tt(' · نسخة ',' · version ') + data.saved.revision);
  }catch(err){
    offline = err.status === undefined || err.status >= 500;
    toast(offline ? tt('الحفظ لم يتم: السيرفر غير متاح. المسودة محفوظة على جهازك.','Not saved: the server is unavailable. Your draft is kept on this device.') : tt('الحفظ لم يتم (','Not saved (') + err.message + ').');
    refreshChrome();
  }
}

function showConflict(theirs){
  const e = edits[current], d = el('conflict');
  el('cf-sub').textContent = theirs.updated_by + tt(' حفظ نسخة ',' saved version ') + theirs.revision + ' ' + when(theirs.updated_at) + tt('، بعد النسخة اللي بدأت منها (',', after the version you started from (') + e.base + tt('). اختر إزاي تكمّل:','). Choose how to continue:');
  el('cf-theirs-h').textContent = tt('المحفوظة بواسطة ','Saved by ') + theirs.updated_by + ' · ' + STATUS[theirs.status];
  el('cf-theirs').value = theirs.notes;
  el('cf-mine').value = e.notes + (e.status !== theirs.status ? tt('\n\n[حالتك: ','\n\n[Your status: ') + STATUS[e.status] + ']' : '');
  el('cf-merge').onclick = () => {
    // keep the saved copy as is, then add only my lines it does not already contain
    const theirsText = theirs.notes.trimEnd(), have = new Set(theirsText.split('\n').map(l => l.trim()));
    const extra = e.notes.split('\n').filter(l => l.trim() && !have.has(l.trim()));
    e.notes = extra.length ? (theirsText ? theirsText + tt('\n\n— إضافات ','\n\n— Additions by ') + el('me').textContent + ' —\n' : '') + extra.join('\n') : theirsText;
    if(e.status === 'pending') e.status = theirs.status;
    e.base = theirs.revision; e.draftSeen = true; d.close(); renderMission(); changed();
    toast(tt('دمجنا النسختين في الصندوق. راجعهم واحفظ.','Both versions merged in the box. Review and save.'));
  };
  el('cf-theirs-btn').onclick = () => { d.close(); revert(); toast(tt('اعتمدنا النسخة المحفوظة.','Kept the saved version.')) };
  el('cf-overwrite').onclick = () => { e.base = theirs.revision; e.draftSeen = true; d.close(); save() };
  el('cf-cancel').onclick = () => d.close();
  if(!d.open) d.showModal();
}

/* ---------- history ---------- */
async function loadHistory(){
  const box = el('hist'), id = current;
  box.replaceChildren(mk('p', {class:'sub'}, tt('جاري التحميل…','Loading…')));
  try{
    const {data} = await api('history', undefined, '&mission=' + encodeURIComponent(id));
    if(id !== current) return;
    box.replaceChildren();
    if(!data.history.length){ box.append(mk('p', {class:'sub'}, tt('لا يوجد حفظ سابق.','No earlier saves.'))); return }
    for(const h of data.history){
      const use = mk('button', {type:'button', class:'secondary', onclick:() => { const e = edits[id]; e.notes = h.notes; e.status = h.status; e.draftSeen = true; renderMission(); changed(); toast(tt('نسخة ','Version ') + h.revision + tt(' في الصندوق. احفظ لو عايز ترجّعها.',' is in the box. Save to restore it.')) }}, tt('انسخها للصندوق','Copy to the box'));
      box.append(mk('div', {class:'hist'}, mk('span', {class:'sub'}, tt('نسخة ','Version ') + h.revision + ' · ' + h.saved_by + ' · ' + when(h.saved_at) + ' · ' + STATUS[h.status]), use, mk('pre', {}, h.notes || '—')));
    }
  }catch(err){ box.replaceChildren(mk('p', {class:'sub'}, tt('تعذّر تحميل السجل.','Couldn’t load the history.'))) }
}

/* ---------- polling and presence ---------- */
async function poll(){
  if(document.hidden && poll.started) return;
  try{
    const {data} = await api('state');
    poll.started = true; offline = false; me = data.me;
    clockSkew = Date.now() - new Date(data.now);
    presence = data.presence;
    for(const [id, row] of Object.entries(data.notes)){
      const before = server[id];
      server[id] = row;
      const e = edits[id];
      if(!e) continue;
      if(row.revision > e.base){
        if(!isDirtyAgainst(e, before)){
          // nothing typed here: just take the newer saved copy
          Object.assign(e, {base:row.revision, notes:row.notes, status:row.status, draftSeen:true});
          if(id === current){ renderMission(); toast(row.updated_by + tt(' حفظ نسخة أحدث من ',' saved a newer version of ') + id + tt('، واتحدّثت عندك.',' — updated here.')) }
        } else if(!pendingNewer[id] || pendingNewer[id] < row.revision){
          pendingNewer[id] = row.revision;
          if(id === current) toast('⚠ ' + row.updated_by + tt(' حفظ نسخة أحدث وأنت بتكتب.',' saved a newer version while you were typing.'));
        }
      }
    }
  }catch(err){ if(err.message !== 'auth') offline = true }
  if(current){ refreshChrome() } renderList();
}
function isDirtyAgainst(e, s){ return !!s && (e.notes !== s.notes || e.status !== s.status) }

async function heartbeat(){
  if(!current) return;
  try{ const {data} = await api('presence', {mission:current, editing:isDirty(current)}); presence = data.presence; refreshChrome(); renderList() }catch(e){}
}

/* ---------- start ---------- */
async function start(){
  await poll();
  if(!Object.keys(server).length){ el('view').replaceChildren(mk('div', {class:'loading'}, tt('تعذّر تحميل الملاحظات من السيرفر. حدّث الصفحة بعد قليل.','Couldn’t load notes from the server. Refresh in a moment.'))); return }
  openMission(decodeURIComponent(location.hash.slice(1)) || SEED[0].id);
  setInterval(poll, POLL_MS);
  setInterval(heartbeat, POLL_MS);
  document.addEventListener('visibilitychange', () => { if(!document.hidden){ poll(); heartbeat() } });
  window.addEventListener('focus', poll);
}
document.addEventListener('keydown', ev => { if((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's'){ ev.preventDefault(); save() } });
window.addEventListener('beforeunload', ev => {
  try{ fetch('review_api.php?action=presence', {method:'POST', keepalive:true, headers:{'Content-Type':'application/json','X-GrowMind-Token':TOKEN}, body:JSON.stringify({mission:null})}) }catch(e){}
  if(Object.keys(edits).some(isDirty)){ ev.preventDefault(); ev.returnValue = '' }
});
el('logout').addEventListener('click', ev => { if(Object.keys(edits).some(isDirty) && !confirm(tt('فيه تعديلات لم تُحفظ. تخرج برضه؟ (هتفضل كمسودة على الجهاز ده)','You have unsaved changes. Sign out anyway? (They stay as a draft on this device.)'))) ev.preventDefault() });
start();
</script>
</body></html>
