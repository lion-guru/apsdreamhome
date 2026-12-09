#!/usr/bin/env node
/**
 * Bhulekh fetcher (Playwright, operator-in-loop).
 *
 *   node scripts/bhulekh_fetch.mjs --dry-run
 *   node scripts/bhulekh_fetch.mjs --inspect
 *   node scripts/bhulekh_fetch.mjs <config.json>   (written by bhulekh_worker.php)
 *
 * Rules: never solve/type a captcha. If a captcha is present the operator
 * fills it in the visible headed browser within the wait window; this
 * script only polls for the result. Selectors come from
 * scripts/bhulekh_selectors.json when set, else generic label/option
 * matching against the live DOM (discovery is logged in the output).
 * Stdout: exactly one final JSON line = the result contract for PHP.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.dirname(here);
const args = process.argv.slice(2);
const log = (...a) => console.error(...a);
const emit = (obj) => console.log(JSON.stringify(obj));
const norm = (s) => String(s ?? '').toLowerCase().replace(/[^a-z0-9\u0900-\u097F]/g, '');

function loadSelectors(explicitPath) {
  const p = explicitPath || path.join(here, 'bhulekh_selectors.json');
  try {
    const j = JSON.parse(fs.readFileSync(p, 'utf8'));
    const out = {};
    for (const k of ['district', 'tehsil', 'village', 'fasli', 'gata', 'captcha', 'searchButton', 'resultTable']) {
      out[k] = j[k] && typeof j[k] === 'string' && j[k].trim() !== '' ? j[k] : null;
    }
    return out;
  } catch {
    return {};
  }
}

if (args.includes('--dry-run')) {
  emit({
    ok: true, dry_run: true,
    steps: [
      'launch headed chromium (Playwright)',
      'open portal_url',
      'pick district/tehsil/village/fasli dropdowns (selectors json or label matching)',
      'fill gata number',
      'PAUSE for operator captcha (never auto-solved) up to 180s, polling for result',
      'click search, capture HTML+tables+screenshot',
      'emit parsed JSON for PHP ingest (status=parsed, admin verifies)',
    ],
  });
  process.exit(0);
}

let chromium;
try {
  ({ chromium } = await import('playwright'));
} catch (e) {
  emit({ ok: false, error: 'portal_error', message: `Playwright load fail: ${e.message}. Run: npx playwright install chromium` });
  process.exit(1);
}

const inspectMode = args.includes('--inspect');
const configPath = args.find((a) => a.endsWith('.json'));
let cfg = {};
if (configPath) {
  try { cfg = JSON.parse(fs.readFileSync(configPath, 'utf8')); } catch (e) {
    emit({ ok: false, error: 'portal_error', message: `config padh nahi paya: ${e.message}` });
    process.exit(1);
  }
}
const selectors = loadSelectors(cfg.selectors_path || undefined);
const portalUrl = cfg.portal_url || process.env.BHULEKH_URL || 'https://upbhulekh.gov.in/';
const outDir = cfg.output_dir || path.join(root, 'storage', 'app', 'bhulekh', 'inspect');
fs.mkdirSync(outDir, { recursive: true });
const stamp = new Date().toISOString().replace(/[:.]/g, '-');

async function discoverSelects(page) {
  return page.$$eval('select', (els) => els.map((el) => {
    const wrap = el.closest('div') || el.parentElement;
    const label = (wrap ? wrap.innerText.split('\n')[0] : '') || el.getAttribute('aria-label') || el.name || el.id || '';
    return {
      name: el.name || '', id: el.id || '', label: String(label).slice(0, 80),
      options: Array.from(el.options).slice(0, 12).map((o) => o.textContent.trim()),
      optionCount: el.options.length,
    };
  }));
}

async function pickOption(page, kind, wanted, configuredSelector, keywords) {
  const trySelect = async (handle, el) => {
    const opts = await page.$$eval(el, (sel) => Array.from(sel.options).map((o) => ({ v: o.value, t: o.textContent.trim() })));
    const w = norm(wanted);
    let hit = opts.find((o) => norm(o.t) === w);
    if (!hit) hit = opts.find((o) => norm(o.t).includes(w) || w.includes(norm(o.t)));
    if (!hit && kind === 'village') {
      // Tal Kandala <-> Talkandala style spacing variants are already handled by norm().
      hit = opts.find((o) => norm(o.t).replace(/^tal/, '') === w.replace(/^tal/, ''));
    }
    if (hit) { await page.selectOption(el, hit.v); return hit.t; }
    log(`[bhulekh] ${kind}: option "${wanted}" nahi mila; pehle options:`, opts.slice(0, 10).map((o) => o.t).join(', '));
    return null;
  };
  if (configuredSelector) {
    const el = await page.$(configuredSelector);
    if (el) return trySelect(handleOf(el), configuredSelector);
  }
  const selects = await page.$$('select');
  for (const el of selects) {
    const meta = await el.evaluate((node) => {
      const wrap = node.closest('div') || node.parentElement;
      return {
        text: ((wrap ? wrap.innerText.split('\n')[0] : '') + ' ' + (node.getAttribute('aria-label') || '') + ' ' + node.name + ' ' + node.id).toLowerCase(),
      };
    });
    if (keywords.some((k) => meta.text.includes(k))) {
      return trySelect(null, el);
    }
  }
  log(`[bhulekh] ${kind}: matching <select> nahi mila (keywords ${keywords.join('/')})`);
  return null;
}
const handleOf = (h) => h;

/** Home (Angular SPA) -> click "खतौनी (अधिकार अभिलेख) की नक़ल देखें" service button. */
async function gotoKhatauniForm(page) {
  const existing = await page.$$('select');
  if (existing.length > 0) return { clicked: false, reason: 'form selects already present' };
  // Dismiss any welcome modal that may overlay the service buttons.
  try {
    const closeBtn = await page.$('.modal .btn-close, .modal [data-bs-dismiss="modal"], .modal .close');
    if (closeBtn && await closeBtn.isVisible()) { await closeBtn.click(); await page.waitForTimeout(600); }
  } catch { /* no modal */ }
  const clickedText = await page.evaluate(() => {
    const els = Array.from(document.querySelectorAll('button, a, [role="button"]'));
    const texts = els.map((e) => (e.textContent || '').trim().slice(0, 60)).filter(Boolean).slice(0, 12);
    const hit = els.find((e) => {
      const t = (e.textContent || '').trim();
      return t.includes('खतौनी') && (t.includes('नक़ल') || t.includes('नकल') || t.includes('देखें') || t.includes('अधिकार अभिलेख'));
    });
    if (!hit) return { found: false, texts };
    hit.scrollIntoView({ block: 'center' });
    hit.click();
    return { found: true, text: (hit.textContent || '').trim().slice(0, 80) };
  }).catch(() => ({ found: false, texts: [] }));
  log(`[bhulekh] khatauni button search: ${JSON.stringify(clickedText)}`);
  if (!clickedText.found) return { clicked: false, reason: 'khatauni service button nahi mila', candidates: clickedText.texts };
  await page.waitForTimeout(6000); // slow portal: selection page ko settle hone do
  return { clicked: true, text: clickedText.text };
}

