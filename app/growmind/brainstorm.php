<?php
require __DIR__.'/common.php';
$role = gm_role();
if ($role === null) { header('Location: ./'); exit; }
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? t('الاستوديو','Studio',true) : t('العميل','Client',true));
$seed = require __DIR__.'/review_seed.php';
$scenes = array_map(fn($x) => ['id'=>$x['id'], 'name'=>$x['name']], require __DIR__.'/script_seed.php');
$missions = array_map(fn($m) => ['id'=>$m['id'], 'title'=>gm_lang() === 'en' ? $m['title_en'] : $m['title_ar']], $seed);
$json = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?><!doctype html>
<html lang="<?=gm_lang()?>" dir="<?=gm_dir()?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GrowMind | <?=t('جلسات العصف الذهني','Brainstorming')?></title><?=gm_brand_head()?>
<meta name="gm-token" content="<?=htmlspecialchars((string)($_SESSION['csrf'] ?? ''))?>">
<style>
:root{--ink:#14263c;--navy:#10293b;--teal:#16776c;--teal-soft:#dcf0ea;--paper:#f3f4f1;--line:#dce4e0;--muted:#5d6f73;--idea:#16776c;--question:#3d63b8;--concern:#b0542c}
*{box-sizing:border-box}
body{margin:0;font-family:Tahoma,Arial,sans-serif;color:var(--ink);background:var(--paper);line-height:1.7}
header{background:var(--navy);color:#fff;padding:14px 3vw;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header h1{font-size:clamp(19px,2.6vw,26px);margin:0}header small{color:#a7dace;display:block;font-size:12px}
header .who{display:flex;gap:12px;font-size:14px;flex-wrap:wrap;align-items:center}header a{color:#cfe9e2}
main{max-width:1400px;margin:auto;padding:20px 3vw 50px;display:grid;grid-template-columns:300px minmax(0,1fr);gap:20px}
.box{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:0 6px 24px #192c3710}
aside.box{align-self:start;position:sticky;top:14px;max-height:calc(100vh - 28px);overflow:auto}
h2{font-size:16px;margin:0 0 8px}h3{margin:0}
.sess{display:block;width:100%;text-align:start;border:0;border-radius:10px;background:#f3f6f4;color:var(--ink);padding:9px 11px;margin:5px 0;cursor:pointer;font:inherit;font-size:14px;line-height:1.5}
.sess.on{background:#d8ede6;font-weight:bold}.sess small{display:block;color:var(--muted);font-weight:normal;font-size:12px}
.pill{display:inline-block;border-radius:20px;padding:1px 9px;font-size:11px;font-weight:bold;background:#eef0f4;color:#4d5a6e}.pill.open{background:var(--teal-soft);color:#135e55}
label{display:block;font-size:13px;font-weight:bold;margin:8px 0 2px}
input,select,textarea{width:100%;font:inherit;font-size:15px;border:1px solid #bfcfc9;border-radius:9px;padding:8px 10px;background:#fbfcfb;color:var(--ink)}
textarea{resize:vertical;min-height:84px;line-height:1.7}
button{font:inherit;cursor:pointer;border:0;border-radius:9px;padding:8px 15px;background:var(--teal);color:#fff;font-weight:bold}
button.ghost{background:#e6eeeb;color:#1d554e}button.small{padding:4px 10px;font-size:13px}button:disabled{opacity:.5;cursor:default}
:focus-visible{outline:3px solid #8fd1bd;outline-offset:1px}
.head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start}
.q{font-size:18px;margin:8px 0;padding:10px 14px;background:#edf7f3;border-inline-start:4px solid var(--teal);border-radius:8px;white-space:pre-wrap}
.meta{font-size:13px;color:var(--muted)}
.tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.sparks{display:flex;gap:6px;flex-wrap:wrap;margin:10px 0}
.spark{background:#fff8e8;color:#6d4a0e;border:1px solid #efd9a7;font-weight:normal;font-size:13px;padding:5px 10px;border-radius:18px}
.kinds{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0}
.kinds label{display:flex;gap:6px;align-items:center;font-weight:normal;border:1px solid var(--line);border-radius:20px;padding:4px 12px;margin:0;cursor:pointer;background:#fbfcfb}
.kinds input{width:auto;margin:0}.kinds label:has(input:checked){background:var(--teal-soft);border-color:#9fd4c3;font-weight:bold}
.cols{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:16px}
.col h3{font-size:15px;display:flex;justify-content:space-between;border-bottom:3px solid var(--c);padding-bottom:4px;margin-bottom:8px}
.card{background:#fff;border:1px solid var(--line);border-top:4px solid var(--c);border-radius:10px;padding:10px 12px;margin-bottom:10px}
.card p{margin:0 0 6px;white-space:pre-wrap;overflow-wrap:anywhere}
.card .by{font-size:12px;color:var(--muted)}
.card .row{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:6px}
.vote{background:#fff;color:var(--ink);border:1px solid var(--line);font-weight:bold;padding:3px 10px}.vote.on{background:var(--teal-soft);border-color:#9fd4c3;color:#135e55}
.st{font-size:11px;border-radius:8px;padding:1px 7px;background:#eef0f4}.st.considering{background:#e5efff}.st.adopted{background:#d6f1e2;color:#135e55}.st.parked{background:#f1eae4;color:#6b4d36}
.reply{margin-top:6px;background:#f4f7f6;border-radius:8px;padding:6px 9px;font-size:14px;white-space:pre-wrap}
.triage{display:grid;gap:4px;margin-top:6px}
.timer{font:bold 20px/1 Arial,sans-serif;direction:ltr;min-width:72px;text-align:center}
.empty{color:var(--muted);text-align:center;padding:30px}
#toast{position:fixed;bottom:18px;inset-inline-end:18px;background:var(--navy);color:#fff;border-radius:10px;padding:10px 16px;font-size:14px;opacity:0;transition:.25s;pointer-events:none}#toast.on{opacity:1}
@media(max-width:960px){main{grid-template-columns:1fr}aside.box{position:static;max-height:none;order:2}.cols{grid-template-columns:1fr}}
</style></head>
<body><?=gm_brand_bar()?>
<header>
  <div><small lang="en">GrowMind City · ICON Studio</small><h1><?=t('جلسات العصف الذهني','Brainstorming sessions')?></h1></div>
  <div class="who"><span><?=t('داخل باسم','Signed in as')?> <b><?=htmlspecialchars($name)?></b></span>
    <?php if ($role === 'studio') { ?><a href="./"><?=t('مساحة الاستوديو','Studio workspace')?></a><?php } ?>
    <a href="scenes.php"><?=t('السيناريو','Script')?></a><a href="review.php"><?=t('مراجعة المهام','Mission review')?></a><a href="./?logout=1"><?=t('خروج','Sign out')?></a></div>
</header>
<main>
  <aside class="box">
    <h2><?=t('جلسة جديدة','New session')?></h2>
    <form id="new">
      <label for="n-title"><?=t('العنوان','Title')?></label><input id="n-title" maxlength="120" required dir="auto" placeholder="<?=t('مثلًا: دور الطلاب في المهمة','e.g. The students’ role in the mission')?>">
      <label for="n-q"><?=t('السؤال اللي بنفكر فيه','The question we’re exploring')?></label><textarea id="n-q" maxlength="1000" dir="auto" placeholder="<?=t('إيه القرار اللي لازم الأطفال ياخدوه بنفسهم؟','What decision must the children make themselves?')?>"></textarea>
      <label for="n-m"><?=t('المهمة (اختياري)','Mission (optional)')?></label>
      <select id="n-m"><option value=""><?=t('كل المشروع','Whole project')?></option><?php foreach ($missions as $m) { ?><option value="<?=htmlspecialchars($m['id'])?>"><?=htmlspecialchars($m['id'].' · '.$m['title'])?></option><?php } ?></select>
      <p><button><?=t('ابدأ الجلسة','Start the session')?></button></p>
    </form>
    <h2><?=t('الجلسات','Sessions')?></h2>
    <div id="list"><p class="meta"><?=t('جاري التحميل…','Loading…')?></p></div>
  </aside>
  <section class="box" id="view" aria-live="polite"><div class="empty"><?=t('اختر جلسة أو ابدأ جلسة جديدة.','Pick a session or start a new one.')?></div></section>
</main>
<div id="toast" role="status"></div>
<script type="application/json" id="missions"><?=$json($missions)?></script>
<script type="application/json" id="scenes"><?=$json($scenes)?></script>
<script>
'use strict';
const EN = document.documentElement.lang === 'en', tt = (ar, en) => EN ? en : ar;
const TOKEN = document.querySelector('meta[name="gm-token"]').content;
const SCENES = JSON.parse(document.getElementById('scenes').textContent);
const MISSIONS = Object.fromEntries(JSON.parse(document.getElementById('missions').textContent).map(m => [m.id, m.title]));
const KINDS = {idea:[tt('أفكار','Ideas'), tt('فكرة','Idea'), 'var(--idea)'], question:[tt('أسئلة','Questions'), tt('سؤال','Question'), 'var(--question)'], concern:[tt('مخاوف','Concerns'), tt('مخاوف','Concern'), 'var(--concern)']};
const STATUS = {new:tt('جديدة','New'), considering:tt('قيد الدراسة','Considering'), adopted:tt('معتمدة للتطوير','Adopted'), parked:tt('مؤجلة','Parked')};
// Starter prompts: one click puts the line in the box, to be finished in the participant's own words.
const SPARKS = EN ? ['What should the children decide here, by themselves?','What could go wrong that a 7-year-old would find funny?','Which moment makes a child lean forward?','What does AELOS do with his body — without deciding for the kids?','What does success look like on the classroom table?','What would make this feel Egyptian?','One thing I would cut:','A question for the studio:']
  : ['إيه القرار اللي الأطفال ياخدوه بنفسهم هنا؟','إيه اللي ممكن يغلط ويضحّك طفل عنده 7 سنين؟','أنهي لحظة تخلّي الطفل يقرّب من الشاشة؟','أيلوس يعمل إيه بجسمه — من غير ما يقرر بدل الأطفال؟','النجاح شكله إيه على ترابيزة الفصل؟','إيه اللي يخلّي ده مصري؟','حاجة واحدة أشيلها:','سؤال للاستوديو:'];
const el = id => document.getElementById(id);
let me = null, sessions = [], current = null, cards = [], sess = null, sort = 'top', editing = null, timer = null;

function mk(tag, attrs = {}, ...kids){ const n = document.createElement(tag); for(const [k,v] of Object.entries(attrs)) if(k === 'class') n.className = v; else if(k.startsWith('on')) n.addEventListener(k.slice(2), v); else if(v !== false && v != null) n.setAttribute(k, v === true ? '' : v); for(const k of kids) if(k != null) n.append(k); return n }
function toast(m){ const t = el('toast'); t.textContent = m; t.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('on'), 3000) }
const bdi = t => mk('bdi', {}, t);
function when(iso){ try{ return new Intl.DateTimeFormat(EN ? 'en-GB' : 'ar-EG', {timeZone:'Africa/Cairo', day:'numeric', month:'short', hour:'numeric', minute:'2-digit'}).format(new Date(iso)) }catch(e){ return iso } }
const ERR = {closed:tt('الجلسة مقفولة.','This session is closed.'), invalid:tt('راجع النص (فاضي أو طويل جدًا).','Check the text (empty or too long).'), forbidden:tt('مش مسموح.','Not allowed.'), limit:tt('وصلنا للحد الأقصى.','Limit reached.'), csrf:tt('انتهت صلاحية الصفحة. حدّثها.','Page expired. Refresh it.')};
async function api(action, body, query = ''){
  const opts = body === undefined ? {cache:'no-store'} : {method:'POST', headers:{'Content-Type':'application/json','X-GrowMind-Token':TOKEN}, body:JSON.stringify(body)};
  const res = await fetch('brainstorm_api.php?action=' + action + query, opts);
  if(res.status === 401){ location.href = './'; throw Error('auth') }
  let data = {}; try{ data = await res.json() }catch(e){}
  if(!res.ok){ toast(ERR[data.error] || tt('حصل خطأ في السيرفر. حاول تاني.','Server error. Try again.')); throw Error(data.error || res.status) }
  return data;
}

/* ---------- session list ---------- */
async function loadList(){
  const d = await api('list'); me = d.me; sessions = d.sessions;
  const list = el('list'); list.replaceChildren();
  if(!sessions.length) list.append(mk('p', {class:'meta'}, tt('لسه مفيش جلسات.','No sessions yet.')));
  for(const s of sessions) list.append(mk('button', {class:'sess' + (s.id === current ? ' on' : ''), type:'button', onclick:() => open(s.id)},
    bdi(s.title), ' ', mk('span', {class:'pill' + (s.status === 'open' ? ' open' : '')}, s.status === 'open' ? tt('مفتوحة','open') : tt('مقفولة','closed')),
    mk('small', {}, (s.mission ? s.mission + ' · ' : '') + s.cards + tt(' بطاقة',' cards') + ' · ', bdi(s.created_by))));
}
el('new').addEventListener('submit', async ev => {
  ev.preventDefault();
  try{
    const d = await api('create', {title:el('n-title').value, question:el('n-q').value, mission:el('n-m').value || null});
    el('new').reset(); await loadList(); open(d.id); toast(tt('الجلسة بدأت. شارك الرابط مع الفريق.','Session started. Share the link with the team.'));
  }catch(e){}
});

/* ---------- one session ---------- */
async function open(id){
  if(current !== id) editing = null;
  current = id;
  try{ history.replaceState(null, '', '#s' + id) }catch(e){}
  await refresh(true);
  loadList().catch(() => {});
}
async function refresh(force){
  if(!current) return;
  // do not redraw under someone typing in a card editor or the triage form
  if(!force && document.activeElement && document.activeElement.closest && document.activeElement.closest('.card')) return;
  const d = await api('session', undefined, '&id=' + current);
  const typing = document.activeElement && document.activeElement.id === 'body' ? [el('body').selectionStart, el('body').selectionEnd] : null;
  sess = d.session; cards = d.cards; me = d.me; render();
  if(typing && el('body')){ el('body').focus(); el('body').setSelectionRange(typing[0], typing[1]) }
}
function render(){
  const v = el('view'), keep = el('body') ? {val:el('body').value, kind:(document.querySelector('input[name=kind]:checked') || {}).value} : null;
  v.replaceChildren();
  const open = sess.status === 'open';
  v.append(mk('div', {class:'head'},
    mk('div', {}, mk('h2', {style:'font-size:22px'}, sess.title),
      mk('div', {class:'meta'}, (sess.mission ? sess.mission + ' · ' + (MISSIONS[sess.mission] || '') + ' · ' : tt('كل المشروع · ','Whole project · ')) + tt('بدأها ','Started by '), bdi(sess.created_by), ' · ', bdi(when(sess.created_at)), open ? null : tt(' · قفلها ',' · closed by '), open ? null : bdi(sess.closed_by), open ? null : ' · ', open ? null : bdi(when(sess.closed_at)))),
    mk('div', {class:'tools'},
      mk('span', {class:'timer', id:'clock', title:tt('مؤقت على جهازك فقط','Timer on this device only')}, timer ? '' : '—'),
      mk('button', {type:'button', class:'ghost small', onclick:() => startTimer(5)}, tt('٥ دقايق','5 min')),
      mk('button', {type:'button', class:'ghost small', onclick:() => startTimer(10)}, tt('١٠ دقايق','10 min')),
      mk('a', {href:'brainstorm_api.php?action=export&id=' + sess.id}, mk('button', {type:'button', class:'ghost small'}, tt('تنزيل Markdown','Download Markdown'))),
      open && sess.can_close ? mk('button', {type:'button', class:'ghost small', onclick:() => setOpen('close')}, tt('اقفل الجلسة','Close session')) : null,
      !open && sess.can_reopen ? mk('button', {type:'button', class:'ghost small', onclick:() => setOpen('reopen')}, tt('افتحها تاني','Reopen')) : null)));
  if(sess.question) v.append(mk('div', {class:'q', dir:'auto'}, sess.question));
  tickTimer();

  if(open){
    const comp = mk('div', {class:'composer'});
    const sparks = mk('div', {class:'sparks'});
    for(const s of SPARKS) sparks.append(mk('button', {type:'button', class:'spark', onclick:() => { const b = el('body'); b.value = s + ' '; b.focus() }}, s));
    comp.append(mk('div', {class:'meta'}, tt('محتاج بداية؟ اضغط سؤال:','Need a start? Tap a prompt:')), sparks);
    const kinds = mk('div', {class:'kinds', role:'radiogroup', 'aria-label':tt('نوع البطاقة','Card type')});
    for(const [k, [, one]] of Object.entries(KINDS)){ const r = mk('input', {type:'radio', name:'kind', value:k}); r.checked = (keep && keep.kind ? keep.kind : 'idea') === k; kinds.append(mk('label', {}, r, one)) }
    comp.append(kinds);
    const ta = mk('textarea', {id:'body', maxlength:2000, dir:'auto', placeholder:tt('اكتب فكرة واحدة في كل بطاقة… (Ctrl+Enter للإضافة)','One idea per card… (Ctrl+Enter to add)')});
    if(keep) ta.value = keep.val;
    ta.addEventListener('keydown', ev => { if((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') add() });
    comp.append(ta, mk('div', {class:'tools', style:'margin-top:8px'}, mk('button', {type:'button', onclick:add}, tt('أضف البطاقة','Add card')),
      mk('span', {class:'meta'}, tt('الكل يشوف البطاقات ويصوّت. تقدر تعدّل أو تشيل بطاقاتك طول ما الجلسة مفتوحة.','Everyone sees and votes on cards. You can edit or remove your own while the session is open.'))));
    v.append(comp);
  } else v.append(mk('p', {class:'meta'}, tt('الجلسة مقفولة: البطاقات للقراءة فقط.','This session is closed: cards are read-only.')));

  v.append(mk('div', {class:'tools', style:'margin-top:14px'}, mk('span', {class:'meta'}, tt('الترتيب:','Sort:')),
    mk('button', {type:'button', class:'small' + (sort === 'top' ? '' : ' ghost'), onclick:() => { sort = 'top'; render() }}, tt('الأعلى تصويتًا','Most votes')),
    mk('button', {type:'button', class:'small' + (sort === 'new' ? '' : ' ghost'), onclick:() => { sort = 'new'; render() }}, tt('الأحدث','Newest'))));
  const cols = mk('div', {class:'cols'});
  for(const [k, [many, , color]] of Object.entries(KINDS)){
    const list = cards.filter(c => c.kind === k).sort((a, b) => sort === 'top' ? (b.votes - a.votes) || (a.id - b.id) : b.id - a.id);
    const col = mk('div', {class:'col', style:'--c:' + color}, mk('h3', {}, many, mk('span', {class:'meta'}, String(list.length))));
    if(!list.length) col.append(mk('p', {class:'meta'}, '—'));
    for(const c of list) col.append(card(c, open));
    cols.append(col);
  }
  v.append(cols);
}
function card(c, open){
  const n = mk('div', {class:'card', style:'--c:' + KINDS[c.kind][2]});
  if(editing === c.id){
    const ta = mk('textarea', {maxlength:2000, dir:'auto'}); ta.value = c.body;
    n.append(ta, mk('div', {class:'row'},
      mk('button', {type:'button', class:'small', onclick:async () => { try{ await api('edit', {id:c.id, body:ta.value}); editing = null; refresh(true) }catch(e){} }}, tt('حفظ','Save')),
      mk('button', {type:'button', class:'ghost small', onclick:() => { editing = null; render() }}, tt('إلغاء','Cancel'))));
    setTimeout(() => ta.focus(), 0);
    return n;
  }
  n.append(mk('p', {dir:'auto'}, c.body), mk('div', {class:'by'}, bdi(c.author), c.author_role === 'studio' ? tt(' · الاستوديو',' · studio') : '', ' · ', bdi(when(c.created_at))));
  const row = mk('div', {class:'row'},
    mk('button', {type:'button', class:'vote' + (c.voted ? ' on' : ''), disabled:!open, 'aria-pressed':c.voted ? 'true' : 'false', title:tt('صوّت','Vote'), onclick:async () => { try{ await api('vote', {id:c.id, on:!c.voted}); refresh(true) }catch(e){} }}, '▲ ' + c.votes),
    c.status !== 'new' ? mk('span', {class:'st ' + c.status}, STATUS[c.status]) : null);
  if(open && c.mine) row.append(mk('button', {type:'button', class:'ghost small', onclick:() => { editing = c.id; render() }}, tt('تعديل','Edit')));
  if((open && c.mine) || me.role === 'studio') row.append(mk('button', {type:'button', class:'ghost small', onclick:async () => { if(!confirm(tt('تشيل البطاقة دي؟','Remove this card?'))) return; try{ await api('remove', {id:c.id}); refresh(true) }catch(e){} }}, tt('شيل','Remove')));
  n.append(row);
  // link to the script: open the pinned scene in the editor, or pin the card to one
  if(c.scene) n.append(mk('div', {class:'row'}, mk('a', {class:'small', href:'scenes.php#' + c.scene + '&card=' + c.id}, '📜 ', mk('bdi', {dir:'ltr'}, c.scene + ' · ' + ((SCENES.find(x => x.id === c.scene) || {}).name || '')), tt(' — افتحها في السيناريو',' — open in the script'))));
  if(c.mine || me.role === 'studio'){
    const pick = mk('select', {'aria-label':tt('اربطها بمشهد','Pin to a scene'), style:'width:auto;font-size:13px;padding:3px 6px', onchange:async () => { try{ await api('link', {id:c.id, scene:pick.value || null}); toast(pick.value ? tt('اتربطت بالمشهد ','Pinned to ') + pick.value : tt('اتشال الربط.','Unpinned.')); refresh(true) }catch(e){} }},
      mk('option', {value:''}, c.scene ? tt('— شيل الربط —','— unpin —') : tt('📜 اربطها بمشهد…','📜 Pin to a scene…')));
    for(const x of SCENES){ const o = mk('option', {value:x.id}, x.id + ' · ' + x.name); o.selected = c.scene === x.id; pick.append(o) }
    n.append(mk('div', {class:'row'}, pick));
  }
  if(c.reply) n.append(mk('div', {class:'reply', dir:'auto'}, mk('b', {}, tt('رد الاستوديو','Studio reply'), ' (', bdi(c.reply_by), '): '), mk('bdi', {dir:'auto'}, c.reply)));
  if(me.role === 'studio'){
    const sel = mk('select', {'aria-label':tt('حالة البطاقة','Card status')});
    for(const [k, l] of Object.entries(STATUS)){ const o = mk('option', {value:k}, l); o.selected = c.status === k; sel.append(o) }
    const rep = mk('textarea', {maxlength:2000, dir:'auto', style:'min-height:48px', placeholder:tt('رد قصير للعميل (اختياري)','Short reply to the client (optional)')}); rep.value = c.reply;
    n.append(mk('details', {class:'triage'}, mk('summary', {class:'meta'}, tt('فرز الاستوديو','Studio triage')), sel, rep,
      mk('button', {type:'button', class:'small', onclick:async () => { try{ await api('triage', {id:c.id, status:sel.value, reply:rep.value}); toast(tt('اتحفظ.','Saved.')); refresh(true) }catch(e){} }}, tt('حفظ الفرز','Save triage'))));
  }
  return n;
}
async function add(){
  const b = el('body'), kind = (document.querySelector('input[name=kind]:checked') || {}).value || 'idea';
  if(!b.value.trim()) return b.focus();
  try{ await api('add', {session:current, kind, body:b.value}); b.value = ''; await refresh(true); el('body').focus() }catch(e){}
}
async function setOpen(action){
  if(action === 'close' && !confirm(tt('تقفل الجلسة؟ البطاقات هتبقى للقراءة فقط.','Close the session? Cards become read-only.'))) return;
  try{ await api(action, {id:current}); await refresh(true); loadList() }catch(e){}
}

/* ---------- local countdown (each participant runs their own) ---------- */
function startTimer(min){ timer = Date.now() + min * 60000; tickTimer() }
function tickTimer(){
  const c = el('clock'); if(!c) return;
  if(!timer){ c.textContent = '—'; return }
  const left = Math.max(0, Math.round((timer - Date.now()) / 1000));
  c.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  if(!left){ timer = null; toast(tt('الوقت خلص — صوّتوا على أقوى الأفكار.','Time’s up — vote for the strongest ideas.')) }
}
setInterval(tickTimer, 1000);

/* ---------- start, then follow along every few seconds ---------- */
(async () => {
  try{ await loadList() }catch(e){}
  const m = /^#s(\d+)$/.exec(location.hash);
  if(m) open(+m[1]);
  else if(sessions.length) open(sessions.find(s => s.status === 'open')?.id || sessions[0].id);
  setInterval(() => { if(!document.hidden){ refresh(false).catch(() => {}) } }, 5000);
  setInterval(() => { if(!document.hidden){ loadList().catch(() => {}) } }, 20000);
})();
</script>
</body></html>
