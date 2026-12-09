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
        $catalogueRows = data_get($pageContent, 'catalogue.rows', []);
        $faqItems = data_get($pageContent, 'faq.items', []);

        return view('pages.bachelor-landing-page.index', [
            'pageContent' => $pageContent,
            'catalogueRows' => is_array($catalogueRows) ? array_values($catalogueRows) : [],
            'faqItems' => is_array($faqItems) ? array_values($faqItems) : [],
            'seo' => safe_settings(BachelorLandingSeoSettings::class),
        ]);
    }
}
