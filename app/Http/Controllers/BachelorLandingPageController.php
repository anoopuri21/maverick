<?php

namespace App\Http\Controllers;

use App\Services\BachelorLandingPageContentSanitizer;
use App\Settings\BachelorLandingPageSettings;
use App\Settings\BachelorLandingSeoSettings;
use App\Support\BachelorLandingPageOptions;
use Illuminate\View\View;

class BachelorLandingPageController extends Controller
{
    public function show(BachelorLandingPageContentSanitizer $sanitizer): View
    {
        $settings = safe_settings(BachelorLandingPageSettings::class);
        $pageContent = $sanitizer->sanitizeContent(
            is_array($settings->content ?? null) ? $settings->content : []
        );
        $catalogueRows = data_get($pageContent, 'catalogue.rows', []);
        $faqItems = data_get($pageContent, 'faq.items', []);
        $filterLabels = array_keys(BachelorLandingPageOptions::subjectFilters());
        $catalogueFilterCounts = array_fill_keys($filterLabels, 0);

        foreach ($catalogueRows as $row) {
            $filter = $row['filter'] ?? $row['subject'] ?? null;

            if (is_string($filter) && isset($catalogueFilterCounts[$filter])) {
                $catalogueFilterCounts[$filter]++;
            }
        }

        $catalogueFilters = array_map(
            fn (string $label): array => [
                'label' => $label,
                'count' => $catalogueFilterCounts[$label],
            ],
            $filterLabels,
        );
        $seo = $sanitizer->sanitizeSeo(safe_settings(BachelorLandingSeoSettings::class));

        return view('pages.bachelor-landing-page.index', [
            'pageContent' => $pageContent,
            'catalogueRows' => array_values($catalogueRows),
            'catalogueFilters' => $catalogueFilters,
            'faqItems' => array_values($faqItems),
            'seo' => $seo,
        ]);
    }
}
