// Two reviewers in two browsers against a disposable database.
const { chromium } = require('playwright');
const B = 'http://127.0.0.1:8765/growmind/';
let fails = 0;
const check = (name, ok, extra = '') => { console.log((ok ? 'PASS  ' : 'FAIL  ') + name + (ok ? '' : '  ' + extra)); if (!ok) fails++; };
(async () => {
  const browser = await chromium.launch();
  const errors = [];
  async function user(name) {
    const ctx = await browser.newContext({ viewport: { width: 1400, height: 950 }, deviceScaleFactor: 2, locale: 'ar-EG', timezoneId: 'Africa/Cairo' });
    await ctx.addCookies([{ name: 'gm_lang', value: 'ar', url: B }]); // past the first-visit language choice
    const p = await ctx.newPage();
    p.on('dialog', d => d.accept());
    p.on('pageerror', e => errors.push(name + ': ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !m.text().includes('status of 409')) errors.push(name + ': ' + m.text()); });
    await p.goto(B);
    await p.fill('input[name=name]', name);
    await p.fill('input[name=password]', 'client-pass-0123456789');
    await Promise.all([p.waitForURL(/review\.php/), p.click('button')]);
    await p.waitForSelector('#notes');
    return p;
  }
  const A = await user('منى'), Bp = await user('Karim');
  check('12 items in the list', (await A.locator('#list .item').count()) === 12);
  for (const p of [A, Bp]) { await p.click('#list .item:nth-child(2)'); await p.waitForSelector('#notes'); }
  check('M02 opens second (first story mission)', (await A.locator('.top .chip').first().textContent()) === 'M02');

  await A.fill('#notes', 'منى: المتحف ممتاز، بس عايزين الصورة أوضح.');
  await A.waitForTimeout(600);
  await Bp.evaluate(() => poll());
  check('B is warned that A is editing', (await Bp.locator('#banners').textContent()).includes('منى بيعدّل'), await Bp.locator('#banners').textContent());

  await A.click('#save'); await A.waitForTimeout(700);
  check('A saved, state says saved', (await A.locator('#state').textContent()).includes('محفوظ'), await A.locator('#state').textContent());

  await Bp.evaluate(() => poll()); await Bp.waitForTimeout(300);
  check('B (not typing) receives A\'s saved text', (await Bp.inputValue('#notes')).startsWith('منى: المتحف'));

  // both type, A saves first
  await Bp.fill('#notes', (await Bp.inputValue('#notes')) + '\nKarim: نضيف لقطة للحارس.');
  await A.fill('#notes', (await A.inputValue('#notes')) + '\nمنى: والإضاءة أهدى.');
  await A.click('#save'); await A.waitForTimeout(600);
  await Bp.evaluate(() => poll()); await Bp.waitForTimeout(300);
  const bb = await Bp.locator('#banners').textContent();
  check('B is warned of a newer save while typing', bb.includes('حفظ نسخة أحدث'), bb);
  check('B keeps his own typing', (await Bp.inputValue('#notes')).includes('Karim: نضيف'));

  await Bp.click('#save'); await Bp.waitForSelector('#conflict[open]');
  check('B saving opens the conflict dialog', true);
  check('dialog shows A\'s version', (await Bp.inputValue('#cf-theirs')).includes('والإضاءة أهدى'));
  await Bp.screenshot({ path: '/home/claude/gmw/shot_conflict.png' });
  await Bp.click('#cf-merge');
  const merged = await Bp.inputValue('#notes');
  check('merge keeps both reviewers\' lines', merged.includes('والإضاءة أهدى') && merged.includes('Karim: نضيف'), merged);
  check('merge does not duplicate shared lines', merged.split('منى: المتحف').length === 2, merged);
  await Bp.click('#save'); await Bp.waitForTimeout(700);
  check('merged copy saves cleanly', (await Bp.locator('#state').textContent()).includes('نسخة 3'), await Bp.locator('#state').textContent());

  // refresh shows the saved version
  await A.reload(); await A.waitForSelector('#notes');
  check('A refresh shows the latest saved version', (await A.inputValue('#notes')) === merged);

  // unsaved draft survives a refresh, but saved text shows first
  await A.fill('#notes', merged + '\nمسودة لم تُحفظ');
  await A.waitForTimeout(300);
  await A.reload(); await A.waitForSelector('#notes');
  check('after refresh the saved text is shown', (await A.inputValue('#notes')) === merged);
  check('draft banner offered', (await A.locator('#banners').textContent()).includes('مسودة'));
  await A.click('#banners button:has-text("استرجعها")');
  check('draft restored', (await A.inputValue('#notes')).endsWith('مسودة لم تُحفظ'));
  await A.click('#revert');

  // status pill + another mission keeps its own revision
  await A.click('#list .item:nth-child(5)'); await A.waitForSelector('#notes');
  await A.check('input[value=approved]'); await A.fill('#notes', 'موافقة على M04'); await A.click('#save'); await A.waitForTimeout(600);
  check('another mission saves independently', (await A.locator('#state').textContent()).includes('نسخة 1'));
  check('list dot turns approved', (await A.locator('#list .item:nth-child(5) .dot.approved').count()) === 1);

  await A.click('#list .item:nth-child(2)'); await A.waitForSelector('#notes');
  await A.click('details.history summary'); await A.waitForTimeout(600);
  check('history lists 3 saves of M02', (await A.locator('#hist .hist').count()) === 3);
  await A.screenshot({ path: '/home/claude/gmw/shot_review.png', fullPage: false });

  // mobile layout
  const mctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 3 });
  await mctx.addCookies([{ name: 'gm_lang', value: 'ar', url: B }]);
  const m = await mctx.newPage();
  m.on('pageerror', e => errors.push('mobile: ' + e.message));
  await m.goto(B); await m.fill('input[name=name]', 'Phone'); await m.fill('input[name=password]', 'client-pass-0123456789');
  await Promise.all([m.waitForURL(/review/), m.click('button')]); await m.waitForSelector('#notes');
  const sw = await m.evaluate(() => document.documentElement.scrollWidth);
  check('no horizontal scroll on phone', sw <= 390, 'scrollWidth ' + sw);
  await m.screenshot({ path: '/home/claude/gmw/shot_mobile.png' });

  check('no page or console errors', errors.length === 0, errors.join(' | '));
  console.log('---- ' + fails + ' failed');
  await browser.close();
  process.exit(fails);
})();
