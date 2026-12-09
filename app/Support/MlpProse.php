<?php

namespace App\Support;

final class MlpProse
{
    /**
     * Sanitized admin HTML from Filament RichEditor, or escaped plain text wrapped in <p>.
     */
    public static function html(?string $content): string
    {
        $content = trim((string) $content);
        if ($content === '') {
            return '';
        }

        if (str_contains($content, '<')) {
            return sanitize_rich_html($content);
        }

        return '<p>'.e($content).'</p>';
    }

    /**
     * Render safe rich content in places where the surrounding page already
     * supplies the paragraph/container element.
     */
    public static function inline(?string $content): string
    {
        $html = self::html($content);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('~</p>\s*<p(?:\s[^>]*)?>~i', '<br><br>', $html) ?? $html;
        $html = preg_replace('~</?p(?:\s[^>]*)?>~i', '', $html) ?? $html;
        $html = preg_replace('~<li(?:\s[^>]*)?>~i', '• ', $html) ?? $html;
        $html = preg_replace('~</li>\s*~i', '<br>', $html) ?? $html;
        $html = preg_replace('~</?(?:ul|ol|blockquote|h[1-6])(?:\s[^>]*)?>~i', '<br>', $html) ?? $html;

        return sanitize_rich_html($html);
    }
}
