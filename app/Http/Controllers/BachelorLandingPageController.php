<?php

namespace App\Http\Controllers;

use App\Models\GupPartnerUniversity;
use App\Models\MediaAsset;
use App\Models\PartnerLogo;
use App\Services\BachelorLandingPageContentSanitizer;
use App\Services\BachelorProgrammeDirectory;
use App\Settings\BachelorLandingPageSettings;
use App\Settings\BachelorLandingSeoSettings;
use App\Settings\GbpComparisonSettings;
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
        $pageContent = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($settings->content ?? null) ? $settings->content : [],
        );
        $pageContent = $sanitizer->resolveMediaAssets($pageContent);
        $pageContent = $sanitizer->renderRichText($sanitizer->sanitizeContent($pageContent));
        $heroBackgroundImage = media_url(data_get($pageContent, 'media.hero_background'))
            ?? 'https://plus.unsplash.com/premium_photo-1682075199514-0cf57960bfa5?q=80&w=1600&auto=format&fit=crop';
        $directoryData = $directory->get();
        $catalogueRows = $directoryData['rows'];
        $faqItems = data_get($pageContent, 'faq.items', []);
        $catalogueFilters = $directoryData['filters'];
        $seo = $sanitizer->sanitizeSeo(safe_settings(BachelorLandingSeoSettings::class));
        $testimonials = safe_settings(MbaMastersTestimonialsSettings::class);
        $bachelorFeesComparison = safe_settings(GbpComparisonSettings::class);
        $bachelorFeesComparison->cards = settings_array($bachelorFeesComparison->cards ?? []);
        $universityPartners = GupPartnerUniversity::query()
            ->where('is_active', true)
            ->hasPublicSlug()
            ->where(function ($query): void {
                $query->whereNotNull('logo_url')
                    ->where('logo_url', '<>', '')
                    ->orWhereIn('logo_url_asset_id', MediaAsset::query()
                        ->select('id')
                        ->whereNotNull('url')
                        ->where('url', '<>', ''));
            })
            ->orderBy('sort_order')
            ->get(['id', 'name', 'abbreviation', 'logo_url', 'logo_url_asset_id']);
        $accreditationLogos = PartnerLogo::query()
            ->select('id', 'name', 'logo_url', 'logo_url_asset_id', 'sort_order')
            ->whereIn('type', ['accreditation', 'recognition'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('pages.bachelor-landing-page.index', [
            'pageContent' => $pageContent,
            'heroBackgroundImage' => $heroBackgroundImage,
            'catalogueRows' => array_values($catalogueRows),
            'catalogueFilters' => $catalogueFilters,
            'faqItems' => array_values($faqItems),
            'seo' => $seo,
            'accreditationLogos' => $accreditationLogos,
            'universityPartners' => $universityPartners,
            'testimonials' => $testimonials,
            'bachelorFeesComparison' => $bachelorFeesComparison,
        ]);
    }
}