/** Dismiss a SweetAlert popup (e.g. transient API error) via its OK button. */
async function dismissSwal(page) {
  try {
    const popup = await page.$('.swal2-popup');
    if (!popup || !(await popup.isVisible())) return false;
    const title = await page.$eval('.swal2-title', (n) => (n.textContent || '').trim()).catch(() => '');
    const html = await page.$eval('.swal2-html-container', (n) => (n.textContent || '').trim()).catch(() => '');
    log(`[bhulekh] SweetAlert dismiss: ${title} ${html}`.slice(0, 160));
    const ok = await page.$('.swal2-confirm');
    if (ok) await ok.click({ timeout: 3000 });
    await page.waitForTimeout(900);
    return true;
  } catch { return false; }
}

/**
 * Scoped picker (v4): click inside THIS stage's card only. The card is the
 * first bordered ancestor of its heading ("जनपद चुनें"/"तहसील चुनें").
 * Global text clicks are ambiguous when tehsil==district name (Gorakhpur).
 * One click per attempt; portal list API is intermittently flaky, so the
 * fill+click is retried (with SweetAlert dismissed between attempts).
 */
async function pickSearchList(page, kind, wanted) {
  await dismissSwal(page);
  const terms = { district: ['district'], tehsil: ['tehsil'], village: ['village', 'gaon'], fasli: ['fasli', 'year'] }[kind] || [kind];
  const headingText = { district: 'जनपद चुनें', tehsil: 'तहसील चुनें' }[kind] || null;
  const findBox = async () => {
    const inputs = await page.$$('input');
    let fallbackBox = null;
    for (const el of inputs) {
      if (!(await el.isVisible().catch(() => false))) continue;
      const ph = ((await el.getAttribute('placeholder').catch(() => '')) || '').toLowerCase();
      if (!/search/.test(ph)) continue;
      if (terms.some((t) => ph.includes(t))) return el;
      if (!fallbackBox && ((await el.inputValue().catch(() => '')) || '') === '') fallbackBox = el;
    }
    return fallbackBox;
  };
  for (let attempt = 1; attempt <= 3; attempt++) {
    const searchBox = await findBox();
    if (!searchBox) { log(`[bhulekh] ${kind}: search box nahi mila (attempt ${attempt})`); return null; }
    await searchBox.fill(String(wanted));
    await page.waitForTimeout(6000); // slow Bhulekh/BhuNaksha APIs: list ko load hone ka time do
    await dismissSwal(page);
    try {
      let loc;
      if (headingText) {
        const card = page.getByText(headingText, { exact: false }).first()
          .locator('xpath=ancestor::div[contains(@class,"border")][1]');
        loc = card.getByText(String(wanted), { exact: false }).first();
      } else {
        loc = page.getByText(String(wanted), { exact: false }).first();
      }
      const text = ((await loc.innerText({ timeout: 15000 }).catch(() => '')) || String(wanted)).trim().slice(0, 80);
      await loc.click({ timeout: 15000 });
      log(`[bhulekh] ${kind} scoped-click attempt${attempt} -> ${text}`);
      await page.waitForTimeout(2200);
      await dismissSwal(page);
      return text;
    } catch (e) {
      log(`[bhulekh] ${kind} scoped attempt${attempt} fail: ${e.message?.split('\n')[0]}`);
      await dismissSwal(page);
    }
  }
  return null;
}

