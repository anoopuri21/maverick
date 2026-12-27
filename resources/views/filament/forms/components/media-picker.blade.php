@php
    $statePath = $getStatePath();
    $state = $getState();
    $hasAssetReference = ! empty($state);
    $asset = $hasAssetReference ? \App\Models\MediaAsset::query()->find($state) : null;
    $missingAsset = $hasAssetReference && ! $asset;
    $urlField = $getUrlField();
    $urlStatePath = null;
    $fallbackUrl = null;

    if (filled($urlField)) {
        $urlStatePath = str_contains($statePath, '.')
            ? \Illuminate\Support\Str::beforeLast($statePath, '.').'.'.$urlField
            : $urlField;

        // Prefer sibling form state (typed URL) over record / livewire path guessing.
        $fallbackUrl = data_get($field->getContainer()->getRawState(), $urlField);

        if (! $missingAsset && ! $asset && blank($fallbackUrl) && method_exists($field, 'getRecord')) {
            $fallbackUrl = data_get($field->getRecord(), $urlField);
        }

        if (! $missingAsset && ! $asset && blank($fallbackUrl)) {
            $livewire = $getLivewire();
            $formData = is_array($livewire->data ?? null) ? $livewire->data : [];
            $fallbackUrl = data_get($formData, $urlField)
                ?? data_get($formData, $urlStatePath);
        }
    }

    if ($missingAsset) {
        // Keep the Clear action available, but never preview a stale URL from
        // an asset reference that no longer resolves.
        $fallbackUrl = null;
    }

    $previewUrl = app(\App\Services\LocalMediaCatalog::class)->preview($asset?->url ?: $fallbackUrl);
    $hasMedia = $asset || filled($fallbackUrl) || $missingAsset;
    $clearAction = "\$set('{$statePath}', null)";
    if ($urlStatePath) {
        $clearAction .= "; \$set('{$urlStatePath}', null)";
    }
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        wire:key="media-picker-{{ $statePath }}-{{ $state ?? 'empty' }}-{{ filled($fallbackUrl) ? md5((string) $fallbackUrl) : 'nourl' }}"
        x-data
        x-on:media-asset-selected.window="
            if ($event.detail.statePath === @js($statePath)) {
                $wire.set(@js($statePath), $event.detail.assetId);
            }
        "
        class="fi-fo-media-picker space-y-3"
    >
        @if ($hasMedia)
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-white/5">
                <div x-data="{ broken: {{ $previewUrl ? 'false' : 'true' }} }" class="h-16 w-16 shrink-0">
                    @if ($previewUrl)
                        <img src="{{ $previewUrl }}" alt="{{ $asset?->original_name ?: 'Selected media' }}"
                             x-show="!broken" x-on:error="broken = true"
                             class="h-16 w-16 rounded-lg object-cover ring-1 ring-gray-950/5 dark:ring-white/10" />
                    @endif
                    <span x-show="broken" class="flex h-16 w-16 items-center justify-center rounded-lg bg-gray-100 p-1 text-center text-xs text-gray-600">Image unavailable</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-gray-950 dark:text-white">
                        {{ $asset?->original_name ?: ($missingAsset ? 'Image unavailable' : 'Current image') }}
                    </p>
                    @if ($asset?->folder)
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            {{ $asset->folder }}
                        </p>
                    @elseif (! $asset && filled($fallbackUrl))
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            Saved URL (no library asset linked)
                        </p>
                    @endif
                </div>
                <x-filament::button
                    color="gray"
                    size="sm"
                    type="button"
                    wire:click="{{ $clearAction }}"
                >
                    Clear
                </x-filament::button>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-6 text-center dark:border-white/10 dark:bg-white/5">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    No image selected
                </p>
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            <x-filament::button
                color="gray"
                size="sm"
                type="button"
                icon="heroicon-m-photo"
                wire:click="mountFormComponentAction('{{ $statePath }}', 'chooseFromLibrary')"
            >
                Choose from Library
            </x-filament::button>

            <x-filament::button
                color="primary"
                size="sm"
                type="button"
                icon="heroicon-m-arrow-up-tray"
                wire:click="mountFormComponentAction('{{ $statePath }}', 'uploadNew')"
            >
                Upload New
            </x-filament::button>
        </div>
    </div>
</x-dynamic-component>
