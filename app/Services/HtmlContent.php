<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlContent
{
    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p' => [],
        'br' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'ol' => [],
        'ul' => [],
        'li' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'blockquote' => [],
        'pre' => [],
        'code' => [],
        'span' => [],
        'div' => [],
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    /**
     * @var list<string>
     */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'form', 'input', 'button', 'textarea', 'svg'];

    public function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        if (! $this->looksLikeHtml($html)) {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="uc-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('uc-root');
        if (! $root instanceof DOMElement) {
            return e(strip_tags($html));
        }

        $this->cleanNode($root);

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim($clean);
    }

    public function isBlank(?string $html): bool
    {
        return $this->plain($html) === '';
    }

    public function plain(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public function render(?string $body): string
    {
        $body = (string) $body;

        if ($body === '') {
            return '';
        }

        if (! $this->looksLikeHtml($body)) {
            return nl2br(e($body), false);
        }

        return $this->sanitize($body);
    }

    public function looksLikeHtml(string $value): bool
    {
        return (bool) preg_match('/<[a-z][\s\S]*>/i', $value);
    }

    private function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED)) {
                $this->unwrap($child);

                continue;
            }

            $this->cleanAttributes($child, self::ALLOWED[$tag]);
            $this->cleanNode($child);
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function cleanAttributes(DOMElement $element, array $allowed): void
    {
        $names = [];
        foreach ($element->attributes ?? [] as $attribute) {
            $names[] = $attribute->name;
        }

        foreach ($names as $name) {
            $lower = strtolower($name);
            if (! in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);

                continue;
            }

            if ($lower === 'href' && ! $this->safeHref($element->getAttribute($name))) {
                $element->removeAttribute($name);
            }

            if ($lower === 'target' && $element->getAttribute($name) !== '_blank') {
                $element->removeAttribute($name);
            }
        }

        if (strtolower($element->tagName) === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
        $this->cleanNode($parent);
    }

    private function safeHref(string $href): bool
    {
        $href = trim($href);

        if ($href === '' || str_starts_with($href, '#')) {
            return $href !== '';
        }

        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return true;
        }

        return (bool) preg_match('/^(https?:|mailto:)/i', $href);
    }
}