/** Try portal-name variants: Bhulekh tehsil for Gorakhpur/Sadar is NOT named
 *  "Sadar" in the dropdown (verified in inspect screenshot: empty list).
 *  Village spacing variants (Tal Kandala/Talkandala) likewise. */
async function pickWithAliases(page, kind, wanted) {
  const variants = [wanted];
  if (kind === 'tehsil' && norm(wanted) === 'sadar') variants.push('Gorakhpur Sadar', 'Gorakhpur');
  if (kind === 'village') variants.push(String(wanted).replace(/\s+/g, ''));
  for (const v of variants) {
    await dismissSwal(page);
    const r = await pickSearchList(page, kind, v);
    if (r) return r;
  }
  return null;
}

async function discoverInputs(page) {
  return page.$$eval('input, button', (els) => els.slice(0, 40).map((el) => ({
    tag: el.tagName, type: el.getAttribute('type') || '', name: el.name || '', id: el.id || '',
    placeholder: el.getAttribute('placeholder') || '',
    text: (el.innerText || el.value || '').trim().slice(0, 60),
  })));
}

let browser;
try {
  // Prefer installed Google Chrome: this box has two Playwright versions and
  // only the older chromium build downloaded. channel:'chrome' avoids a
  // 170 MB browser download and uses the operator's real Chrome profile path.
  try {
    browser = await chromium.launch({ headless: false, channel: process.env.BHULEKH_BROWSER_CHANNEL || 'chrome' });
  } catch (e1) {
    log(`[bhulekh] chrome channel fail (${e1.message?.split('\n')[0]}), bundled chromium try karta hoon...`);
    browser = await chromium.launch({ headless: false });
  }
  // Govt portals in this system have cert/date issues (BhuNaksha gave
  // ERR_CERT_DATE_INVALID). ignoreHTTPSErrors is scoped to this fetcher
  // context only — public-record pages, no credentials are submitted.
  const ctx = await browser.newContext({ viewport: { width: 1400, height: 900 }, ignoreHTTPSErrors: true });
  const page = await ctx.newPage();
  log(`[bhulekh] opening ${portalUrl}`);
  await page.goto(portalUrl, { waitUntil: 'domcontentloaded', timeout: 120000 });
  await page.waitForTimeout(3000);

  if (inspectMode) {
    const shot = path.join(outDir, `inspect_${stamp}.png`);
    const htmlPath = path.join(outDir, `inspect_${stamp}.html`);
    await page.screenshot({ path: shot, fullPage: true });
    fs.writeFileSync(htmlPath, await page.content());
    const selects = await discoverSelects(page);
    const formStep = await gotoKhatauniForm(page);
    const shot2 = path.join(outDir, `inspect_${stamp}_khatauni.png`);
    const html2 = path.join(outDir, `inspect_${stamp}_khatauni.html`);
    await page.screenshot({ path: shot2, fullPage: true }).catch(() => {});
    fs.writeFileSync(html2, await page.content().catch(() => ''));
    const khSelects = await discoverSelects(page);
    const khInputs = await discoverInputs(page);
    // Stage 3 discovery: pick Gorakhpur in the district search-list (pre-captcha).
    const districtPick = await pickWithAliases(page, 'district', cfg.district || 'Gorakhpur');
    const shot3 = path.join(outDir, `inspect_${stamp}_district.png`);
    const html3 = path.join(outDir, `inspect_${stamp}_district.html`);
    await page.screenshot({ path: shot3, fullPage: true }).catch(() => {});
    fs.writeFileSync(html3, await page.content().catch(() => ''));
    // Stage 4/5 discovery: tehsil + village picks (still pre-captcha).
    const tehsilPick = await pickWithAliases(page, 'tehsil', cfg.tehsil || 'Sadar');
    const shot4 = path.join(outDir, `inspect_${stamp}_tehsil.png`);
    const html4 = path.join(outDir, `inspect_${stamp}_tehsil.html`);
    await page.screenshot({ path: shot4, fullPage: true }).catch(() => {});
    fs.writeFileSync(html4, await page.content().catch(() => ''));
    const villagePick = await pickWithAliases(page, 'village', cfg.village || 'Prempur');
    const shot5 = path.join(outDir, `inspect_${stamp}_village.png`);
    const html5 = path.join(outDir, `inspect_${stamp}_village.html`);
    await page.screenshot({ path: shot5, fullPage: true }).catch(() => {});
    fs.writeFileSync(html5, await page.content().catch(() => ''));
    emit({
      ok: true, mode: 'inspect',
      portal_url: portalUrl, final_url: page.url(),
      screenshot: shot.replace(/\\/g, '/'), html: htmlPath.replace(/\\/g, '/'),
      selects,
      form_step: formStep,
      khatauni_url: page.url(),
      khatauni_screenshot: shot2.replace(/\\/g, '/'), khatauni_html: html2.replace(/\\/g, '/'),
      khatauni_selects: khSelects,
      khatauni_inputs: khInputs,
      district_pick: districtPick,
      district_url: page.url(),
      district_screenshot: shot3.replace(/\\/g, '/'), district_html: html3.replace(/\\/g, '/'),
      district_selects: await discoverSelects(page),
      district_inputs: await discoverInputs(page),
      tehsil_pick: tehsilPick,
      tehsil_screenshot: shot4.replace(/\\/g, '/'), tehsil_html: html4.replace(/\\/g, '/'),
      village_pick: villagePick,
      village_url: page.url(),
      village_screenshot: shot5.replace(/\\/g, '/'), village_html: html5.replace(/\\/g, '/'),
      village_selects: await discoverSelects(page),
      village_inputs: await discoverInputs(page),
      note: 'Selectors yahan se scripts/bhulekh_selectors.json me bharo; tab tak generic label-matching chalega.',
    });
    await browser.close();
    process.exit(0);
  }

  const formStep = await gotoKhatauniForm(page);
  log(`[bhulekh] khatauni form step: ${JSON.stringify(formStep)} url=${page.url()}`);
  let dist = await pickOption(page, 'district', cfg.district, selectors.district, ['janpad', 'district', 'जनपद']);
  if (!dist) dist = await pickWithAliases(page, 'district', cfg.district);
  await page.waitForTimeout(900);
  let teh = await pickOption(page, 'tehsil', cfg.tehsil, selectors.tehsil, ['tehsil', 'तहसील']);
  if (!teh) teh = await pickWithAliases(page, 'tehsil', cfg.tehsil);
  await page.waitForTimeout(900);
  let vil = await pickOption(page, 'village', cfg.village, selectors.village, ['gaon', 'gao', 'village', 'गांव', 'ग्राम']);
  if (!vil) vil = await pickWithAliases(page, 'village', cfg.village);
  await page.waitForTimeout(900);
  if (cfg.fasli_year) {
    await pickOption(page, 'fasli', cfg.fasli_year, selectors.fasli, ['fasli', 'फसली', 'saal', 'year']);
    await page.waitForTimeout(600);
  }

  // Gata number input. Live form (2026-12-08): input has NO name/id (identified by
  // placeholder "खसरा/गाटा संख्या द्वारा खोजें...") and is readonly+disabled BY DESIGN —
  // digits must be entered via the on-screen keypad (div.tab keys 0-9/clear) in the
  // same tab panel. Direct fill() times out on the disabled input (job 4 evidence).
  let gataFilled = false;
  const gataNumberStr = String(cfg.gata_number ?? '');
  let gataEl = null;
  const gataCandidates = selectors.gata ? [selectors.gata] : [];
  gataCandidates.push(
    "input[name*='gata' i]", "input[id*='gata' i]", "input[name*='khasra' i]", "input[id*='khasra' i]",
    "input[name*='plot' i]", "input[id*='plot' i]",
    "input[placeholder*='गाटा संख्या']", "input[placeholder*='खसरा']",
  );
  for (const sel of gataCandidates) {
    const el = await page.$(sel);
    if (el && await el.isVisible()) { gataEl = el; break; }
  }
  if (!gataEl) {
    const inputs = await page.$$('input[type="text"], input:not([type])');
    for (const el of inputs) {
      const meta = await el.evaluate((n) => ((n.closest('div')?.innerText?.split('\n')[0] || '') + ' ' + (n.getAttribute('aria-label') || '') + ' ' + (n.getAttribute('placeholder') || '') + ' ' + n.name + ' ' + n.id).toLowerCase());
      if (/(gata|khasra|plot|खसरा|गाटा)/.test(meta) && await el.isVisible()) { gataEl = el; break; }
    }
  }
  if (gataEl) {
    const locked = await gataEl.evaluate((n) => !!(n.readOnly || n.disabled)).catch(() => false);
    if (locked) {
      // Keypad clicks register, but Angular updates the input model async —
      // verify the value AFTER a settle wait (probe 2026-12-08: value reads
      // "508" only ~1s after clicks; immediate check falsely fails, job 5).
      const clickDigits = async () => page.evaluate((digits) => {
        const input = [...document.querySelectorAll('input')].find((el) => (el.getAttribute('placeholder') || '').includes('गाटा संख्या'));
        if (!input) return false;
        let scope = input;
        for (let i = 0; i < 8 && scope; i++) {
          scope = scope.parentElement;
          if (scope && [...scope.querySelectorAll('.tab')].some((t) => (t.innerText || '').trim() === 'clear')) break;
        }
        if (!scope) scope = document;
        const clickTab = (label) => {
          const t = [...scope.querySelectorAll('.tab')].find((x) => (x.innerText || '').trim() === label);
          if (!t) return false;
          t.click();
          return true;
        };
        clickTab('clear');
        for (const d of digits) { if (!clickTab(d)) return false; }
        return true;
      }, gataNumberStr.split('')).catch(() => false);
      const readGataValue = async () => page.evaluate(() => {
        const input = [...document.querySelectorAll('input')].find((el) => (el.getAttribute('placeholder') || '').includes('गाटा संख्या'));
        return input ? (input.value || '') : '';
      }).catch(() => '');
      await clickDigits();
      await page.waitForTimeout(1500);
      let gataVal = await readGataValue();
      if (gataVal !== gataNumberStr) {
        log(`[bhulekh] gata keypad retry (value was "${gataVal}")`);
        await clickDigits();
        await page.waitForTimeout(1500);
        gataVal = await readGataValue();
      }
      gataFilled = (gataVal === gataNumberStr);
      log(`[bhulekh] gata keypad entry: ${gataFilled} (value "${gataVal}")`);
    } else {
      try { await gataEl.fill(gataNumberStr, { timeout: 8000 }); gataFilled = true; } catch { gataFilled = false; }
    }
  }
  log(`[bhulekh] district=${dist} tehsil=${teh} village=${vil} gataFilled=${gataFilled}`);

  // Abort loudly on hierarchy mismatch instead of fetching the wrong gaon
  // and storing it under the requested hierarchy unchecked.
  const pickOk = (picked, wanted, kind) => {
    if (!picked) return false;
    const p = norm(picked); const w = norm(wanted);
    if (p.includes(w) || w.includes(p)) return true;
    if (kind === 'tehsil' && w === 'sadar' && p.includes('gorakhpur')) return true; // admitted alias
    return p === w;
  };
  if (!gataFilled || !pickOk(dist, cfg.district, 'district') || !pickOk(teh, cfg.tehsil, 'tehsil') || !pickOk(vil, cfg.village, 'village')) {
    emit({
      ok: false, error: 'hierarchy_failed',
      message: `Hierarchy pick fail: district=${dist} tehsil=${teh} village=${vil} gataFilled=${gataFilled} (wanted ${cfg.district}/${cfg.tehsil}/${cfg.village}/Gata ${cfg.gata_number}). Pehle --inspect chalao ya manual upload use karo.`,
    });
    await browser.close();
    process.exit(1);
  }

  // Search button (click BEFORE captcha wait too — many portals show captcha next to it;
  // operator fills captcha then clicks. We click if no captcha field is visible.)
  const captchaSel = selectors.captcha || "input[name*='captcha' i], input[id*='captcha' i], input[placeholder*='captcha' i], input[placeholder*='कैप्चा']";
  const hasCaptcha = async () => {
    const el = await page.$(captchaSel);
    return !!(el && await el.isVisible());
  };
  const clickSearch = async () => {
    if (selectors.searchButton) { const b = await page.$(selectors.searchButton); if (b) { await b.click(); return true; } }
    // Gata tab needs BOTH steps in order (job 6/7 evidence):
    //  1) "खोजें" validates the gata -> unique-code line
    //     ("508 : 1854120508000012 : (0.251000 हे०)") — job 6 stopped here.
    //  2) "उद्धरण देखें" (view extract) then opens the khatauni — job 7 clicked
    //     only this, with no validation line, and the portal did nothing.
    // Scope both clicks to the gata panel (same walk-up as the keypad entry).
    const clickPanelButton = async (label) => page.evaluate((lbl) => {
      const input = [...document.querySelectorAll('input')].find((el) => (el.getAttribute('placeholder') || '').includes('गाटा संख्या'));
      if (!input) return false;
      let scope = input;
      for (let i = 0; i < 8 && scope; i++) {
        scope = scope.parentElement;
        if (scope && [...scope.querySelectorAll('button')].some((b) => (b.innerText || '').includes(lbl))) break;
      }
      if (!scope) return false;
      const btn = [...scope.querySelectorAll('button')].find((b) => (b.innerText || '').includes(lbl));
      if (!btn) return false;
      btn.click();
      return true;
    }, label).catch(() => false);
    const khojClicked = await clickPanelButton('खोजें');
    if (khojClicked) {
      log('[bhulekh] gata tab "खोजें" clicked (validate)');
      await page.waitForTimeout(3000);
      // Step 1b (proven live in in-app browser 2026-12-08): the validated line
      // ("508 : 1854120508000012 : (0.251000 हे०)") carries a RADIO. "उद्धरण देखें"
      // stays DISABLED until that radio is selected — clicking the disabled
      // button did nothing (jobs 7-8 portal_error evidence).
      const radioClicked = await page.evaluate(() => {
        const input = [...document.querySelectorAll('input')].find((el) => (el.getAttribute('placeholder') || '').includes('गाटा संख्या'));
        if (!input) return false;
        let scope = input;
        for (let i = 0; i < 8 && scope; i++) {
          scope = scope.parentElement;
          if (scope && [...scope.querySelectorAll('.tab')].some((t) => (t.innerText || '').trim() === 'clear')) break;
        }
        if (!scope) return false;
        const radio = scope.querySelector('input[type="radio"]');
        if (!radio) return false;
        radio.click();
        return radio.checked === true;
      }).catch(() => false);
      log(`[bhulekh] gata radio select: ${radioClicked}`);
      await page.waitForTimeout(1500);
      const uddharanClicked = await clickPanelButton('उद्धरण');
      if (uddharanClicked) { log('[bhulekh] gata tab "उद्धरण देखें" clicked (extract)'); return true; }
    }
    const btns = await page.$$('button, input[type="submit"], a.btn');
    for (const b of btns) {
      const t = (await b.innerText().catch(() => '') || await b.getAttribute('value').catch(() => '') || '');
      if (/(खोज|search|देख|get|submit)/i.test(t) && await b.isVisible()) { await b.click(); return true; }
    }
    return false;
  };
  if (!(await hasCaptcha())) await clickSearch();

  // Operator captcha window: poll for result (gata text + khata hint) up to 180s.
  // NEVER auto-click Search while the operator types (partial-code submits);
  // the operator fills the captcha AND presses Search themselves.
  const gataNeedle = String(cfg.gata_number ?? '');
  const deadline = Date.now() + 180000;
  let resultFound = false;
  let sawCaptcha = false;
  let captchaLogged = false;
  while (Date.now() < deadline) {
    const bodyText = await page.evaluate(() => document.body?.innerText || '').catch(() => '');
    // Real khatauni-page markers only. Tab labels + the keypad echo line
    // ("508 : 1854120508000012 : (0.251000 हे०)") must NOT count as a result —
    // that false positive made job 6 "succeed" on an empty khata tab.
    if (/(खातेदार का विवरण|भूमि का विवरण)/.test(bodyText)) { resultFound = true; break; }
    if (await hasCaptcha()) {
      sawCaptcha = true;
      if (!captchaLogged) {
        log('[bhulekh] CAPTCHA visible — browser me captcha bhar kar Search dabao (agent khud nahi bharega, auto-click bhi nahi karega)...');
        captchaLogged = true;
      }
    }
    await page.waitForTimeout(3000);
  }

  const shot = path.join(outDir, `job${cfg.job_id ?? 'x'}_${stamp}.png`);
  const htmlPath = path.join(outDir, `job${cfg.job_id ?? 'x'}_${stamp}.html`);
  await page.screenshot({ path: shot, fullPage: true }).catch(() => {});
  const html = await page.content().catch(() => '');
  fs.writeFileSync(htmlPath, html);

  if (!resultFound) {
    emit({
      ok: false, error: sawCaptcha ? 'awaiting_captcha' : 'portal_error',
      message: sawCaptcha
        ? `Captcha aaya tha lekin 180s me result nahi mila — captcha bhar kar Search dabana tha. Screenshot+HTML save: ${htmlPath}`
        : `Result 180s me nahi mila aur captcha bhi nahi dikha (portal/API issue ho sakta hai). Screenshot+HTML save: ${htmlPath}`,
      evidence_path: htmlPath.replace(/\\/g, '/'),
    });
    await browser.close();
    process.exit(sawCaptcha ? 2 : 1);
  }

  const tables = await page.$$eval('table', (tbls) => tbls.map((t) =>
    Array.from(t.rows).map((r) => Array.from(r.cells).map((c) => (c.innerText || '').trim())),
  ));
  const bodyText = await page.evaluate(() => document.body?.innerText || '');
  const lines = bodyText.split(/\r?\n/).map((s) => s.trim()).filter(Boolean).slice(0, 400);

  // Header-aware owner extraction (generic; admin verifies/edits in desk afterwards).
  const owners = [];
  let khataNumber = null; let totalAcres = null; let lagan = null; let rakbaUnconfirmed = null;
  const num = (s) => { const m = String(s).match(/(\d+(?:\.\d+)?)/); return m ? parseFloat(m[1]) : null; };
  for (const table of tables) {
    if (!table.length) continue;
    const head = table[0].map((c) => c.toLowerCase());
    const ci = {
      khata: head.findIndex((h) => /खाता|khata/.test(h)),
      owner: head.findIndex((h) => /खातेदार|कृषक|farmer|owner|name|नाम/.test(h)),
      father: head.findIndex((h) => /पिता|father/.test(h)),
      share: head.findIndex((h) => /हिस्सा|share/.test(h)),
      rakba: head.findIndex((h) => /रकबा|क्षेत्र|area|rakba/.test(h)),
    };
    if (ci.owner < 0) continue;
    for (const row of table.slice(1)) {
      const name = (row[ci.owner] || '').trim();
      if (!name) continue;
      owners.push({
        name,
        father: ci.father >= 0 ? (row[ci.father] || '').trim() : '',
        share: ci.share >= 0 ? (row[ci.share] || '').trim() : '',
      });
      if (khataNumber === null && ci.khata >= 0) khataNumber = (row[ci.khata] || '').trim() || null;
      if (totalAcres === null && ci.rakba >= 0 && rakbaUnconfirmed === null) {
        const cell = String(row[ci.rakba] || '');
        const unitKnown = /(हेक्टेयर|hectare|hect)/i.test(head[ci.rakba] || '') || /(हेक्टेयर|hectare|hect)/i.test(cell);
        const ha = num(cell);
        if (ha !== null && unitKnown) {
          totalAcres = Math.round(ha * 2.47105 * 10000) / 10000;
        } else if (cell.trim() !== '') {
          // Unknown unit: keep raw for admin confirmation, never guess-convert.
          rakbaUnconfirmed = cell.trim();
        }
      }
    }
  }
  if (khataNumber === null) {
    const m = bodyText.match(/(?:खाता\s*(?:संख्या|नंबर|no\.?)?\s*[:\-]?\s*)(\d{1,6})/i);
    if (m) khataNumber = m[1];
  }
  if (totalAcres === null) {
    const m = bodyText.match(/(\d+(?:\.\d+)?)\s*(?:हेक्टेयर|hectare|hect)/i);
    if (m) totalAcres = Math.round(parseFloat(m[1]) * 2.47105 * 10000) / 10000;
  }
  const lm = bodyText.match(/(?:लगान|lagan)\s*[:\-]?\s*([\d.]+)/i);
  if (lm) lagan = lm[1];

  const noRecordRow = owners.length === 1 && /कोई रिकॉर्ड उपलब्ध नहीं/.test(owners[0].name || '');
  if (noRecordRow) {
    emit({
      ok: false, error: 'no_record',
      message: `Portal ne Gata ${cfg.gata_number} ke liye "कोई रिकॉर्ड उपलब्ध नहीं है" dikhaya — khatauni nahi khuli (fasli/uddharan step check karo, ya manual upload karo). HTML: ${htmlPath}`,
      evidence_path: htmlPath.replace(/\\/g, '/'),
    });
    await browser.close();
    process.exit(1);
  }
  if (owners.length === 0 && !khataNumber && totalAcres === null) {
    emit({
      ok: false, error: 'no_rows',
      message: 'Khatauni page mila lekin koi kisan/khata/rakba extract nahi hua (table format badla ho sakta hai) — manual upload se daalo ya --inspect se result page dekho.',
      evidence_path: htmlPath.replace(/\\/g, '/'),
    });
    await browser.close();
    process.exit(1);
  }

  const jsonPath = htmlPath.replace(/\.html$/, '.json');
  const resultObj = {
    ok: true,
    evidence_path: htmlPath.replace(/\\/g, '/'),
    output_json_path: jsonPath.replace(/\\/g, '/'),
    parsed: {
      khata_number: khataNumber,
      total_area_acres: totalAcres,
      lagan,
      owners,
      raw: {
        tables, lines,
        screenshot: shot.replace(/\\/g, '/'),
        picked: { district: dist, tehsil: teh, village: vil, gataFilled },
        rakba_unconfirmed: rakbaUnconfirmed,
        unit_note: rakbaUnconfirmed ? 'Rakba unit portal par confirm nahi hua — raw value rakba_unconfirmed me hai, desk par verify karke total bharo.' : null,
      },
    },
  };
  fs.writeFileSync(jsonPath, JSON.stringify(resultObj, null, 2));
  emit(resultObj);
  await browser.close();
  process.exit(0);
} catch (e) {
  log('[bhulekh] fatal:', e?.message);
  emit({ ok: false, error: 'portal_error', message: `Portal/worker error: ${e?.message || e}. Pehle --inspect chalao.` });
  if (browser) await browser.close().catch(() => {});
  process.exit(1);
}
