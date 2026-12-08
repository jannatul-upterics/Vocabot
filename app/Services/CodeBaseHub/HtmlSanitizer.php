<?php

namespace App\Services\CodeBaseHub;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Explicitly permitted HTML tags for rich content fields.
     *
     * @var list<string>
     */
    protected const ALLOWED_TAGS = [
        'span',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        'p',
        'ul',
        'ol',
        'li',
        'a',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'blockquote',
        'code',
        'pre',
    ];

    /**
     * Explicitly permitted attributes per tag.
     *
     * @var array<string, list<string>>
     */
    protected const ALLOWED_ATTRIBUTES = [
        '*' => ['class'],
        'a' => ['class', 'href', 'target', 'rel'],
    ];

    /**
     * Sanitize untrusted rich HTML while preserving safe formatting tags.
     */
    public function sanitizeHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        if (! str_contains($html, '<')) {
            return e($html);
        }

        $previousUseErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="cbh-sanitize-root">'.$html.'</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        $root = $dom->getElementById('cbh-sanitize-root');
        if (! $root instanceof DOMElement) {
            return e($html);
        }

        $this->sanitizeNodeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Sanitize custom CSS by stripping HTML/script breakouts and dangerous CSS directives.
     */
    public function sanitizeCss(?string $css): string
    {
        if ($css === null || trim($css) === '') {
            return '';
        }

        $cleaned = preg_replace('/<\s*\/?\s*(style|script|iframe|object|embed|svg)[^>]*>/i', '', $css) ?? '';
        $cleaned = preg_replace('/expression\s*\([^)]*\)/i', '', $cleaned) ?? '';
        $cleaned = preg_replace('/@import\b[^;]*;?/i', '', $cleaned) ?? '';
        $cleaned = preg_replace('/javascript\s*:/i', '', $cleaned) ?? '';
        $cleaned = preg_replace('/behavior\s*:[^;]*;?/i', '', $cleaned) ?? '';
        $cleaned = preg_replace('/-moz-binding\s*:[^;]*;?/i', '', $cleaned) ?? '';

        return trim($cleaned);
    }

    /**
     * Sanitize a URL for safe anchor/image rendering.
     */
    public function sanitizeUrl(?string $url, string $fallback = '#'): string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return $fallback;
        }

        if (str_starts_with($trimmed, '#') || (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//'))) {
            return $trimmed;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return $trimmed;
        }

        return $fallback;
    }

    /**
     * Recursively sanitize DOM child nodes.
     */
    protected function sanitizeNodeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form', 'input', 'textarea', 'select'], true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeNodeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
        }
    }

    /**
     * Strip disallowed attributes and unsafe attribute values from an element.
     */
    protected function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? self::ALLOWED_ATTRIBUTES['*'];
        $toRemove = [];

        foreach ($element->attributes as $attribute) {
            $attrName = strtolower($attribute->nodeName);
            if (! in_array($attrName, $allowed, true)) {
                $toRemove[] = $attribute->nodeName;

                continue;
            }

            if ($attrName === 'href') {
                $safeHref = $this->sanitizeUrl($attribute->nodeValue, '');
                if ($safeHref === '') {
                    $toRemove[] = $attribute->nodeName;
                } else {
                    $element->setAttribute('href', $safeHref);
                }
            }

            if ($attrName === 'class') {
                $safeClass = preg_replace('/[^A-Za-z0-9_\-\s]/', '', (string) $attribute->nodeValue) ?? '';
                $element->setAttribute('class', trim($safeClass));
            }

            if ($attrName === 'target' && ! in_array($attribute->nodeValue, ['_blank', '_self'], true)) {
                $toRemove[] = $attribute->nodeName;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank' && ! $element->hasAttribute('rel')) {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }
}
