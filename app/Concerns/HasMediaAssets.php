<?php

namespace App\Concerns;

use App\Models\MediaAsset;

/**
 * Convention-based media asset resolution for Eloquent models.
 *
 * For a field named "image_url", the model may have an "image_url_asset_id"
 * column pointing to a MediaAsset. getMediaUrl() prefers the asset URL and
 * falls back to the legacy denormalized column only when no asset is referenced.
 * Zero per-model configuration;
 * supports any number of media fields per model. Not for Spatie Settings.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasMediaAssets
{
    /** @var array<string, MediaAsset|null> */
    protected array $resolvedMediaAssets = [];

    public function getMediaUrl(string $fieldName): ?string
    {
        $assetId = $this->getAttribute("{$fieldName}_asset_id");
        $asset = $this->mediaAsset($fieldName);

        if ($asset) {
            return $asset->url;
        }

        // A missing or soft-deleted referenced asset must not resurrect a
        // stale denormalized URL. Legacy URL-only records remain supported.
        if (! empty($assetId)) {
            return null;
        }

        return $this->getAttribute($fieldName);
    }

    public function mediaAsset(string $fieldName): ?MediaAsset
    {
        $assetId = $this->getAttribute("{$fieldName}_asset_id");
        $cacheKey = $fieldName.'|'.(string) $assetId;

        if (array_key_exists($cacheKey, $this->resolvedMediaAssets)) {
            return $this->resolvedMediaAssets[$cacheKey];
        }

        return $this->resolvedMediaAssets[$cacheKey] = $assetId
            ? MediaAsset::query()->find($assetId)
            : null;
    }
}
