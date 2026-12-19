<?php

namespace App\Livewire;

use App\Models\MediaAsset;
use App\Services\MediaLibraryService;
use App\Services\LocalMediaCatalog;
use Illuminate\Pagination\LengthAwarePaginator;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;

class MediaLibraryModal extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $statePath;

    public ?string $folder = null;

    public ?int $selectedAssetId = null;

    public string $initialTab = 'browse';

    public string $tab = 'browse';

    public string $search = '';

    public ?string $folderFilter = null;

    public bool $showAllFolders = false;

    public $upload = null;

    public bool $uploading = false;

    public function mount(string $statePath, ?string $folder = null, string $initialTab = 'browse', ?int $selectedAssetId = null): void
    {
        $this->statePath = $statePath;
        $this->folder = $folder;
        $this->selectedAssetId = $selectedAssetId;
        $this->initialTab = in_array($initialTab, ['browse', 'upload'], true) ? $initialTab : 'browse';
        $this->tab = $this->initialTab;
        $this->folderFilter = null;
        $this->showAllFolders = true;
    }

    public function updatingSearch(): void
    {
        $this->resetPage(pageName: 'mediaPage');
    }

    public function updatingFolderFilter(): void
    {
        $this->resetPage(pageName: 'mediaPage');
    }

    public function updatingShowAllFolders(bool $value): void
    {
        $this->resetPage(pageName: 'mediaPage');

        if ($value) {
            $this->folderFilter = null;
        } elseif (filled($this->folder)) {
            $this->folderFilter = $this->folder;
        }
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['browse', 'upload'], true)) {
            return;
        }

        $this->tab = $tab;
    }

    public function selectAsset(int $assetId): void
    {
        $asset = app(MediaLibraryService::class)
            ->scopeLibrary(MediaAsset::query())
            ->find($assetId);

        if (! $asset || ! app(LocalMediaCatalog::class)->preview($asset->url)) {
            Notification::make()
                ->title('Asset not found or image unavailable')
                ->danger()
                ->send();

            return;
        }

        $this->selectedAssetId = $assetId;
        $this->emitSelection($asset->id);
    }

    public function selectLocalAsset(string $source, string $encodedPath): void
    {
        $path = base64_decode($encodedPath, true);
        try {
            if ($path === false) {
                throw new \RuntimeException('Invalid image path.');
            }
            $asset = app(LocalMediaCatalog::class)->select($source, $path);
            $this->selectedAssetId = $asset->id;
            $this->emitSelection($asset->id);
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Image unavailable')
                ->body('The image could not be selected. Refresh the library and try again.')
                ->danger()->send();
        }
    }

    public function saveUpload(): void
    {
        $this->validate([
            'upload' => ['required', 'image', 'max:5120'],
        ]);

        $this->uploading = true;

        try {
            $folder = $this->folder ?: 'general';
            $asset = app(MediaLibraryService::class)->store(
                $this->upload,
                $folder,
                $this->upload->getClientOriginalName(),
            );

            $reused = ! $asset->wasRecentlyCreated;

            Notification::make()
                ->title($reused
                    ? 'Image already exists in library — reusing existing asset'
                    : 'Uploaded successfully')
                ->success()
                ->send();

            $this->reset('upload');
            $this->emitSelection($asset->id);
        } catch (Throwable $e) {
            Notification::make()
                ->title('Upload failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->uploading = false;
        }
    }

    protected function emitSelection(int $assetId): void
    {
        $this->dispatch(
            'media-asset-selected',
            assetId: $assetId,
            statePath: $this->statePath,
            modalId: null,
        );

        // Close only the topmost (library) modal — not the parent Edit/Create modal underneath.
        $this->js('setTimeout(() => [...document.querySelectorAll(".fi-modal-close-btn")].at(-1)?.click(), 50)');
    }

    #[Computed]
    public function catalog(): Collection
    {
        return app(LocalMediaCatalog::class)->items();
    }

    #[Computed]
    public function folderOptions(): Collection
    {
        return $this->catalog->pluck('folder')->filter()->unique()->sort()->mapWithKeys(fn ($folder) => [$folder => $folder]);
    }

    public function render(): View
    {
        // Upload interactions do not need a full database and filesystem scan.
        if ($this->tab !== 'browse') {
            return view('livewire.media-library-modal');
        }

        $items = $this->catalog;
        if (filled($this->search)) {
            $term = mb_strtolower($this->search);
            $items = $items->filter(fn ($item) => str_contains(mb_strtolower($item->name.' '.$item->folder.' '.($item->path ?? '').' '.($item->url ?? '').' '.($item->searchText ?? '')), $term));
        }
        if (! $this->showAllFolders && filled($this->folderFilter)) {
            $items = $items->filter(fn ($item) => $item->folder === $this->folderFilter);
        }
        $items = $items->values();
        $page = max(1, (int) $this->getPage('mediaPage'));
        $assets = new LengthAwarePaginator($items->forPage($page, 24)->values(), $items->count(), 24, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'mediaPage',
        ]);

        return view('livewire.media-library-modal', ['assets' => $assets]);
    }
}
