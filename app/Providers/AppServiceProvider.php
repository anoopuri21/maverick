<?php

namespace App\Providers;

use App\Models\Event;
use App\Models\FacultyInsight;
use App\Models\Faq;
use App\Models\GlobalAccessPointCountry;
use App\Models\GupPartnerUniversity;
use App\Models\Insight;
use App\Models\MediaAsset;
use App\Models\MediaGalleryPhoto;
use App\Models\MediaGalleryVideo;
use App\Models\OurStoryAward;
use App\Models\OurStoryGalleryImage;
use App\Models\OurStoryTestimonial;
use App\Models\OurStoryTimeline;
use App\Models\PartnerLogo;
use App\Models\PartnershipGalleryItem;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Models\Testimonial;
use App\Models\UniversityPartner;
use App\Settings\AskQuotientSettings;
use App\Settings\MbaMastersPartnersSettings;
use App\Settings\DeiMatrixSettings;
use App\Settings\FinalCtaSettings;
use App\Settings\GlobalAccessPointsSettings;
use App\Settings\GlobalPartnersMapSettings;
use App\Settings\HomepageChromeSettings;
use App\Settings\HomepagePopupSettings;
use App\Settings\WhatWeDoSettings;
use App\Support\PublicContentCache;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelSettings\Events\SettingsSaved;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load global helper functions. This guarantees media_url() etc. are
        // available even when composer autoload has not been regenerated
        // (e.g. right after a git pull on a server).
        $helpers = app_path('helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }

        // Make settings migrations idempotent: add() skips existing settings
        // instead of throwing SettingAlreadyExists, so `php artisan migrate`
        // is safe to run repeatedly. Applies to all settings migrations.
        $this->app->bind(
            \Spatie\LaravelSettings\Migrations\SettingsMigrator::class,
            \App\Settings\SafeSettingsMigrator::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Validator::extend(
            'temporary_media_upload',
            \App\Rules\TemporaryMediaUpload::class.'@passes',
            'The file must be an image up to 5 MB, or an MP4/WebM video up to 50 MB for administrators.'
        );

        // Preview / reverse-proxy: generate asset URLs from the incoming host
        // so CSS/JS load on the sandbox preview domain (local only). The host
        // must be explicitly allowed; never trust a raw forwarded-host header.
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            $request = request();
            $host = $request->getHttpHost();
            $scheme = $request->getScheme();

            if ($this->isAllowedUrlHost($host)) {
                URL::forceRootUrl($scheme.'://'.$host);
                if ($scheme === 'https') {
                    URL::forceScheme('https');
                }
            }
        }

        // Share once per request — avoids re-binding on every nested @include.
        View::composer('*', function ($view) {
            if ($view->offsetExists('site')) {
                return;
            }

            $view->with('site', safe_settings(\App\Settings\SiteSettings::class));
        });

        EventFacade::listen(SettingsSaved::class, fn () => PublicContentCache::flush());

        View::composer('sections.featured-programs', function ($view) {
            if (! $view->offsetExists('homepageChrome')) {
                $view->with('homepageChrome', safe_settings(HomepageChromeSettings::class));
            }

            if ($view->offsetExists('featuredPrograms')) {
                return;
            }

            try {
                $featuredPrograms = PublicContentCache::rememberHydrated(
                    PublicContentCache::FEATURED_PROGRAMS,
                    Program::class,
                    function () {
                        return Program::select('id', 'title', 'slug', 'university_partner_id', 'short_description', 'image_url', 'image_url_asset_id', 'sort_order')
                            ->with('universityPartner:id,name')
                            ->where('is_featured', true)
                            ->where('is_active', true)
                            ->hasPublicSlug()
                            ->orderBy('sort_order')
                            ->limit(10)
                            ->get();
                    },
                    ['university_partner' => UniversityPartner::class]
                );
            } catch (\Throwable $e) {
                report($e);
                $featuredPrograms = collect();
            }

            $view->with('featuredPrograms', $featuredPrograms);
        });

        View::composer('sections.faculty-insights', function ($view) {
            if (! $view->offsetExists('homepageChrome')) {
                $view->with('homepageChrome', safe_settings(HomepageChromeSettings::class));
            }

            if ($view->offsetExists('facultyInsights')) {
                return;
            }

            try {
                $facultyInsights = PublicContentCache::rememberHydrated(
                    PublicContentCache::FACULTY_INSIGHTS_PREVIEW,
                    FacultyInsight::class,
                    function () {
                        return FacultyInsight::card()
                            ->limit(FacultyInsight::CARD_LIMIT)
                            ->get();
                    }
                );
            } catch (\Throwable $e) {
                report($e);
                $facultyInsights = collect();
            }

            $view->with('facultyInsights', $facultyInsights);
        });

        View::composer('sections.university-partners', function ($view) {
            $view->with('partnersMap', safe_settings(GlobalPartnersMapSettings::class));

            if ($view->offsetExists('universityPartners') && $view->offsetExists('universityPartnersJson')) {
                return;
            }

            try {
                $cached = PublicContentCache::remember(PublicContentCache::UNIVERSITY_PARTNERS, function () {
                    $universityPartners = UniversityPartner::select('id', 'name', 'country', 'city', 'latitude', 'longitude', 'is_hub', 'recognition', 'logo_url')
                        ->with(['programs' => fn ($q) => $q->select('id', 'university_partner_id', 'title', 'slug', 'sort_order')
                            ->where('is_active', true)
                            ->hasPublicSlug()
                            ->orderBy('sort_order')])
                        ->where('is_active', true)
                        ->orderBy('country')
                        ->get();

                    $universityPartnersJson = $universityPartners
                        ->groupBy('country')
                        ->map(function ($partners, $country) {
                            $first = $partners->first();

                            return [
                                'id' => strtolower(str_replace(' ', '-', (string) $country)),
                                'name' => $country,
                                'city' => $first->city ?? '',
                                'lat' => (float) ($first->latitude ?? 0),
                                'lng' => (float) ($first->longitude ?? 0),
                                'isHub' => (bool) ($first->is_hub ?? false),
                                'universities' => $partners->map(function ($p) {
                                    return [
                                        'name' => $p->name,
                                        'country' => $p->country,
                                        'recognition' => $p->recognition ?? '',
                                        'programs' => $p->programs
                                            ->filter(fn ($pr) => filled($pr->slug))
                                            ->map(fn ($pr) => [
                                                'name' => $pr->title,
                                                'url' => route('programs.show', $pr->slug),
                                            ])->values()->all(),
                                    ];
                                })->values()->all(),
                            ];
                        })
                        ->values()
                        ->all();

                    return [
                        'universityPartners' => $universityPartners->toArray(),
                        'universityPartnersJson' => $universityPartnersJson,
                    ];
                });

                $universityPartners = PublicContentCache::hydrateRows(
                    UniversityPartner::class,
                    $cached['universityPartners'] ?? [],
                    ['programs' => Program::class]
                );
                $universityPartnersJson = collect($cached['universityPartnersJson'] ?? []);
            } catch (\Throwable $e) {
                report($e);
                $universityPartners = collect();
                $universityPartnersJson = collect();
            }

            $view->with([
                'universityPartners' => $universityPartners,
                'universityPartnersJson' => $universityPartnersJson,
            ]);
        });

        View::composer('sections.global-access-points', function ($view) {
            $view->with('gapSettings', safe_settings(GlobalAccessPointsSettings::class));

            if ($view->offsetExists('globalAccessPointsCountries')) {
                return;
            }

            try {
                $countries = PublicContentCache::rememberHydrated(
                    PublicContentCache::GLOBAL_ACCESS_POINTS,
                    GlobalAccessPointCountry::class,
                    function () {
                        return GlobalAccessPointCountry::query()
                            ->select('id', 'iso_numeric', 'iso2', 'name', 'sort_order')
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->get();
                    }
                );
            } catch (\Throwable $e) {
                report($e);
                $countries = collect();
            }

            $view->with('globalAccessPointsCountries', $countries);
        });

        View::composer('sections.final-cta', function ($view) {
            if ($view->offsetExists('finalCta')) {
                return;
            }

            $view->with('finalCta', safe_settings(FinalCtaSettings::class));
        });

        View::composer('sections.alumni-network', function ($view) {
            if (! $view->offsetExists('homepageChrome')) {
                $view->with('homepageChrome', safe_settings(HomepageChromeSettings::class));
            }

            if ($view->offsetExists('alumniLogos')) {
                return;
            }

            try {
                $alumniLogos = PublicContentCache::rememberHydrated(
                    PublicContentCache::ALUMNI_LOGOS,
                    PartnerLogo::class,
                    function () {
                        return PartnerLogo::select('id', 'name', 'logo_url', 'logo_url_asset_id', 'sort_order')
                            ->where('type', 'alumni')
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->get();
                    }
                );
            } catch (\Throwable $e) {
                report($e);
                $alumniLogos = collect();
            }

            $view->with('alumniLogos', $alumniLogos);
        });

        View::composer('partials.footer', function ($view) {
            if ($view->offsetExists('footerProgramCategories')) {
                return;
            }

            try {
                $footerProgramCategories = PublicContentCache::rememberHydrated(
                    PublicContentCache::FOOTER_PROGRAM_CATEGORIES,
                    ProgramCategory::class,
                    function () {
                        return ProgramCategory::select('id', 'name', 'slug', 'sort_order')
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->get();
                    }
                );
            } catch (\Throwable $e) {
                report($e);
                $footerProgramCategories = collect();
            }

            $view->with('footerProgramCategories', $footerProgramCategories);
        });

        View::composer('sections.homepage-popup', function ($view) {
            if ($view->offsetExists('homepagePopup')) {
                return;
            }

            $view->with('homepagePopup', safe_settings(HomepagePopupSettings::class));
        });

        View::composer('sections.mba-partners', function ($view) {
            if (! $view->offsetExists('partners')) {
                $partners = safe_settings(MbaMastersPartnersSettings::class);
                $partners->checklist = settings_array($partners->checklist ?? []);
                $view->with('partners', $partners);
            }

            try {
                $universityPartnerLogos = PublicContentCache::remember(
                    PublicContentCache::MLP_UNIVERSITY_LOGOS,
                    function () {
                        $partners = UniversityPartner::query()
                            ->listedInPartnerWall()
                            ->select('id', 'name', 'logo_url', 'logo_url_asset_id', 'sort_order')
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->orderBy('id')
                            ->get();

                        $assetIds = $partners->pluck('logo_url_asset_id')->filter()->unique()->values();
                        $logoUrls = $assetIds->isEmpty()
                            ? collect()
                            : MediaAsset::query()->whereIn('id', $assetIds)->pluck('url', 'id');

                        return $partners
                            ->map(fn (UniversityPartner $partner): array => [
                                'id' => (int) $partner->id,
                                'name' => trim((string) $partner->name),
                                'src' => media_url(! empty($partner->logo_url_asset_id)
                                    ? $logoUrls->get($partner->logo_url_asset_id)
                                    : $partner->logo_url),
                            ])
                            ->filter(fn (array $partner): bool => filled($partner['name']) && filled($partner['src']))
                            ->values()
                            ->all();
                    }
                );
            } catch (\Throwable $e) {
                report($e);
                $universityPartnerLogos = [];
            }

            $view->with('universityPartnerLogos', $universityPartnerLogos);
        });

        View::composer('sections.ask-quotient', function ($view) {
            if ($view->offsetExists('askQuotient')) {
                return;
            }

            $view->with('askQuotient', safe_settings(AskQuotientSettings::class));
        });

        View::composer('sections.dei-matrix', function ($view) {
            if ($view->offsetExists('deiMatrix')) {
                return;
            }

            $view->with('deiMatrix', safe_settings(DeiMatrixSettings::class));
        });

        View::composer([
            'sections.accreditations',
            'sections.upcoming-events',
            'sections.video-testimonials',
            'sections.faq',
        ], function ($view) {
            if ($view->offsetExists('homepageChrome')) {
                return;
            }

            $view->with('homepageChrome', safe_settings(HomepageChromeSettings::class));
        });

        View::composer([
            'sections.what-we-do',
            'pages.csr-community-impact',
        ], function ($view) {
            if ($view->offsetExists('whatWeDo')) {
                return;
            }

            $view->with('whatWeDo', safe_settings(WhatWeDoSettings::class));
        });

        $collectionModels = [
            Program::class,
            ProgramCategory::class,
            PartnerLogo::class,
            UniversityPartner::class,
            FacultyInsight::class,
            Event::class,
            Testimonial::class,
            Faq::class,
            Insight::class,
            MediaAsset::class,
            MediaGalleryPhoto::class,
            MediaGalleryVideo::class,
            OurStoryTimeline::class,
            OurStoryAward::class,
            OurStoryGalleryImage::class,
            OurStoryTestimonial::class,
            GupPartnerUniversity::class,
            PartnershipGalleryItem::class,
            GlobalAccessPointCountry::class,
        ];

        foreach ($collectionModels as $model) {
            $model::saved(fn () => PublicContentCache::flush());
            $model::deleted(fn () => PublicContentCache::flush());
        }
    }

    private function isAllowedUrlHost(string $host): bool
    {
        $host = strtolower((string) parse_url('//'.$host, PHP_URL_HOST));

        if ($host === '' || preg_match('/^[a-z0-9.-]+$/', $host) !== 1) {
            return false;
        }

        foreach ((array) config('app.allowed_url_hosts', []) as $allowed) {
            $allowed = strtolower(trim((string) $allowed));

            if ($allowed === '*') {
                return true;
            }

            if (str_starts_with($allowed, '*.')) {
                if (str_ends_with($host, substr($allowed, 1))) {
                    return true;
                }

                continue;
            }

            if ($host === $allowed) {
                return true;
            }
        }

        return false;
    }
}
