<?php

namespace App\Filament\Tables\Columns;

use App\Services\LocalMediaCatalog;
use Filament\Tables\Columns\ImageColumn;

/** Image URLs may be root-relative, unlike Filament's disk-relative states. */
class MediaImageColumn extends ImageColumn
{
    public function getImageUrl(?string $state = null): ?string
    {
        return app(LocalMediaCatalog::class)->preview($state);
    }

    public function getDefaultImageUrl(): ?string
    {
        return parent::getDefaultImageUrl() ?: 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" rx="8" fill="#e5e7eb"/><path d="M16 58l15-16 9 9 8-8 16 15M26 26h.1" fill="none" stroke="#6b7280" stroke-width="4" stroke-linecap="round"/><text x="40" y="72" text-anchor="middle" font-size="9" fill="#374151">No image</text></svg>');
    }
}
