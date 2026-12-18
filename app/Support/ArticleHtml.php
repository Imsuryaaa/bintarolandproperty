<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Membersihkan HTML dari editor artikel (Trix) sebelum disimpan.
 *
 * - Hanya tag & atribut dalam daftar yang dipertahankan; tag lain dibuka (isinya tetap).
 * - <div> dari Trix diubah menjadi <p>.
 * - Link eksternal diberi rel="noopener", link http(s)/mailto/tel/relatif saja yang diizinkan.
 */
class ArticleHtml
{
    private const ALLOWED = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'del' => [], 's' => [],
        'a' => ['href'],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'pre' => [], 'code' => [], 'hr' => [],
        'figure' => [], 'figcaption' => [],
        'img' => ['src', 'alt', 'width', 'height'],
    ];

    /** Tag yang dihapus beserta seluruh isinya. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        self::walk($body, $doc);

        $out = '';
        foreach (iterator_to_array($body->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        // Paragraf kosong dari Enter berulang di editor
        $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);

        return trim($out);
    }

    private static function walk(DOMNode $node, DOMDocument $doc): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                }
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            // Caption bawaan Trix berisi nama & ukuran file; hanya caption yang diketik admin dipertahankan
            if ($tag === 'figcaption'
                && str_contains($child->getAttribute('class'), 'attachment__caption')
                && ! str_contains($child->getAttribute('class'), 'attachment__caption--edited')) {
                $node->removeChild($child);
                continue;
            }

            if ($tag === 'div') {
                self::convertDiv($child, $doc);
                continue;
            }

            if ($tag === 'h1') {
                $child = self::rename($child, 'h2', $doc);
                $tag = 'h2';
            }

            self::walk($child, $doc);

            if (! array_key_exists($tag, self::ALLOWED)) {
                self::unwrap($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                if (! in_array($attr->name, self::ALLOWED[$tag], true)) {
                    $child->removeAttribute($attr->name);
                }
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if (! preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $href)) {
                    self::unwrap($child);
                    continue;
                }
                if (preg_match('#^https?://#i', $href) && ! str_contains($href, parse_url(config('app.url'), PHP_URL_HOST) ?? '')) {
                    $child->setAttribute('rel', 'noopener');
                    $child->setAttribute('target', '_blank');
                }
            }

            if ($tag === 'img') {
                $src = trim($child->getAttribute('src'));
                if (! preg_match('#^(https?://|/)#i', $src)) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('loading', 'lazy');
            }
        }
    }

    private const BLOCKS = ['p', 'div', 'figure', 'ul', 'ol', 'blockquote', 'pre', 'h1', 'h2', 'h3', 'hr'];

    /**
     * Ubah blok <div> dari Trix menjadi satu atau beberapa <p>.
     * Trix menyimpan paragraf sebagai "teks<br><br>teks" dalam satu <div>, dan gambar
     * (<figure>) bisa berada di tengah blok yang sama. Konten dipecah di setiap elemen
     * blok dan di setiap <br> ganda; <br> tunggal tetap menjadi baris baru.
     */
    private static function convertDiv(DOMElement $div, DOMDocument $doc): void
    {
        self::walk($div, $doc);

        $parent = $div->parentNode;
        $buffer = [];

        $flush = function () use (&$buffer, $parent, $div, $doc) {
            foreach (self::splitOnDoubleBreak($buffer) as $group) {
                $p = $doc->createElement('p');
                foreach ($group as $node) {
                    $p->appendChild($node);
                }
                $parent->insertBefore($p, $div);
            }
            $buffer = [];
        };

        foreach (iterator_to_array($div->childNodes) as $node) {
            if ($node instanceof DOMElement && in_array(strtolower($node->tagName), self::BLOCKS, true)) {
                $flush();
                $parent->insertBefore($node, $div);
            } else {
                $buffer[] = $node;
            }
        }
        $flush();

        $parent->removeChild($div);
    }

    /**
     * Pecah deretan node inline menjadi kelompok paragraf di setiap 2+ <br> berurutan.
     * <br> dan spasi di awal/akhir kelompok dibuang; kelompok kosong dilewati.
     *
     * @param  DOMNode[]  $nodes
     * @return array<int, DOMNode[]>
     */
    private static function splitOnDoubleBreak(array $nodes): array
    {
        $isBreak = fn ($n) => $n instanceof DOMElement && strtolower($n->tagName) === 'br';
        $isBlank = fn ($n) => $n->nodeType === XML_TEXT_NODE && trim($n->textContent, " \t\n\r\0\x0B\u{00A0}") === '';

        $groups = [[]];
        $pendingBreaks = [];

        foreach ($nodes as $node) {
            if ($isBreak($node)) {
                $pendingBreaks[] = $node;
                continue;
            }
            if ($isBlank($node) && $pendingBreaks) {
                continue;
            }
            if (count($pendingBreaks) >= 2) {
                $groups[] = [];
            } elseif (count($pendingBreaks) === 1) {
                $groups[count($groups) - 1][] = $pendingBreaks[0];
            }
            $pendingBreaks = [];
            $groups[count($groups) - 1][] = $node;
        }

        $result = [];
        foreach ($groups as $group) {
            while ($group && ($isBreak($group[0]) || $isBlank($group[0]))) {
                array_shift($group);
            }
            while ($group && ($isBreak(end($group)) || $isBlank(end($group)))) {
                array_pop($group);
            }
            if ($group) {
                $result[] = $group;
            }
        }

        return $result;
    }

    private static function rename(DOMElement $el, string $tag, DOMDocument $doc): DOMElement
    {
        $new = $doc->createElement($tag);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);

        return $new;
    }

    private static function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }
}
