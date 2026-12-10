<?php

class RichText
{
    private const TAGS = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'blockquote', 'pre', 'code',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'table', 'caption', 'thead', 'tbody', 'tfoot',
        'tr', 'th', 'td', 'a', 'img', 'figure', 'figcaption', 'div', 'span',
    ];
    private const OMIT = ['script', 'style', 'template', 'iframe', 'object', 'svg', 'math', 'noscript'];

    public static function sanitize(string $html): string
    {
        if ($html === '') {
            return '';
        }
        $document = new DOMDocument();
        $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);

        return $body === null ? '' : self::children($body);
    }

    private static function children(DOMNode $parent): string
    {
        $html = '';
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMText) {
                $html .= e($child->data);
            } elseif ($child instanceof DOMElement && !in_array($child->tagName, self::OMIT, true)) {
                $html .= self::element($child);
            }
        }
        return $html;
    }

    private static function element(DOMElement $element): string
    {
        $tag = $element->tagName;
        if (!in_array($tag, self::TAGS, true)) {
            return self::children($element);
        }

        $attributes = '';
        $urlAttribute = match ($tag) {
            'a' => 'href',
            'img' => 'src',
            default => null,
        };
        if ($urlAttribute !== null) {
            $url = trim($element->getAttribute($urlAttribute));
            $normalized = seo_absolute_url($url);
            if ($tag === 'a' && (str_starts_with($url, '#') || preg_match('/^(mailto|tel):[^\x00-\x20\x7f]+$/iD', $url))) {
                $normalized = $url;
            }
            if ($normalized !== null) {
                $attributes .= ' ' . $urlAttribute . '="' . e($normalized) . '"';
            } elseif ($tag === 'img') {
                return '';
            }
        }
        foreach (['alt', 'title'] as $attribute) {
            if ($element->hasAttribute($attribute)) {
                $attributes .= ' ' . $attribute . '="' . e($element->getAttribute($attribute)) . '"';
            }
        }
        foreach (['width', 'height', 'rowspan', 'colspan'] as $attribute) {
            $value = $element->getAttribute($attribute);
            if (ctype_digit($value)) {
                $attributes .= ' ' . $attribute . '="' . (int) $value . '"';
            }
        }
        if (in_array($tag, ['br', 'hr', 'img'], true)) {
            return '<' . $tag . $attributes . '>';
        }
        return '<' . $tag . $attributes . '>' . self::children($element) . '</' . $tag . '>';
    }
}
