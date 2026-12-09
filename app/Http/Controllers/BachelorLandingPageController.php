<?php

namespace App\Http\Controllers;

use App\Models\PartnerLogo;
use App\Models\UniversityPartner;
use App\Services\BachelorLandingPageContentSanitizer;
use App\Services\BachelorProgrammeDirectory;
use App\Settings\BachelorLandingPageSettings;
use App\Settings\BachelorLandingSeoSettings;
use App\Settings\MbaMastersTestimonialsSettings;
use App\Support\BachelorLandingPageContentDefaults;
use Illuminate\View\View;

class BachelorLandingPageController extends Controller
{
    public function show(
        BachelorLandingPageContentSanitizer $sanitizer,
        BachelorProgrammeDirectory $directory,
    ): View
    {
        $settings = safe_settings(BachelorLandingPageSettings::class);
        $pageContent = $sanitizer->sanitizeContent(
            BachelorLandingPageContentDefaults::merge(
                BachelorLandingPageContentDefaults::all(),
                is_array($settings->content ?? null) ? $settings->content : [],
            )
        );
        $directoryData = $directory->get();
        $catalogueRows = $directoryData['rows'];
        $faqItems = data_get($pageContent, 'faq.items', []);
        $catalogueFilters = $directoryData['filters'];
        $seo = $sanitizer->sanitizeSeo(safe_settings(BachelorLandingSeoSettings::class));
        $testimonials = safe_settings(MbaMastersTestimonialsSettings::class);
        $universityPartners = UniversityPartner::query()
            ->listedInPartnerWall()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'logo_url', 'logo_url_asset_id']);
        $accreditationLogos = PartnerLogo::query()
            ->select('id', 'name', 'logo_url', 'sort_order')
            ->whereIn('type', ['accreditation', 'recognition'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('pages.bachelor-landing-page.index', [
            'pageContent' => $pageContent,
            'catalogueRows' => array_values($catalogueRows),
            'catalogueFilters' => $catalogueFilters,
            'faqItems' => array_values($faqItems),
            'seo' => $seo,
            'accreditationLogos' => $accreditationLogos,
            'universityPartners' => $universityPartners,
            'testimonials' => $testimonials,
        ]);
    }
}
