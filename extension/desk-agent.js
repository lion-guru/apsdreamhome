// APS Desk Agent — browser-side click automation for APS admin pages.
// Injected with chrome.scripting.executeScript(); every exported function is
// SELF-CONTAINED (serialized — cannot reference module scope at runtime).
//
// HONEST CONTRACT:
//  - Operates only on the APS page currently open in the operator's browser.
//  - It is NOT an SMS/call sender and has no access to the phone's SIM.
//  - Destructive actions (delete/remove/destroy/purge/drop) are hard-blocked.
//  - Bounded: <= 50 clicks, >= 500 ms spacing, always stoppable.

/** Assign stable ids to visible actionable elements and return them. */
export function scanPageActions() {
  const destructive = /delete|remove|destroy|purge|drop|trash|hard[- ]?delete|remove-all/i;
  const nodes = document.querySelectorAll(
    'button, a[href], input[type="button"], input[type="submit"], [role="button"]'
  );
  const actions = [];
  let n = 0;
  for (const el of nodes) {
    const rect = el.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) continue;
    const style = window.getComputedStyle(el);
    if (style.visibility === 'hidden' || style.display === 'none') continue;
    let text = (el.innerText || el.value || el.getAttribute('aria-label') || el.title || '')
      .trim().replace(/\s+/g, ' ').slice(0, 70);
    if (!text) continue;
    el.setAttribute('data-aps-desk-id', String(n));
    actions.push({
      id: n,
      tag: el.tagName.toLowerCase(),
      text: text,
      selector: '[data-aps-desk-id="' + n + '"]',
      destructive: destructive.test(text),
      url: el.tagName.toLowerCase() === 'a' ? (el.getAttribute('href') || '') : '',
    });
    n++;
  }
  return { page: window.location.href, title: document.title, total: actions.length, actions: actions };
}

/** Run a bounded, stoppable click loop. Returns a summary — never throws. */
export function runPageClicks(opts) {
  try {
    const max = 50;
    const minDelay = 500;
    const ids = Array.isArray(opts && opts.ids) ? opts.ids.map(Number) : [];
    const count = Math.min(max, Math.max(1, Number(opts && opts.count) || 1));
    const delay = Math.max(minDelay, Number(opts && opts.delayMs) || minDelay);
    if (!ids.length) return { ok: false, error: 'Koi target nahi chuna gaya' };

    // Safety: refuse if any selected target looks destructive.
    const blocked = [];
    for (const id of ids) {
      const el = document.querySelector('[data-aps-desk-id="' + id + '"]');
      if (!el) continue;
      const text = (el.innerText || el.value || el.getAttribute('aria-label') || '').trim();
      if (/delete|remove|destroy|purge|drop|trash|hard[- ]?delete|remove-all/i.test(text)) {
        blocked.push(text.slice(0, 40));
      }
    }
    if (blocked.length) {
      return { ok: false, error: 'Destructive button block hai: ' + blocked.join(', ') };
    }

    window.__apsDeskStop = false;
    let clicked = 0;
    let missing = 0;
    let i = 0;
    return new Promise(function (resolve) {
      function step() {
        if (window.__apsDeskStop) {
          return resolve({ ok: true, stopped: true, clicked: clicked, missing: missing, total: count });
        }
        if (i >= count) {
          return resolve({ ok: true, stopped: false, clicked: clicked, missing: missing, total: count });
        }
        const id = ids[i % ids.length];
        const el = document.querySelector('[data-aps-desk-id="' + id + '"]');
        if (el) {
          try { el.click(); clicked++; } catch (e) { missing++; }
        } else {
          missing++; // page navigated / DOM replaced
        }
        i++;
        window.setTimeout(step, delay);
      }
      step();
    });
  } catch (e) {
    return { ok: false, error: String(e && e.message ? e.message : e) };
  }
}

/** Flip the shared stop flag on the page. */
export function stopPageClicks() {
  window.__apsDeskStop = true;
  return { ok: true };
}
