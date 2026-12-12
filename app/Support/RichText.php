<?php

namespace App\Support;

/**
 * Cleans HTML from the letter editor down to a safe set of formatting tags,
 * so letters can't carry scripts, styles or anything dompdf can't print.
 */
class RichText
{
    private const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'span', 'sub', 'sup'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link', 'img', 'video', 'audio'];

    private const CLASS_PATTERN = '/^ql-(align-(center|right|justify)|indent-[1-8])$/';

    public static function isHtml(?string $text): bool
    {
        return (bool) preg_match('/<(p|br|ul|ol|h[2-4]|strong|em|blockquote)\b/i', (string) $text);
    }

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><div id="rt-root">' . $html . '</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('rt-root');
        if (! $root) {
            return '';
        }
        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        // The editor writes non-breaking spaces between words; keep normal spacing.
        $out = str_replace(['&nbsp;', "\u{00A0}"], ' ', $out);
        // Empty paragraphs from the editor become a blank line the PDF keeps.
        $out = preg_replace('#<p>\s*</p>#', '<p><br></p>', $out);

        return trim($out);
    }

    /** True when the HTML has no visible text. */
    public static function isEmpty(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") === '';
    }

    /** Plain text to HTML: blank lines make paragraphs, "- " lines make bullets, **x** is bold. */
    public static function fromPlainText(string $text): string
    {
        $html = '';
        $inline = fn ($s) => preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', e($s));
        foreach (preg_split("/\R{2,}/", trim($text)) as $block) {
            if ($block === '') {
                continue;
            }
            $lines = preg_split('/\R/', $block);
            if (count(array_filter($lines, fn ($l) => preg_match('/^\s*[-•]\s+/', $l))) === count($lines)) {
                $html .= '<ul>' . implode('', array_map(fn ($l) => '<li>' . $inline(preg_replace('/^\s*[-•]\s+/', '', $l)) . '</li>', $lines)) . '</ul>';
            } else {
                $html .= '<p>' . implode('<br>', array_map($inline, $lines)) . '</p>';
            }
        }

        return $html;
    }

    /** Editor-ready HTML from either stored format. */
    public static function toHtml(?string $body): string
    {
        return self::isHtml($body) ? self::clean($body) : self::fromPlainText((string) $body);
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (! $child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            self::walk($child);

            if (! in_array($tag, self::ALLOWED, true)) {
                // Unknown wrapper (div, font, table…): keep its text, drop the tag.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $keep = false;
                if ($name === 'href' && $tag === 'a') {
                    $keep = (bool) preg_match('#^(https?://|mailto:)#i', trim($attr->value));
                } elseif ($name === 'class') {
                    $classes = array_filter(preg_split('/\s+/', $attr->value), fn ($c) => preg_match(self::CLASS_PATTERN, $c));
                    if ($classes) {
                        $child->setAttribute('class', implode(' ', $classes));
                        continue;
                    }
                }
                if (! $keep) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener');
            }
            if ($tag === 'span' && ! $child->hasAttributes()) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            }
        }
    }
}
