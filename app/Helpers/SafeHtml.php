<?php
namespace App\Helpers;

/**
 * SafeHtml - allowlist HTML sanitizer for rich text that is stored in the DB
 * and rendered into a page.
 *
 * Trust boundary: blog_posts.content is authored as HTML (admin textarea in
 * /admin/blog), but the mobile API also lets ANY logged-in user submit content
 * (stored as 'draft', later published by a manager). The value is therefore
 * untrusted and must never be echoed raw. This sanitizer keeps only known-safe
 * tags/attributes, drops active content (<script>, <style>, <iframe>, SVG...),
 * strips event handlers (on*) and rejects javascript:/data: URLs.
 *
 * Usage: echo \App\Helpers\SafeHtml::sanitize($untrustedHtml);
 */
class SafeHtml
{
    /** Tags that may be kept. Everything else is either unwrapped or dropped. */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's',
        'blockquote', 'a', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    /** Tags removed together with their whole subtree (active/embedded content). */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form',
        'input', 'textarea', 'select', 'option', 'button', 'svg', 'math',
        'link', 'meta', 'base', 'title', 'noscript', 'template', 'frame',
        'frameset', 'param', 'source', 'track',
    ];

    /** Per-tag attribute allowlist (anything not listed is stripped). */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title'],
        'th' => ['scope'],
        'td' => ['colspan', 'rowspan'],
    ];

    public static function sanitize(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        // Wrapper div gives a single root; the XML encoding hint keeps UTF-8
        // intact (DOMDocument otherwise assumes ISO-8859-1 for loadHTML).
        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="safehtml-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->documentElement;
        if (!$loaded || !$root instanceof \DOMElement) {
            // Fail closed: never emit raw HTML if parsing failed.
            return nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out;
    }

    /** Recursively sanitize every child of $parent in place. */
    private static function cleanNode(\DOMNode $parent): void
    {
        // Snapshot children: the tree is mutated while we iterate.
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMText) {
                continue; // text is escaped on serialization
            }
            if (!$child instanceof \DOMElement) {
                $parent->removeChild($child); // comments, PIs, CDATA
                continue;
            }

            $tag = strtolower($child->tagName);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $parent->removeChild($child);
                    continue;
                }
                // Unknown but harmless tag: sanitize its subtree, then unwrap
                // so the inner (already cleaned) content is preserved as text.
                self::cleanNode($child);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            self::cleanAttributes($child);
            self::cleanNode($child);
        }
    }

    private static function cleanAttributes(\DOMElement $el): void
    {
        $tag = strtolower($el->tagName);
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];

        $names = [];
        foreach ($el->attributes as $attr) {
            /** @var \DOMAttr $attr */
            $names[] = $attr->nodeName;
        }
        foreach ($names as $name) {
            $lower = strtolower($name);
            // Drops on* handlers, style, srcset, xlink:href, formaction, etc.
            if (!in_array($lower, $allowed, true)) {
                $el->removeAttribute($name);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $href = trim($el->getAttribute('href'));
            if (!self::isSafeUrl($href)) {
                $el->removeAttribute('href');
            }
        }
    }

    /** True for http(s), mailto, tel and relative/fragment links; blocks javascript:, data:, vbscript: ... */
    private static function isSafeUrl(string $url): bool
    {
        // Strip control chars/whitespace attackers use to hide the scheme (e.g. "java\tscript:").
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
        if ($normalized === '') {
            return false;
        }
        if (str_starts_with($normalized, 'http://')
            || str_starts_with($normalized, 'https://')
            || str_starts_with($normalized, 'mailto:')
            || str_starts_with($normalized, 'tel:')) {
            return true;
        }
        // Any other explicit scheme (javascript:, data:, vbscript:, file:) is rejected.
        if (preg_match('/^[a-z][a-z0-9+.\-]*:/', $normalized)) {
            return false;
        }
        // Relative path or #fragment.
        return true;
    }
}
