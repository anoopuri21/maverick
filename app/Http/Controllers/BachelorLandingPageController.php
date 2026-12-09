<?php

namespace App\Http\Controllers;

use App\Settings\BachelorLandingPageSettings;
use App\Settings\BachelorLandingSeoSettings;
use Illuminate\View\View;

class BachelorLandingPageController extends Controller
{
    public function show(): View
    {
        $settings = safe_settings(BachelorLandingPageSettings::class);
        $pageContent = is_array($settings->content ?? null) ? $settings->content : [];
        $pageContent = $this->sanitizePageContent($pageContent);
        $catalogueRows = data_get($pageContent, 'catalogue.rows', []);
        $faqItems = data_get($pageContent, 'faq.items', []);
        $seo = clone safe_settings(BachelorLandingSeoSettings::class);
        $seo->og_image_url = $this->httpsUrl($seo->og_image_url);
        $seo->twitter_image_url = $this->httpsUrl($seo->twitter_image_url);
        $seo->robots = in_array($seo->robots, [
            'index, follow',
            'noindex, follow',
            'index, nofollow',
            'noindex, nofollow',
        ], true) ? $seo->robots : 'index, follow';
        $seo->twitter_card = in_array($seo->twitter_card, ['summary', 'summary_large_image'], true)
            ? $seo->twitter_card
            : 'summary';

        return view('pages.bachelor-landing-page.index', [
            'pageContent' => $pageContent,
            'catalogueRows' => is_array($catalogueRows) ? array_values($catalogueRows) : [],
            'faqItems' => is_array($faqItems) ? array_values($faqItems) : [],
            'seo' => $seo,
        ]);
    }

    private function sanitizePageContent(array $content): array
    {
        $anchors = [
            '',
            '#programmes',
            '#admission-documents',
            '#cost-time-advantage',
            '#fees',
            '#route-checklist',
            '#faq',
        ];
        $partnerAnchors = ['#programmes', '#admission-documents', '#fees', '#faq'];
        $faqAnchors = ['', '#admission-documents', '#fees'];
        $icons = [
            'briefcase', 'book', 'award', 'layers', 'laptop', 'calendar',
            'file-check', 'message', 'coins', 'rocket', 'phone', 'doc-stack',
        ];

        foreach ([
            'catalogue.rows', 'faq.items', 'questions.items', 'partners.cards', 'destinations.items',
            'programmes.routes', 'benefits.cards', 'audience.cards', 'process.steps',
            'process.audience_cards', 'documents.groups', 'value.cards', 'fees.items',
            'checklist.items', 'final.reassurance',
        ] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items)
                ? array_values(array_filter($items, 'is_array'))
                : []);
        }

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
            'destinations.items' => 'points',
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

    private function httpsUrl(?string $url): ?string
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https' ? $url : null;
    }
}
