<?php

namespace App\Http\Controllers;

use App\Models\PartnerLogo;
use App\Settings\AccreditationCinematicSettings;
use App\Settings\AccreditationsSeoSettings;
use App\Settings\AccreditationsPageSettings;
use App\Support\PublicContentCache;

class AccreditationController extends Controller
{
    public function index()
    {
        $cinematicSettings = safe_settings(AccreditationCinematicSettings::class);
        $cached = PublicContentCache::remember(PublicContentCache::ACCREDITATIONS, function () {
            $accreditationLogos = PartnerLogo::select('id', 'name', 'logo_url', 'logo_url_asset_id', 'type', 'sort_order')
                ->whereIn('type', ['accreditation', 'recognition'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            $awardLogos = PublicContentCache::serializeRows(
                PartnerLogo::select('id', 'name', 'logo_url', 'logo_url_asset_id', 'type', 'description', 'sort_order')
                    ->where('type', 'award')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get()
            );

            return [
                'accreditationLogos' => $accreditationLogos->toArray(),
                // serializeRows() already returns a plain array.
                'awardLogos' => $awardLogos,
            ];
        });

        return view('pages.accreditations', [
            'accreditationsPage' => safe_settings(AccreditationsPageSettings::class),
            'accreditationLogos' => PublicContentCache::hydrateRows(PartnerLogo::class, $cached['accreditationLogos'] ?? []),
            'awardLogos' => PublicContentCache::hydrateRows(PartnerLogo::class, $cached['awardLogos'] ?? []),
            'cinematicSettings' => $cinematicSettings,
            'accreditationsSeo' => safe_settings(AccreditationsSeoSettings::class),
        ]);
    }
}
