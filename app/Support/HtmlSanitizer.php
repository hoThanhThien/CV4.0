<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict DOM-based HTML sanitizer for stored rich content rendered in Blade views.
 */
class HtmlSanitizer
{
    /**
     * Container elements removed completely along with their subtree.
     */
    private const DROP_WITH_CHILDREN = [
        'script',
        'style',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'option',
        'meta',
        'link',
        'base',
        'title',
        'head',
        'noscript',
    ];

    /**
     * Allowed structural and formatting tags for articles.
     */
    private const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'br', 'hr',
        'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'kbd', 'sub', 'sup',
        'code', 'pre', 'blockquote',
        'a',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'span', 'div', 'figure', 'figcaption', 'img',
    ];

    /**
     * Global safe attributes allowed on permitted tags.
     */
    private const GLOBAL_ATTRS = ['class', 'id', 'title', 'dir', 'lang', 'role', 'aria-label'];

    /**
     * Per-tag additional safe attributes.
     */
    private const TAG_ATTRS = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start', 'type'],
    ];

    public static function clean(?string $html): string
    {
        $raw = str_replace("\0", '', (string) $html);
        if (trim($raw) === '') {
            return '';
        }

        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__html_sanitizer_root__">'
                . $raw
                . '</div></body></html>';

            $dom->loadHTML($wrapped, LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
            $root = $dom->getElementById('__html_sanitizer_root__');
            if (!$root) {
                return e($raw);
            }

            self::sanitizeChildren($root);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return trim($output);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);

                if (in_array($tag, self::DROP_WITH_CHILDREN, true)) {
                    $parent->removeChild($node);
                    continue;
                }

                // Clean subtree before potential unwrapping
                self::sanitizeChildren($node);

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                    continue;
                }

                self::sanitizeAttributes($node, $tag);
            } elseif ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAG_ATTRS[$tag] ?? []);

        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $name = strtolower($attr->name);
            if (str_starts_with($name, 'on') || !in_array($name, $allowed, true)) {
                $toRemove[] = $attr->name;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a') {
            self::sanitizeAnchor($element);
        } elseif ($tag === 'img') {
            self::sanitizeImage($element);
        }
    }

    private static function sanitizeAnchor(DOMElement $element): void
    {
        if ($element->hasAttribute('href')) {
            $href = trim($element->getAttribute('href'));
            if (!self::isSafeHref($href)) {
                $element->setAttribute('href', '#');
            }
        }

        if (strtolower(trim($element->getAttribute('target'))) === '_blank') {
            $existingRel = preg_split('/\s+/', trim($element->getAttribute('rel'))) ?: [];
            $relTokens = array_unique(array_filter(array_merge($existingRel, ['noopener', 'noreferrer'])));
            $element->setAttribute('rel', implode(' ', $relTokens));
        } elseif ($element->hasAttribute('target')) {
            $target = strtolower(trim($element->getAttribute('target')));
            if (!in_array($target, ['_self', '_blank', '_parent', '_top'], true)) {
                $element->removeAttribute('target');
            }
        }
    }

    private static function sanitizeImage(DOMElement $element): void
    {
        if (!$element->hasAttribute('src')) {
            return;
        }

        $src = trim($element->getAttribute('src'));
        if (!self::isSafeImageSrc($src)) {
            $element->removeAttribute('src');
        }
    }

    private static function isSafeHref(string $url): bool
    {
        $normalized = self::normalizeUriForSchemeCheck($url);
        if ($normalized === '') {
            return true;
        }

        if (str_starts_with($normalized, '#') || str_starts_with($normalized, '?')) {
            return true;
        }

        if (str_starts_with($normalized, '/') && !str_starts_with($normalized, '//')) {
            return true;
        }

        if (preg_match('/^(https?|mailto|tel):/i', $normalized)) {
            return true;
        }

        // Relative path without any scheme delimiter before slash/query/fragment
        return !preg_match('/^[a-z0-9+.\-]+:/i', $normalized);
    }

    private static function isSafeImageSrc(string $url): bool
    {
        $normalized = self::normalizeUriForSchemeCheck($url);
        if ($normalized === '') {
            return false;
        }

        if (str_starts_with($normalized, '/') && !str_starts_with($normalized, '//')) {
            return true;
        }

        if (preg_match('/^https?:\/\//i', $normalized)) {
            return true;
        }

        if (preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,[a-z0-9+\/=]+$/i', $normalized)) {
            return true;
        }

        return false;
    }

    private static function normalizeUriForSchemeCheck(string $url): string
    {
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = preg_replace('/[\x00-\x20\x7f]+/u', '', $decoded) ?? '';

        return trim($cleaned);
    }
}
