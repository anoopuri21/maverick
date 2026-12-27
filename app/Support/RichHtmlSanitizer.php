<?php

namespace App\Support;

use Masterminds\HTML5;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML5-aware rich-text sanitizer with a lossless fast path for safe editor
 * markup. The old regular-expression-only filter could miss attributes that
 * followed a quoted value without whitespace; parsing closes that gap.
 */
final class RichHtmlSanitizer
{
    /** @var list<string> Errors from the most recent HTML5 parse. */
    private array $parseErrors = [];

    private const BLOCKED_ELEMENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta',
        'base', 'template', 'noscript', 'svg', 'math', 'frame', 'frameset',
        'applet', 'noembed', 'noframes', 'xmp', 'plaintext', 'portal',
    ];

    private const URL_ATTRIBUTES = [
        'href', 'src', 'action', 'formaction', 'poster', 'data', 'xlink:href',
        'background', 'cite', 'longdesc', 'profile', 'manifest', 'archive',
        'codebase', 'classid',
    ];

    private const BLOCKED_ATTRIBUTES = [
        'srcdoc', 'formaction', 'form', 'formenctype', 'formmethod',
        'formnovalidate', 'formtarget', 'ping',
    ];

    public function sanitize(?string $html): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }
        $originalHtml = $html;

        try {
            // Symfony's sanitizer returns an empty string for invalid UTF-8.
            // Scrub bad bytes first so malformed input cannot silently erase a
            // whole rich-text field. The fallback still fails closed if no
            // UTF-8 conversion facility is available.
            $normalized = $this->normalizeUtf8($html);
            if ($normalized === null) {
                return $this->escape($originalHtml);
            }
            $html = $normalized;

            $document = $this->parse($html);
            $parseErrors = $this->parseErrors;
            $canPreserveOriginal = preg_match('//u', $html) === 1 && ! str_contains($html, "\0");

            // Do not re-serialize ordinary editor HTML. Apart from avoiding
            // needless DOM changes, this preserves the existing byte-for-byte
            // rendering contract for valid rich text. Parser errors disable
            // this path: a tolerant parser can otherwise hide malformed
            // attributes which a browser may interpret differently.
            if (
                $parseErrors === []
                && $canPreserveOriginal
                && ! $this->hasAmbiguousMarkup($html)
                && $document !== null
                && $this->isSafe($document)
            ) {
                return $html;
            }

            $sanitized = $this->sanitizeUsingParser($html, $document, $parseErrors !== []);
            $check = $this->parse($sanitized);

            // Fail closed if a parser differential leaves anything active or
            // produces malformed markup. In particular, never trust a second
            // parse when the first parser reported errors.
            if ($this->parseErrors !== [] || $check === null || ! $this->isSafe($check)) {
                return $this->escape($sanitized);
            }

            return $sanitized;
        } catch (\Throwable) {
            return $this->escape($html);
        }
    }

    private function hasAmbiguousMarkup(string $html): bool
    {
        $blocked = 'script|style|iframe|object|embed|form|link|meta|base|template|noscript|svg|math|frame|frameset|applet|noembed|noframes|xmp|plaintext|portal';

        // A greater-than sign inside a quoted value must not reach the
        // legacy image regexes, which otherwise mistake it for a tag end.
        if (preg_match('/=\s*"[^"<]*>[^"<]*"/', $html) === 1 || preg_match("/=\s*'[^'<]*>[^'<]*'/", $html) === 1) {
            return true;
        }

        return preg_match('/<!--|<!\\[|<\\?|<(?:'.$blocked.')\\b|\\son[a-z0-9_.:-]+\\s*=|=\s*(?:"[^"]*"|\'[^\']*\')[a-zA-Z_]/i', $html) === 1
            || preg_match('/(?:javascript|vbscript|data)\\s*:/i', $html) === 1;
    }

    private function parse(string $html): ?object
    {
        $parser = new HTML5();
        $document = $parser->loadHTMLFragment($html);
        $this->parseErrors = $parser->getErrors();

        return $document;
    }

    private function normalizeUtf8(string $html): ?string
    {
        $html = str_replace("\0", "\u{FFFD}", $html);
        if (preg_match('//u', $html) === 1) {
            return $html;
        }

        if (function_exists('mb_scrub')) {
            $scrubbed = mb_scrub($html, 'UTF-8');
            if (is_string($scrubbed) && preg_match('//u', $scrubbed) === 1) {
                return $scrubbed;
            }
        }

        if (function_exists('iconv')) {
            $scrubbed = @iconv('UTF-8', 'UTF-8//IGNORE', $html);
            if (is_string($scrubbed) && preg_match('//u', $scrubbed) === 1) {
                return $scrubbed;
            }
        }

        return null;
    }

    private function isSafe(?object $node): bool
    {
        if ($node === null) {
            return false;
        }

        if (
            in_array($node->nodeType, [XML_COMMENT_NODE, XML_PI_NODE, XML_CDATA_SECTION_NODE, XML_DOCUMENT_TYPE_NODE], true)
            || in_array($node->nodeName, ['#comment', '#processing-instruction', '#cdata-section', '#doctype'], true)
        ) {
            return false;
        }

        if (! in_array($node->nodeType, [XML_ELEMENT_NODE, XML_TEXT_NODE, XML_DOCUMENT_FRAG_NODE, XML_DOCUMENT_NODE], true)) {
            return false;
        }

        if ($this->isElement($node)) {
            $element = strtolower($node->tagName);
            if (in_array($element, self::BLOCKED_ELEMENTS, true) || ! $this->isAllowedElement($element)) {
                return false;
            }

            foreach ($node->attributes as $attribute) {
                if (! $this->isSafeAttribute($element, strtolower($attribute->name), (string) $attribute->value)) {
                    return false;
                }
            }
        }

        foreach ($node->childNodes ?? [] as $child) {
            if (! $this->isSafe($child)) {
                return false;
            }
        }

        return true;
    }

    private function isSafeAttribute(string $element, string $name, string $value): bool
    {
        if (preg_match('/^[a-z_:][a-z0-9_.:-]*$/i', $name) !== 1) {
            return false;
        }

        if (str_starts_with($name, 'on') || in_array($name, self::BLOCKED_ATTRIBUTES, true)) {
            return false;
        }

        if ($name === 'style') {
            return $this->isSafeStyle($value);
        }

        if (in_array($name, ['srcset', 'imagesrcset'], true)) {
            return $this->isSafeSrcset($value);
        }

        if (in_array($name, self::URL_ATTRIBUTES, true)) {
            $schemes = in_array($name, ['href', 'cite', 'longdesc'], true)
                ? ['http', 'https', 'mailto', 'tel', 'ftp']
                : ['http', 'https'];

            return $this->isSafeUrl($value, $schemes);
        }

        return true;
    }

    /** @param list<string> $allowedSchemes */
    private function isSafeUrl(string $value, array $allowedSchemes = ['http', 'https']): bool
    {
        $value = $this->decodeEntities($value);
        if ($value === null) {
            return false;
        }

        // Browsers ignore ASCII control characters and whitespace while
        // recognizing a scheme. Decode entities more than once for legacy
        // double-encoded imports as well.
        $value = rawurldecode($value);

        // Slashes can be part of an unquoted HTML attribute value. Treat an
        // event-handler-looking fragment there as ambiguous instead of
        // passing it through the lossless fast path.
        if (preg_match('/(?:^|[\s\/])on[a-z0-9_.:-]+\s*=/i', $value) === 1) {
            return false;
        }

        $normalized = preg_replace('/[\x00-\x20\x7f\p{Z}\p{C}]+/u', '', $value);
        if ($normalized === null) {
            return false;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $normalized, $matches) === 1) {
            return in_array(strtolower($matches[1]), $allowedSchemes, true);
        }

        return true;
    }

    private function isSafeSrcset(string $value): bool
    {
        if (trim($value) === '') {
            return true;
        }

        $candidates = preg_split('/\s*,\s*/', $value);
        if ($candidates === false) {
            return false;
        }

        foreach ($candidates as $candidate) {
            $parts = preg_split('/\s+/', trim($candidate));
            $url = $parts[0] ?? '';
            if ($url === '' || ! $this->isSafeUrl($url)) {
                return false;
            }
        }

        return true;
    }

    private function isSafeStyle(string $value): bool
    {
        $css = $this->decodeEntities($value);
        if ($css === null) {
            return false;
        }

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        if ($css === null) {
            return false;
        }

        $invalidEscape = false;
        $css = preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6})(?:\r\n|[\t\n\r\f ])?/',
            static function (array $matches) use (&$invalidEscape): string {
                $code = hexdec($matches[1]);
                if ($code <= 255) {
                    return chr($code);
                }

                $character = $code <= 0x10FFFF && function_exists('mb_chr')
                    ? mb_chr($code, 'UTF-8')
                    : false;
                if (! is_string($character)) {
                    $invalidEscape = true;

                    return '';
                }

                return $character;
            },
            $css
        );
        if ($css === null || $invalidEscape) {
            return false;
        }

        // CSS also permits a backslash to escape an ordinary character.
        $css = preg_replace('/\\\\(.)/s', '$1', $css);
        if ($css === null) {
            return false;
        }

        $compact = preg_replace('/[\s\p{Z}\p{C}]+/u', '', $css);
        if ($compact === null) {
            return false;
        }
        $compact = strtolower($compact);

        foreach (['expression(', 'javascript:', 'vbscript:', 'data:', '-moz-binding', 'behavior:', '@import'] as $needle) {
            if (str_contains($compact, $needle)) {
                return false;
            }
        }

        if (stripos($css, 'url(') !== false) {
            $count = preg_match_all('/url\(\s*(["\']?)(.*?)\1\s*\)/i', $css, $matches);
            if ($count === false || $count === 0) {
                return false;
            }

            foreach ($matches[2] as $url) {
                if (! $this->isSafeUrl($url)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function decodeEntities(string $value): ?string
    {
        for ($i = 0; $i < 3; $i++) {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $value) {
                break;
            }
            $value = $decoded;
        }

        return preg_match('//u', $value) === 1 ? $value : null;
    }

    private function sanitizeUsingParser(string $html, ?object $document, bool $conservative = false): string
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel', 'ftp'])
            ->allowMediaSchemes(['http', 'https'])
            ->withMaxInputLength(-1);

        foreach (self::BLOCKED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }

        if ($conservative) {
            // A malformed parse can discard part of an attribute before the
            // safety check sees it. Keep safe elements and text, but do not
            // trust any attributes from that ambiguous parse.
            foreach (array_keys($config->getAllowedElements()) as $element) {
                $config = $config->allowElement($element, []);
            }
        } elseif ($document !== null) {
            $config = $this->allowSafeAttributes($config, $document);
        }

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    /**
     * Retain safe custom/data attributes on otherwise allowed elements while
     * ensuring an unsafe occurrence cannot re-enable an attribute globally.
     */
    private function allowSafeAttributes(HtmlSanitizerConfig $config, object $document): HtmlSanitizerConfig
    {
        $allowed = $config->getAllowedElements();
        $safe = [];
        $unsafe = [];
        $this->collectAttributes($document, $allowed, $safe, $unsafe);

        foreach ($allowed as $element => $attributes) {
            $names = array_keys($attributes);
            $names = array_merge($names, array_keys($safe[$element] ?? []));
            $names = array_diff($names, array_keys($unsafe[$element] ?? []));
            $names = array_values(array_unique(array_filter(
                $names,
                static fn (string $name): bool => ! str_starts_with($name, 'on')
                    && ! in_array($name, self::BLOCKED_ATTRIBUTES, true)
            )));

            $config = $config->allowElement($element, $names);
        }

        return $config;
    }

    private function collectAttributes(
        object $node,
        array $allowedElements,
        array &$safe,
        array &$unsafe
    ): void {
        if ($this->isElement($node)) {
            $element = strtolower($node->tagName);
            if (isset($allowedElements[$element])) {
                foreach ($node->attributes as $attribute) {
                    $name = strtolower($attribute->name);
                    $value = (string) $attribute->value;
                    if ($this->isSafeAttribute($element, $name, $value)) {
                        $safe[$element][$name] = true;
                    } else {
                        $unsafe[$element][$name] = true;
                    }
                }
            }
        }

        foreach ($node->childNodes ?? [] as $child) {
            $this->collectAttributes($child, $allowedElements, $safe, $unsafe);
        }
    }

    private function isAllowedElement(string $element): bool
    {
        static $allowedElements = null;

        if ($allowedElements === null) {
            $allowedElements = (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->getAllowedElements();
        }

        return isset($allowedElements[$element]);
    }

    private function isElement(object $node): bool
    {
        return $node instanceof \DOMElement || $node instanceof \Dom\Element;
    }

    private function escape(string $html): string
    {
        return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
