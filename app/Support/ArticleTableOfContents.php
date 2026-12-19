<?php

namespace App\Support;

use Illuminate\Support\Str;

class ArticleTableOfContents
{
    /** @return array{content: string, headings: list<object>} */
    public static function build(?string $content): array
    {
        $content = $content ?? '';
        $headings = [];
        $used = [];

        // Reserve existing IDs, including IDs on elements other than headings.
        preg_match_all('~\sid\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $content, $ids, PREG_SET_ORDER);
        $reserved = [];
        foreach ($ids as $id) {
            $value = html_entity_decode(($id[1] ?? '') ?: (($id[2] ?? '') ?: ($id[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($value !== '') {
                $reserved[$value] = true;
            }
        }

        $content = preg_replace_callback('~<h([23])\b([^>]*)>(.*?)</h\1\s*>~is', function (array $match) use (&$headings, &$used, $reserved): string {
            $text = trim(html_entity_decode(strip_tags($match[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '') {
                return $match[0];
            }

            $attributes = $match[2];
            $hasId = preg_match('~\s+id\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attributes, $idMatch);
            $existing = $hasId ? html_entity_decode(($idMatch[1] ?? '') ?: (($idMatch[2] ?? '') ?: ($idMatch[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            $anchor = $existing;
            if ($anchor === '' || isset($used[$anchor])) {
                $base = Str::slug($text) ?: 'section';
                $anchor = $base;
                for ($suffix = 2; isset($used[$anchor]) || isset($reserved[$anchor]); $suffix++) {
                    $anchor = $base.'-'.$suffix;
                }
                if ($hasId) {
                    $attributes = preg_replace('~\s+id\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $attributes, 1) ?? $attributes;
                }
                $attributes .= ' id="'.e($anchor).'"';
            }
            $used[$anchor] = true;
            $headings[] = (object) ['level' => (int) $match[1], 'text' => $text, 'anchor' => $anchor];

            return '<h'.$match[1].$attributes.'>'.$match[3].'</h'.$match[1].'>';
        }, $content) ?? $content;

        return ['content' => $content, 'headings' => $headings];
    }
}
