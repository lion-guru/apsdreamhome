/**
 * APS Dream Home — public lead form embed loader.
 *
 * Usage (admin CRM Forms > Embed Code > JavaScript Embed):
 *   <script src="https://your-domain/assets/js/lead-form-embed.js" data-form-id="1"></script>
 *
 * Replaces the script tag with an iframe pointing at the standalone
 * public form (/form/{id}). The form itself handles submission
 * (honeypot + throttle server-side); this loader only mounts it.
 * Optional attributes: data-width (default 100%), data-height (default 560).
 */
(function () {
    'use strict';

    var script = document.currentScript;
    if (!script) {
        var scripts = document.querySelectorAll('script[data-form-id][src*="lead-form-embed.js"]');
        script = scripts.length ? scripts[scripts.length - 1] : null;
    }
    if (!script || script.dataset.apsEmbedMounted === '1') {
        return;
    }
    script.dataset.apsEmbedMounted = '1';

    var formId = script.getAttribute('data-form-id');
    if (!formId) {
        return;
    }

    // Base URL = everything before /assets/js/lead-form-embed.js in our own src.
    var src = script.src || '';
    var marker = '/assets/js/lead-form-embed.js';
    var base = src.indexOf(marker) !== -1 ? src.slice(0, src.indexOf(marker)) : '';

    var iframe = document.createElement('iframe');
    iframe.src = base + '/form/' + encodeURIComponent(formId);
    iframe.width = script.getAttribute('data-width') || '100%';
    iframe.height = script.getAttribute('data-height') || '560';
    iframe.style.border = '0';
    iframe.style.width = '100%';
    iframe.title = 'APS Dream Home enquiry form';
    iframe.loading = 'lazy';

    if (script.parentNode) {
        script.parentNode.insertBefore(iframe, script.nextSibling);
    } else {
        document.body.appendChild(iframe);
    }
})();
