<?php
require __DIR__.'/common.php';
$role = gm_role();
if ($role === null) { header('Location: ./'); exit; }
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? t('الاستوديو','Studio',true) : t('العميل','Client',true));
?><!doctype html>
<html lang="<?=gm_lang()?>" dir="<?=gm_dir()?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GrowMind | <?=t('السيناريو','Script')?></title><?=gm_brand_head()?>
<meta name="gm-token" content="<?=htmlspecialchars((string)($_SESSION['csrf'] ?? ''))?>">
<style>
:root{--ink:#14263c;--navy:#10293b;--teal:#16776c;--teal-soft:#dcf0ea;--paper:#f3f4f1;--line:#dce4e0;--muted:#5d6f73;--warn:#a5401f}
*{box-sizing:border-box}
body{margin:0;font-family:Tahoma,Arial,sans-serif;color:var(--ink);background:var(--paper);line-height:1.7}
header{background:var(--navy);color:#fff;padding:14px 3vw;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header h1{font-size:clamp(19px,2.6vw,26px);margin:0}header small{color:#a7dace;display:block;font-size:12px}
header .who{display:flex;gap:12px;font-size:14px;flex-wrap:wrap;align-items:center}header a{color:#cfe9e2}
main{max-width:1500px;margin:auto;padding:20px 3vw 50px;display:grid;grid-template-columns:250px minmax(0,1fr);gap:20px}
.box{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:0 6px 24px #192c3710}
aside.box{align-self:start;position:sticky;top:14px}
h2{font-size:16px;margin:0 0 8px}h3{font-size:15px;margin:0 0 6px}
.sc{display:flex;gap:8px;align-items:flex-start;width:100%;text-align:start;border:0;border-radius:10px;background:#f3f6f4;color:var(--ink);padding:8px 10px;margin:5px 0;cursor:pointer;font:inherit;font-size:14px;line-height:1.45}
.sc.on{background:#d8ede6;font-weight:bold}.sc b{font-size:12px;background:#fff;border-radius:6px;padding:0 5px;direction:ltr}
.sc .dot{margin-inline-start:auto}
.dot{display:inline-block;width:9px;height:9px;border-radius:50%;flex:none;margin-top:6px;background:#c9d1d4}
.dot.edited{background:#e0a32b}.dot.approved{background:var(--teal)}
.legend{font-size:12px;color:var(--muted);margin-top:8px}.legend span{display:inline-flex;align-items:center;gap:4px;margin-inline-end:10px}.legend .dot{margin:0}
.work{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;margin-top:10px}
.head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start}
.place{font-size:13px;color:var(--muted);direction:ltr;text-align:start}
.chip{display:inline-block;border-radius:20px;padding:2px 10px;font-size:12px;font-weight:bold;background:#eef0f4}.chip.edited{background:#fff2d6;color:#7a520a}.chip.approved{background:var(--teal-soft);color:#135e55}
textarea,input,select{width:100%;font:inherit;border:1px solid #bfcfc9;border-radius:9px;padding:9px 11px;background:#fbfcfb;color:var(--ink)}
textarea{resize:vertical;line-height:1.75}
#text{min-height:380px;font-family:"Courier New",Courier,monospace;font-size:15px;direction:ltr;text-align:left;unicode-bidi:plaintext}
button{font:inherit;cursor:pointer;border:0;border-radius:9px;padding:8px 15px;background:var(--teal);color:#fff;font-weight:bold}
button.ghost{background:#e6eeeb;color:#1d554e}button.small{padding:4px 10px;font-size:13px}button.warn{background:var(--warn)}button:disabled{opacity:.5;cursor:default}
:focus-visible{outline:3px solid #8fd1bd;outline-offset:1px}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px}
.meta{font-size:13px;color:var(--muted)}
details{margin-top:12px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:#fbfcfb}
details>summary{cursor:pointer;font-weight:bold;font-size:14px}
.orig{white-space:pre-wrap;font-family:"Courier New",Courier,monospace;font-size:14px;direction:ltr;text-align:left;background:#f7f5ef;border-radius:8px;padding:10px;margin-top:8px;max-height:340px;overflow:auto}
.idea{border:1px solid var(--line);border-inline-start:4px solid var(--teal);border-radius:9px;padding:8px 10px;margin-bottom:8px;font-size:14px}
.idea p{margin:0 0 4px;white-space:pre-wrap;overflow-wrap:anywhere}
.idea.question{border-inline-start-color:#3d63b8}.idea.concern{border-inline-start-color:#b0542c}
.ai{margin-top:16px;border:2px solid #cfe6de;border-radius:14px;padding:14px;background:#f8fcfa}
.steps{display:grid;gap:12px}
.step{display:grid;grid-template-columns:28px minmax(0,1fr);gap:8px}
.step>b{width:26px;height:26px;border-radius:50%;background:var(--teal);color:#fff;display:grid;place-items:center;font-size:13px}
#prompt{min-height:140px;font-size:13px;direction:ltr;text-align:left;background:#f3f6f4;margin-top:6px}
#answer{min-height:150px;direction:ltr;text-align:left;font-family:"Courier New",Courier,monospace;font-size:14px}
.cmp{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px}.cmp pre{white-space:pre-wrap;margin:0;font-size:13px;direction:ltr;text-align:left;background:#fff;border:1px solid var(--line);border-radius:8px;padding:8px;max-height:320px;overflow:auto}
.cmp ins{background:#d6f1e2;text-decoration:none}.cmp del{background:#fbe1d7}
.banner{border-radius:10px;padding:10px 14px;margin-bottom:12px;background:#fff2d6}.banner.bad{background:#fbe1d7}
.note{font-size:12px;color:#7a520a;background:#fff8e8;border:1px solid #efd9a7;border-radius:8px;padding:6px 9px}
#toast{position:fixed;bottom:18px;inset-inline-end:18px;background:var(--navy);color:#fff;border-radius:10px;padding:10px 16px;font-size:14px;opacity:0;transition:.25s;pointer-events:none;z-index:5}#toast.on{opacity:1}
@media(max-width:1150px){.work{grid-template-columns:1fr}}
@media(max-width:860px){main{grid-template-columns:1fr}aside.box{position:static}.cmp{grid-template-columns:1fr}}
</style></head>
<body><?=gm_brand_bar()?>
<header>
  <div><small lang="en">GrowMind City · ICON Studio · Before the Final Move</small><h1><?=t('السيناريو — تعديل المشاهد','Script — edit the scenes')?></h1></div>
  <div class="who"><span><?=t('داخل باسم','Signed in as')?> <b><?=htmlspecialchars($name)?></b></span>
    <?php if ($role === 'studio') { ?><a href="./"><?=t('مساحة الاستوديو','Studio workspace')?></a><?php } ?>
    <a href="review.php"><?=t('مراجعة المهام','Mission review')?></a><a href="brainstorm.php"><?=t('العصف الذهني','Brainstorming')?></a><a href="./?logout=1"><?=t('خروج','Sign out')?></a></div>
</header>
<main>
  <aside class="box"><h2><?=t('المشاهد','Scenes')?></h2><div id="list"><p class="meta"><?=t('جاري التحميل…','Loading…')?></p></div>
    <div class="legend"><span><i class="dot"></i><?=t('الأصل','Original')?></span><span><i class="dot edited"></i><?=t('معدّل','Edited')?></span><span><i class="dot approved"></i><?=t('معتمد','Approved')?></span></div></aside>
  <section class="box" id="view" aria-live="polite"><p class="meta"><?=t('جاري التحميل…','Loading…')?></p></section>
</main>
<div id="toast" role="status"></div>
<script>
'use strict';
const EN = document.documentElement.lang === 'en', tt = (ar, en) => EN ? en : ar;
const TOKEN = document.querySelector('meta[name="gm-token"]').content;
const el = id => document.getElementById(id);
const KIND = {idea:tt('فكرة','Idea'), question:tt('سؤال','Question'), concern:tt('مخاوف','Concern')};
const STATUS = {original:tt('النص الأصلي','Original text'), edited:tt('معدّل · بانتظار اعتماد الاستوديو','Edited · awaiting studio approval'), approved:tt('معتمد من الاستوديو','Approved by the studio')};
let me = null, scenes = [], current = null, base = 0, dirty = false, focusCard = null;

function mk(tag, attrs = {}, ...kids){ const n = document.createElement(tag); for(const [k,v] of Object.entries(attrs)) if(k === 'class') n.className = v; else if(k.startsWith('on')) n.addEventListener(k.slice(2), v); else if(v !== false && v != null) n.setAttribute(k, v === true ? '' : v); for(const k of kids.flat()) if(k != null) n.append(k); return n }
const bdi = t => mk('bdi', {}, t);
function toast(m){ const t = el('toast'); t.textContent = m; t.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('on'), 3500) }
function when(iso){ try{ return new Intl.DateTimeFormat(EN ? 'en-GB' : 'ar-EG', {timeZone:'Africa/Cairo', day:'numeric', month:'short', hour:'numeric', minute:'2-digit'}).format(new Date(iso)) }catch(e){ return iso } }
async function api(action, body, query = ''){
  const opts = body === undefined ? {cache:'no-store'} : {method:'POST', headers:{'Content-Type':'application/json','X-GrowMind-Token':TOKEN}, body:JSON.stringify(body)};
  const res = await fetch('scenes_api.php?action=' + action + query, opts);
  if(res.status === 401){ location.href = './'; throw Error('auth') }
  let data = {}; try{ data = await res.json() }catch(e){}
  if(res.status === 409 && data.conflict) return data;
  if(!res.ok){ toast({invalid:tt('النص فاضي أو طويل جدًا.','The text is empty or too long.'), csrf:tt('انتهت صلاحية الصفحة. حدّثها.','Page expired. Refresh it.'), forbidden:tt('مش مسموح.','Not allowed.')}[data.error] || tt('حصل خطأ في السيرفر.','Server error.')); throw Error(data.error || res.status) }
  return data;
}
const scene = id => scenes.find(s => s.id === id);

/* ---------- list ---------- */
function renderList(){
  const l = el('list'); l.replaceChildren();
  for(const s of scenes) l.append(mk('button', {type:'button', class:'sc' + (s.id === current ? ' on' : ''), onclick:() => go(s.id)},
    mk('b', {}, s.id), mk('span', {}, mk('bdi', {dir:'ltr'}, s.name), s.ideas.length ? mk('span', {class:'meta'}, ' · ' + s.ideas.length + tt(' فكرة',' ideas')) : null), mk('i', {class:'dot ' + s.status, title:STATUS[s.status]})));
}
function go(id, card){
  if(dirty && id !== current && !confirm(tt('فيه تعديلات لم تُحفظ في المشهد ده. تسيبها؟','You have unsaved changes in this scene. Leave them?'))) return;
  current = id; focusCard = card || null; dirty = false;
  try{ history.replaceState(null, '', '#' + id + (card ? '&card=' + card : '')) }catch(e){}
  renderList(); renderScene();
}

/* ---------- one scene ---------- */
function renderScene(){
  const s = scene(current), v = el('view'); base = s.revision; v.replaceChildren();
  const stamp = s.revision ? [tt('نسخة ','Version ') + s.revision + ' · ', bdi(s.updated_by), ' · ', bdi(when(s.updated_at))] : [tt('لم يُعدَّل بعد','Not edited yet')];
  if(s.status === 'approved') stamp.push(tt(' · اعتمدها ',' · approved by '), bdi(s.approved_by));
  v.append(mk('div', {class:'head'},
    mk('div', {}, mk('h2', {style:'font-size:22px;margin:0'}, mk('span', {dir:'ltr'}, s.id + ' · ' + s.name)), mk('div', {class:'place'}, s.place)),
    mk('div', {}, mk('span', {class:'chip ' + s.status}, STATUS[s.status]), mk('div', {class:'meta'}, stamp))));
  v.append(mk('div', {id:'banner'}));
  const work = mk('div', {class:'work'}), left = mk('div'), right = mk('div');
  const ta = mk('textarea', {id:'text', spellcheck:'true', 'aria-label':tt('نص المشهد','Scene text')}); ta.value = s.text;
  ta.addEventListener('input', () => { dirty = ta.value !== scene(current).text; el('save').disabled = !dirty });
  left.append(ta,
    mk('input', {id:'note', maxlength:300, dir:'auto', placeholder:tt('ملاحظة قصيرة عن التعديل (اختياري) — مثلًا: من فكرة جلسة العصف','Short note about this change (optional) — e.g. from the brainstorm idea')}),
    mk('div', {class:'row'},
      mk('button', {type:'button', id:'save', disabled:true, onclick:() => save()}, tt('احفظ نسخة جديدة','Save a new version')),
      mk('button', {type:'button', class:'ghost', onclick:() => { if(!confirm(tt('ترجّع النص الأصلي في المحرر؟ (مش هيتحفظ غير لما تضغط حفظ)','Put the original text back in the editor? (Nothing is saved until you press Save)'))) return; ta.value = s.original; ta.dispatchEvent(new Event('input')) }}, tt('رجّع الأصل في المحرر','Put the original back')),
      me.role === 'studio' && s.revision && s.status !== 'approved' ? mk('button', {type:'button', class:'ghost', onclick:approve}, tt('اعتمد النسخة دي','Approve this version')) : null),
    mk('p', {class:'meta'}, tt('الحوار الإنجليزي يفضل إنجليزي. كل حفظ نسخة جديدة؛ النسخ القديمة في السجل تحت. أي تعديل بعد الاعتماد يرجّع المشهد «معدّل» لحد ما الاستوديو يعتمده تاني.','English dialogue stays in English. Every save is a new version; older ones are in the history below. Any change after approval returns the scene to “edited” until the studio approves it again.')));
  left.append(aiPanel());
  left.append(mk('details', {}, mk('summary', {}, tt('النص الأصلي من ملف العميل (صفحة ','Original text from the client PDF (page ') + s.page + ')'), mk('div', {class:'orig'}, s.original)));
  left.append(mk('details', {ontoggle:ev => ev.target.open && loadHistory()}, mk('summary', {}, tt('سجل النسخ','Version history')), mk('div', {id:'hist', class:'meta'}, tt('جاري التحميل…','Loading…'))));
  right.append(mk('h3', {}, tt('أفكار من العصف الذهني','Ideas from brainstorming')));
  if(!s.ideas.length) right.append(mk('p', {class:'meta'}, tt('مفيش أفكار مربوطة بالمشهد ده. من صفحة العصف الذهني اختار «اربطها بمشهد».','No ideas pinned to this scene yet. On the brainstorming page, use “Pin to a scene”.')));
  for(const c of s.ideas) right.append(mk('div', {class:'idea ' + c.kind},
    mk('div', {class:'meta'}, KIND[c.kind] + ' · ', bdi(c.author), ' · ▲' + c.votes),
    mk('p', {dir:'auto'}, c.body),
    mk('div', {class:'row', style:'margin-top:2px'},
      mk('button', {type:'button', class:'small', onclick:() => useIdea(c)}, tt('اشتغل عليها مع الـAI','Work on it with AI')),
      mk('a', {class:'meta', href:'brainstorm.php#s' + c.session}, bdi(c.session_title)))));
  work.append(left, right); v.append(work);
  if(focusCard){ const c = s.ideas.find(i => i.id === +focusCard); if(c) setTimeout(() => useIdea(c), 0); focusCard = null }
}

/* ---------- AI help: the client's own Claude or ChatGPT, never the studio's keys ---------- */
function aiPanel(){
  const box = mk('div', {class:'ai', id:'ai'});
  box.append(mk('h3', {}, '✦ ', tt('طوّر المشهد مع الذكاء الاصطناعي — من حسابك أنت','Develop the scene with AI — using your own account')),
    mk('p', {class:'meta', style:'margin-top:0'}, tt('الصفحة دي مش بتبعت حاجة لأي AI من عندنا. بتجهّز لك الطلب، تنسخه لحسابك في Claude أو ChatGPT، وترجّع الرد هنا تقارنه وتقرر.','This page sends nothing to any AI on our side. It prepares the request; you copy it into your own Claude or ChatGPT account and paste the answer back here to compare and decide.')));
  const steps = mk('div', {class:'steps'});
  const instr = mk('textarea', {id:'instr', dir:'auto', style:'min-height:70px', placeholder:tt('عايز إيه يتغير؟ مثلًا: خلّي الأطفال هم اللي يقترحوا مكان الكاميرا، والحارس يبقى أخف دم.','What should change? e.g. let the children propose where the camera goes, and make the guard funnier.')});
  steps.append(mk('div', {class:'step'}, mk('b', {}, '1'), mk('div', {}, mk('label', {for:'instr', class:'meta'}, tt('اكتب الفكرة أو التعديل (عربي أو إنجليزي)','Write the idea or change (Arabic or English)')), instr)));
  const prompt = mk('textarea', {id:'prompt', readonly:true, 'aria-label':tt('الطلب الجاهز','Ready-made request')});
  steps.append(mk('div', {class:'step'}, mk('b', {}, '2'), mk('div', {},
    mk('div', {class:'row', style:'margin-top:0'},
      mk('button', {type:'button', class:'small', id:'copy', onclick:async () => { prompt.value = buildPrompt(); try{ await navigator.clipboard.writeText(prompt.value); toast(tt('اتنسخ. الصقه في حسابك.','Copied. Paste it into your account.')) }catch(e){ prompt.select(); toast(tt('اختار النص وانسخه يدويًا.','Select the text and copy it by hand.')) } }}, tt('جهّز الطلب وانسخه','Prepare and copy the request')),
      mk('a', {href:'https://claude.ai/new', target:'_blank', rel:'noopener noreferrer'}, mk('button', {type:'button', class:'ghost small', tabindex:'-1'}, tt('افتح Claude','Open Claude'))),
      mk('a', {href:'https://chatgpt.com/', target:'_blank', rel:'noopener noreferrer'}, mk('button', {type:'button', class:'ghost small', tabindex:'-1'}, tt('افتح ChatGPT','Open ChatGPT')))),
    prompt)));
  const ans = mk('textarea', {id:'answer', placeholder:tt('الصق رد الـAI هنا (المشهد كامل بعد التعديل)…','Paste the AI’s answer here (the full revised scene)…')});
  steps.append(mk('div', {class:'step'}, mk('b', {}, '3'), mk('div', {}, ans,
    mk('div', {class:'row'},
      mk('button', {type:'button', class:'small', onclick:() => compare(ans.value)}, tt('قارنه بالنص الحالي','Compare with the current text')),
      mk('button', {type:'button', class:'ghost small', onclick:() => { if(!ans.value.trim()) return; el('text').value = ans.value.trim(); el('text').dispatchEvent(new Event('input')); el('text').scrollIntoView({behavior:'smooth', block:'center'}); toast(tt('اتحط في المحرر. راجعه، عدّل، واحفظ.','Put in the editor. Review, edit and save.')) }}, tt('حطه في المحرر','Put it in the editor'))),
    mk('div', {id:'cmp'}))));
  box.append(steps);
  // Optional: the client's own API key, kept only in this browser and sent straight to Anthropic.
  const key = mk('input', {type:'password', id:'k', autocomplete:'off', placeholder:'sk-ant-…', dir:'ltr'});
  const model = mk('input', {id:'model', dir:'ltr', value:store('gm_ai_model') || 'claude-sonnet-5-5'});
  key.value = store('gm_ai_key') || '';
  const remember = mk('input', {type:'checkbox', id:'remember', style:'width:auto'}); remember.checked = !!localGet('gm_ai_key');
  box.append(mk('details', {}, mk('summary', {}, tt('متقدم: استخدم مفتاح API بتاعك (اختياري)','Advanced: use your own API key (optional)')),
    mk('p', {class:'note'}, tt('المفتاح بيفضل في المتصفح ده بس وبيتبعت مباشرة لـAnthropic، ومش بيعدّي على سيرفر ICON Studio ولا بيتحفظ عندنا. الاستهلاك على حسابك. استخدمه على جهازك الشخصي بس.','The key stays in this browser only and goes straight to Anthropic; it never passes through or is stored on ICON Studio’s server. Usage is billed to your account. Use it on your own device only.')),
    mk('label', {for:'k', class:'meta'}, tt('مفتاح Anthropic API','Anthropic API key')), key,
    mk('label', {for:'model', class:'meta'}, tt('الموديل','Model')), model,
    mk('label', {class:'meta', style:'display:flex;gap:6px;align-items:center;margin-top:6px'}, remember, tt('افتكر المفتاح على الجهاز ده (غير كده بيتمسح لما تقفل التاب)','Remember the key on this device (otherwise it is cleared when you close the tab)')),
    mk('div', {class:'row'},
      mk('button', {type:'button', class:'small', id:'run', onclick:() => runOwnKey(key.value.trim(), model.value.trim(), remember.checked)}, tt('اطلب الاقتراح مباشرة','Ask for the proposal directly')),
      mk('button', {type:'button', class:'ghost small', onclick:() => { forget(); key.value = ''; toast(tt('اتمسح المفتاح من المتصفح.','Key removed from this browser.')) }}, tt('امسح المفتاح','Forget the key')))));
  return box;
}
function localGet(k){ try{ return localStorage.getItem(k) }catch(e){ return null } }
function store(k){ try{ return sessionStorage.getItem(k) || localStorage.getItem(k) }catch(e){ return null } }
function forget(){ try{ sessionStorage.removeItem('gm_ai_key'); localStorage.removeItem('gm_ai_key') }catch(e){} }
function buildPrompt(){
  const s = scene(current), text = el('text').value, instr = el('instr').value.trim();
  return `You are helping revise one scene of the screenplay "Before the Final Move" for GrowMind City, an educational animated series for children aged 7 to 10, produced by ICON Studio.

Rules:
- Keep all spoken dialogue in English. The instruction below may be written in Arabic; follow it, but write the scene in English.
- The students make the decisions. No adult and no robot solves the problem for them on screen.
- AELOS (the real LEJU robot) acts and shows physical stakes, but never decides for the students.
- No villain characters; problems are things that happen in the city. Keep the stakes safe and clear for ages 7 to 10.
- Keep the scene's place, characters and roughly its length unless the instruction says otherwise.
- Return only the complete revised scene text, in the same plain format. No commentary before or after it.

SCENE ${s.id} — ${s.name} — ${s.place}

CURRENT TEXT:
"""
${text}
"""

WHAT TO CHANGE:
${instr || '(no instruction given: suggest the single most useful improvement and apply it)'}
`;
}
function useIdea(c){
  el('instr').value = c.body;
  el('ai').scrollIntoView({behavior:'smooth', block:'start'});
  el('instr').focus();
  toast(tt('الفكرة في الخطوة 1. كمّل عليها، وبعدين جهّز الطلب.','The idea is in step 1. Add to it, then prepare the request.'));
}
async function runOwnKey(key, model, remember){
  if(!key){ toast(tt('حط مفتاحك الأول.','Enter your key first.')); return }
  try{ forget(); (remember ? localStorage : sessionStorage).setItem('gm_ai_key', key); sessionStorage.setItem('gm_ai_model', model) }catch(e){}
  const btn = el('run'); btn.disabled = true; btn.textContent = tt('جاري الطلب…','Asking…');
  try{
    const res = await fetch('https://api.anthropic.com/v1/messages', {method:'POST', headers:{'content-type':'application/json','x-api-key':key,'anthropic-version':'2023-06-01','anthropic-dangerous-direct-browser-access':'true'},
      body:JSON.stringify({model, max_tokens:4000, messages:[{role:'user', content:buildPrompt()}]})});
    const d = await res.json().catch(() => ({}));
    if(!res.ok) throw Error((d.error && d.error.message) || res.status);
    el('answer').value = (d.content || []).filter(b => b.type === 'text').map(b => b.text).join('\n').trim();
    compare(el('answer').value);
  }catch(e){ toast(tt('الطلب ماتمّش: ','The request failed: ') + e.message) }
  finally{ btn.disabled = false; btn.textContent = tt('اطلب الاقتراح مباشرة','Ask for the proposal directly') }
}
/* word-level comparison, enough to see what the AI changed */
function compare(next){
  const cur = el('text').value, box = el('cmp'); box.replaceChildren();
  if(!next.trim()) return;
  const a = cur.split(/(\s+)/), b = next.split(/(\s+)/);
  if(a.length * b.length > 4e6){ box.append(mk('p', {class:'meta'}, tt('النص طويل على المقارنة التفصيلية.','Too long for a detailed comparison.'))); return }
  const n = a.length, m = b.length, L = Array.from({length:n + 1}, () => new Uint32Array(m + 1));
  for(let i = n - 1; i >= 0; i--) for(let j = m - 1; j >= 0; j--) L[i][j] = a[i] === b[j] ? L[i+1][j+1] + 1 : Math.max(L[i+1][j], L[i][j+1]);
  const left = mk('pre'), right = mk('pre'); let i = 0, j = 0;
  while(i < n || j < m){
    if(i < n && j < m && a[i] === b[j]){ left.append(a[i]); right.append(b[j]); i++; j++ }
    else if(j < m && (i >= n || L[i][j+1] >= L[i+1][j])) right.append(mk('ins', {}, b[j++]));
    else left.append(mk('del', {}, a[i++]));
  }
  box.append(mk('div', {class:'cmp'}, mk('div', {}, mk('div', {class:'meta'}, tt('الحالي (المحذوف بالأحمر)','Current (removed in red)')), left), mk('div', {}, mk('div', {class:'meta'}, tt('الاقتراح (المضاف بالأخضر)','Proposal (added in green)')), right)));
}

/* ---------- save, approve, history ---------- */
async function save(){
  const s = scene(current), text = el('text').value;
  const d = await api('save', {id:s.id, text, base, note:el('note').value}).catch(() => null);
  if(!d) return;
  if(d.conflict){
    const c = d.conflict; base = c.revision;
    el('banner').replaceChildren(mk('div', {class:'banner bad'},
      mk('div', {}, bdi(c.updated_by), tt(' حفظ نسخة أحدث (',' saved a newer version ('), bdi(when(c.updated_at)), tt(') وإنت بتكتب. نصك لسه في المحرر.',') while you were typing. Your text is still in the editor.')),
      mk('div', {class:'row'},
        mk('button', {type:'button', class:'small warn', onclick:() => { el('banner').replaceChildren(); save() }}, tt('احفظ نسختي فوقها','Save mine over it')),
        mk('button', {type:'button', class:'ghost small', onclick:() => { Object.assign(s, c); dirty = false; renderScene(); el('answer').value = text; compare(text); el('ai').scrollIntoView(); toast(tt('النسخة الأحدث في المحرر، ونصك في خانة المقارنة.','The newer version is in the editor; your text is in the comparison box.')) }}, tt('خد نسختهم وحط نسختي للمقارنة','Take theirs, keep mine for comparison')))));
    return;
  }
  Object.assign(s, d.saved); dirty = false; toast(d.unchanged ? tt('مفيش تغيير.','No change.') : tt('اتحفظت نسخة ','Saved version ') + d.saved.revision);
  renderList(); renderScene();
}
async function approve(){
  const s = scene(current);
  if(!confirm(tt('تعتمد نسخة ','Approve version ') + s.revision + '?')) return;
  const d = await api('approve', {id:s.id, revision:s.revision}).catch(() => null);
  if(!d) return;
  if(d.conflict){ toast(tt('فيه نسخة أحدث. حدّث الصفحة.','A newer version exists. Refresh.')); return }
  Object.assign(s, d.saved); renderList(); renderScene(); toast(tt('اتعتمدت.','Approved.'));
}
async function loadHistory(){
  const box = el('hist');
  try{
    const d = await api('history', undefined, '&id=' + current);
    box.replaceChildren();
    if(!d.history.length){ box.append(tt('لسه مفيش نسخ محفوظة.','No saved versions yet.')); return }
    for(const h of d.history) box.append(mk('div', {style:'border-top:1px solid var(--line);padding:6px 0'},
      mk('div', {}, tt('نسخة ','Version ') + h.revision + ' · ', bdi(h.updated_by), ' · ', bdi(when(h.updated_at)), h.note ? mk('span', {}, ' — ', bdi(h.note)) : null),
      mk('button', {type:'button', class:'ghost small', onclick:() => { el('text').value = h.text; el('text').dispatchEvent(new Event('input')); toast(tt('النسخة في المحرر. احفظ لو عايز ترجّعها.','That version is in the editor. Save to restore it.')) }}, tt('حطها في المحرر','Put it in the editor'))));
  }catch(e){ box.textContent = tt('تعذّر تحميل السجل.','Couldn’t load the history.') }
}

/* ---------- start, then keep up with the others ---------- */
async function load(){ const d = await api('state'); me = d.me; return d.scenes }
(async () => {
  try{ scenes = await load() }catch(e){ el('view').textContent = tt('تعذّر التحميل.','Couldn’t load.'); return }
  const m = /^#(S\d+)(?:&card=(\d+))?$/.exec(location.hash);
  current = m && scene(m[1]) ? m[1] : scenes[0].id; focusCard = m && m[2];
  renderList(); renderScene();
  setInterval(async () => {
    if(document.hidden) return;
    let fresh; try{ fresh = await load() }catch(e){ return }
    const mine = scene(current), theirs = fresh.find(s => s.id === current);
    const changed = theirs.revision !== mine.revision || theirs.status !== mine.status || JSON.stringify(theirs.ideas) !== JSON.stringify(mine.ideas);
    scenes = fresh;
    renderList();
    if(!changed) return;
    const busy = dirty || (document.activeElement && document.activeElement.closest && document.activeElement.closest('#ai'));
    if(!busy) renderScene();
    else if(theirs.revision !== base) el('banner').replaceChildren(mk('div', {class:'banner'}, bdi(theirs.updated_by), tt(' حفظ نسخة أحدث من المشهد ده. لما تحفظ هتشوف الاختيارات.',' saved a newer version of this scene. When you save you’ll get the choices.')));
  }, 15000);
})();
addEventListener('beforeunload', ev => { if(dirty){ ev.preventDefault(); ev.returnValue = '' } });
</script>
</body></html>
