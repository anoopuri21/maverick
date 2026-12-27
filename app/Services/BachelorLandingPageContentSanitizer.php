<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Settings\BachelorLandingSeoSettings;
use App\Support\BachelorLandingPageOptions;
use App\Support\MlpProse;
use Illuminate\Support\HtmlString;

class BachelorLandingPageContentSanitizer
{
    /**
     * Resolve selected media-library assets at render time. The asset ID is the
     * source of truth when it exists; legacy URL fields remain supported.
     */
    public function resolveMediaAssets(array $content): array
    {
        $fields = [
            'hero_background',
            'counsellor_image',
            'final_cta_background',
            'audience_one',
            'audience_two',
            'audience_three',
        ];
        $media = data_get($content, 'media', []);
        $media = is_array($media) ? $media : [];
        $assetIds = [];

        foreach ($fields as $field) {
            $assetId = $media["{$field}_asset_id"] ?? null;
            $legacyValue = $media[$field] ?? null;

            if (blank($assetId) && is_numeric($legacyValue)) {
                $assetId = $legacyValue;
            }

            if (is_numeric($assetId)) {
                $assetIds[] = (int) $assetId;
            }
        }

        $assets = $assetIds === []
            ? collect()
            : MediaAsset::query()->whereIn('id', array_unique($assetIds))->get(['id', 'url'])->keyBy('id');

        foreach ($fields as $field) {
            $assetId = $media["{$field}_asset_id"] ?? null;
            if (blank($assetId) && is_numeric($media[$field] ?? null)) {
                // Numeric legacy values are asset references, not URLs.
                $assetId = $media[$field];
            }

            if (! blank($assetId)) {
                // The asset ID is authoritative. In particular, do not leave
                // a stale denormalized URL behind when the asset was deleted,
                // soft-deleted, or has no usable URL.
                $asset = is_numeric($assetId) ? $assets->get((int) $assetId) : null;
                $media[$field] = $asset?->url;
            }
        }

        data_set($content, 'media', $media);

        return $content;
    }

