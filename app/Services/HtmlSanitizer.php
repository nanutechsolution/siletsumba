<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Sanitasi HTML berbasis allowlist (DOMDocument).
 *
 * Dipakai untuk semua konten artikel & halaman statis, baik input manual
 * maupun hasil AI Newsroom, sebelum disimpan ke database.
 */
class HtmlSanitizer
{
    /**
     * Tag yang dipertahankan (format Quill editor + artikel).
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins',
        'sub', 'sup', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'figure', 'figcaption',
        'a', 'img', 'span', 'div', 'hr',
    ];

    /**
     * Tag berbahaya / tidak relevan: dibuang beserta seluruh isinya.
     */
    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed',
        'applet', 'svg', 'math', 'template', 'noscript', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'optgroup', 'link', 'meta',
        'base', 'title', 'head', 'canvas', 'audio', 'video', 'source', 'track',
        'map', 'area',
    ];

    /**
     * Atribut yang diizinkan per tag.
     */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'class'],
        '*' => ['class'],
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        // Buang byte NUL yang dapat mengganggu parser.
        $html = str_replace("\0", '', $html);
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
            . '<body><div id="__sanitize_root">' . $html . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $root = $xpath->query('//div[@id="__sanitize_root"]')->item(0);

        if (! $root instanceof DOMNode) {
            return '';
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $child = $parent->firstChild;

        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child->nodeType === XML_TEXT_NODE) {
                // Teks biasa: dipertahankan apa adanya (akan di-escape saat serialisasi).
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                /** @var DOMElement $child */
                $tag = strtolower($child->nodeName);

                if (in_array($tag, self::DROP_TAGS, true)) {
                    $parent->removeChild($child);
                } elseif (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Tag tidak dikenal: lepas pembungkusnya, pertahankan isi yang aman.
                    $this->sanitizeChildren($child);
                    while ($child->firstChild !== null) {
                        $parent->insertBefore($child->firstChild, $child);
                    }
                    $parent->removeChild($child);
                } else {
                    $this->sanitizeChildren($child);
                    $this->cleanAttributes($child, $tag);
                }
            } elseif (in_array($child->nodeType, [XML_COMMENT_NODE, XML_PI_NODE, XML_CDATA_SECTION_NODE], true)) {
                $parent->removeChild($child);
            }

            $child = $next;
        }
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_unique(array_merge(
            self::ALLOWED_ATTRS[$tag] ?? [],
            self::ALLOWED_ATTRS['*']
        ));

        // Salin daftar atribut ke array karena removeAttribute mengubah live collection.
        $attributes = [];
        foreach ($element->attributes as $attribute) {
            $attributes[] = $attribute->nodeName;
        }

        foreach ($attributes as $attributeName) {
            $name = strtolower($attributeName);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attributeName);
                continue;
            }

            $value = $element->getAttribute($attributeName);

            switch ($name) {
                case 'href':
                    $safe = $this->safeUrl($value);
                    if ($safe === null) {
                        $element->removeAttribute($attributeName);
                    } else {
                        $element->setAttribute('href', $safe);
                    }
                    break;

                case 'src':
                    $safe = $this->safeUrl($value, true);
                    if ($safe === null) {
                        $element->removeAttribute($attributeName);
                    } else {
                        $element->setAttribute('src', $safe);
                    }
                    break;

                case 'target':
                    if (! in_array($value, ['_blank', '_self'], true)) {
                        $element->removeAttribute($attributeName);
                    }
                    break;

                case 'rel':
                    // Dinormalisasi di bawah untuk tag <a>.
                    break;

                case 'class':
                    $safeClasses = $this->safeClasses($value);
                    if ($safeClasses === []) {
                        $element->removeAttribute($attributeName);
                    } else {
                        $element->setAttribute('class', implode(' ', $safeClasses));
                    }
                    break;

                case 'width':
                case 'height':
                    if (! preg_match('/^\d{1,4}(?:px|%)?$/', trim($value))) {
                        $element->removeAttribute($attributeName);
                    } else {
                        $element->setAttribute($name, trim($value));
                    }
                    break;

                case 'loading':
                    if (! in_array($value, ['lazy', 'eager'], true)) {
                        $element->removeAttribute($attributeName);
                    }
                    break;

                default:
                    // alt, title: teks biasa, aman karena diserialisasi DOM.
                    break;
            }
        }

        if ($tag === 'a') {
            if ($element->getAttribute('target') === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            } else {
                $element->removeAttribute('rel');
            }
        }

        if ($tag === 'img' && $element->getAttribute('src') === '') {
            $element->parentNode?->removeChild($element);
        }
    }

    /**
     * @return array<int, string>
     */
    private function safeClasses(string $value): array
    {
        $tokens = preg_split('/\s+/', trim($value)) ?: [];
        $allowed = [];

        foreach ($tokens as $token) {
            if (preg_match('/^ql-(?:align-(?:left|center|right|justify)|indent-[1-8]|size-(?:small|large|huge)|direction-rtl|syntax|font-[a-z0-9-]+)$/', $token)) {
                $allowed[] = $token;
            }
        }

        return array_values(array_unique($allowed));
    }

    /**
     * Validasi URL: hanya http/https/mailto/tel, URL relatif, atau data image raster untuk <img>.
     */
    private function safeUrl(string $url, bool $allowDataImage = false): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($url === '') {
            return null;
        }

        // Normalisasi untuk pemeriksaan skema (buang spasi & karakter kontrol).
        $normalized = preg_replace('/[\x00-\x20\x7F]+/u', '', $url) ?? '';

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $normalized, $matches)) {
            $scheme = strtolower($matches[1]);

            if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                return $url;
            }

            if ($allowDataImage && preg_match('#^data:image/(?:png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$#i', $url)) {
                return $url;
            }

            return null;
        }

        // Protocol-relative URL ditolak agar tidak membingungkan validasi skema.
        if (str_starts_with($url, '//')) {
            return null;
        }

        // URL relatif (path, anchor, query, dsb).
        if (preg_match('/^[a-z0-9\-._~!$&\'()*+,;=:@\/?#%]+$/i', $url)) {
            return $url;
        }

        return null;
    }
}