    public function sanitizeContent(array $content): array
    {
        $anchors = array_keys(BachelorLandingPageOptions::anchors());
        $partnerAnchors = array_keys(BachelorLandingPageOptions::partnerAnchors());
        $faqAnchors = array_keys(BachelorLandingPageOptions::faqAnchors());
        $icons = array_keys(BachelorLandingPageOptions::icons());

        foreach ([
            'catalogue.rows', 'faq.items', 'questions.items', 'partners.cards',
            'programmes.routes', 'benefits.cards', 'audience.cards', 'process.steps',
            'process.audience_cards', 'documents.groups', 'value.cards', 'fees.items',
            'checklist.items', 'final.reassurance',
        ] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items)
                ? array_values(array_filter($items, 'is_array'))
                : []);
        }

        $subjectFilters = array_keys(BachelorLandingPageOptions::subjectFilters());
        $catalogueRows = data_get($content, 'catalogue.rows', []);

        foreach ($catalogueRows as &$row) {
            if (! in_array($row['filter'] ?? null, $subjectFilters, true)) {
                $row['filter'] = in_array($row['subject'] ?? null, $subjectFilters, true)
                    ? $row['subject']
                    : '';
            }
        }
        unset($row);
        data_set($content, 'catalogue.rows', $catalogueRows);

        foreach ([
            'partners.cards' => [$partnerAnchors, '#programmes'],
            'faq.items' => [$faqAnchors, ''],
            'questions.items' => [$anchors, ''],
            'benefits.cards' => [$anchors, ''],
            'audience.cards' => [$anchors, '#programmes'],
            'value.cards' => [$anchors, ''],
        ] as $path => [$allowed, $fallback]) {
            $items = data_get($content, $path, []);

            foreach ($items as &$item) {
                if (! in_array($item['link_url'] ?? null, $allowed, true)) {
                    $item['link_url'] = $fallback;
                }
            }
            unset($item);

            data_set($content, $path, $items);
        }

        foreach ([
            'programmes.routes' => 'tags',
            'documents.groups' => 'items',
        ] as $parentPath => $childKey) {
            $items = data_get($content, $parentPath, []);

            foreach ($items as &$item) {
                $children = $item[$childKey] ?? [];
                $item[$childKey] = is_array($children)
                    ? array_values(array_filter($children, 'is_array'))
                    : [];
            }
            unset($item);

            data_set($content, $parentPath, $items);
        }

        foreach ([
            'partners.cards',
            'programmes.routes',
            'benefits.cards',
            'process.steps',
            'fees.items',
            'final.reassurance',
            'questions.items',
        ] as $path) {
            $items = data_get($content, $path, []);

            foreach ($items as &$item) {
                if (! in_array($item['icon'] ?? null, $icons, true)) {
                    $item['icon'] = 'message';
                }
            }
            unset($item);

            data_set($content, $path, $items);
        }

        $benefitLink = data_get($content, 'benefits.callout_link_url');
        if (! in_array($benefitLink, $anchors, true)) {
            data_set($content, 'benefits.callout_link_url', '#route-checklist');
        }

        return $content;
    }

    /**
     * Preserve safe rich-text formatting in the public view while keeping plain
     * settings values escaped. Only fields edited with RichEditor are wrapped.
     */
    public function renderRichText(array $content): array
    {
        $singleFields = [
            'ui.overview_graphic.caption',
            'ui.overview_guide.intro',
            'ui.overview_guide.award_text',
            'ui.overview_guide.format_text',
            'ui.overview_guide.entry_text',
            'ui.overview_guide.cost_text',
            'ui.overview_routes.bba_text',
            'ui.overview_routes.gau_text',
            'ui.overview_routes.additional_text',
            'ui.overview_footer.text',
            'ui.prior_study.diploma_text',
            'ui.prior_study.credits_text',
            'ui.prior_study.before_text',
            'ui.catalogue_ui.availability_note',
            'ui.catalogue_ui.footnote',
            'ui.chrome.footer_description',
            'hero.subheading',
            'hero.form_intro',
            'overview.secondary',
            'counsellor.secondary',
            'benefits.callout_text',
            'documents.note',
            'fees.compare_paragraph_one',
            'fees.compare_paragraph_two',
            'fees.note',
        ];

        foreach ([
            'overview', 'partners', 'programmes', 'catalogue', 'questions',
            'benefits', 'audience', 'process', 'documents', 'value', 'fees', 'checklist',
            'counsellor', 'faq', 'final',
        ] as $section) {
            $singleFields[] = "{$section}.intro";
        }

        foreach ($singleFields as $path) {
            $value = data_get($content, $path);
            if (is_string($value)) {
                data_set($content, $path, new HtmlString(MlpProse::inline($value)));
            }
        }

        $repeaterFields = [
            'partners.cards' => ['description'],
            'programmes.routes' => ['description'],
            'benefits.cards' => ['text'],
            'audience.cards' => ['text'],
            'process.steps' => ['text'],
            'process.audience_cards' => ['text'],
            'value.cards' => ['text'],
            'fees.items' => ['text'],
            'checklist.items' => ['text'],
            'questions.items' => ['answer'],
            'faq.items' => ['answer'],
        ];

        foreach ($repeaterFields as $path => $fields) {
            $items = data_get($content, $path, []);
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as &$item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach ($fields as $field) {
                    if (is_string($item[$field] ?? null)) {
                        $item[$field] = new HtmlString(MlpProse::inline($item[$field]));
                    }
                }
            }
            unset($item);
            data_set($content, $path, $items);
        }

        return $content;
    }

    public function sanitizeSeo(BachelorLandingSeoSettings $settings): BachelorLandingSeoSettings
    {
        $seo = clone $settings;
        $seo->og_image_url = $this->httpsUrl($seo->og_image_url);
        $seo->twitter_image_url = $this->httpsUrl($seo->twitter_image_url);
        $seo->robots = in_array($seo->robots, [
            'index, follow',
            'noindex, follow',
            'index, nofollow',
            'noindex, nofollow',
        ], true) ? $seo->robots : 'index, follow';
        $seo->twitter_card = blank($seo->twitter_card)
            ? 'summary_large_image'
            : (in_array($seo->twitter_card, ['summary', 'summary_large_image'], true)
                ? $seo->twitter_card
                : 'summary');

        return $seo;
    }

    private function httpsUrl(?string $url): ?string
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https' ? $url : null;
    }
}
