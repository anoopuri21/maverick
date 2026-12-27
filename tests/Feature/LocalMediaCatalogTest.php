<?php

namespace Tests\Feature;

use App\Filament\Tables\Columns\MediaImageColumn;
use App\Livewire\MediaLibraryModal;
use App\Models\MediaAsset;
use App\Services\LocalMediaCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMediaCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_picker_discovers_public_files_without_registering_them_until_selection(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('insight-content-images/example.png', 'image');
        Storage::disk('public')->put('livewire-tmp/secret.png', 'temporary');
        Storage::disk('public')->put('.private/hidden.png', 'hidden');
        $folder = public_path('assets/catalog-test-'.uniqid());
        mkdir($folder, 0755, true);
        file_put_contents($folder.'/example asset.jpg', 'image');
        $assetPath = basename($folder).'/example asset.jpg';

        try {
            $initialCount = MediaAsset::query()->count();
            $catalog = app(LocalMediaCatalog::class);
            $items = $catalog->items();
            $this->assertTrue($items->contains(fn ($item) => $item->url === '/storage/insight-content-images/example.png'));
            $this->assertTrue($items->contains(fn ($item) => $item->url === '/assets/'.basename($folder).'/example%20asset.jpg'));
            $this->assertFalse($items->contains(fn ($item) => str_contains($item->url ?? '', 'livewire-tmp')));
            $this->assertFalse($items->contains(fn ($item) => str_contains($item->url ?? '', '.private')));
            $this->assertSame($initialCount, MediaAsset::query()->count());

            Livewire::test(MediaLibraryModal::class, ['statePath' => 'data.image_asset_id', 'folder' => 'other'])
                ->assertSet('showAllFolders', true)
                ->set('search', 'example asset')
                ->assertSee('example asset.jpg')
                ->assertDontSee('example.png')
                ->set('search', '')
                ->set('showAllFolders', false)
                ->set('folderFilter', 'storage/insight-content-images')
                ->assertSee('example.png')
                ->assertDontSee('example asset.jpg');
            $this->assertSame($initialCount, MediaAsset::query()->count());

            $storageAsset = $catalog->select('storage', 'insight-content-images/example.png');
            $this->assertNull($storageAsset->storage_path);
            $this->assertCount(1, $catalog->items()->filter(fn ($item) => $item->url === $storageAsset->url));
            $storageAsset->forceDelete();
            Storage::disk('public')->assertExists('insight-content-images/example.png');

            $selected = $catalog->select('assets', $assetPath);
            $this->assertNull($selected->storage_path);
            $this->assertSame($selected->id, $catalog->select('assets', $assetPath)->id);
            $this->assertCount(1, $catalog->items()->filter(fn ($item) => $item->url === $selected->url));
            $selected->forceDelete();
            $this->assertFileExists($folder.'/example asset.jpg');
        } finally {
            @unlink($folder.'/example asset.jpg');
            @rmdir($folder);
        }
    }

    public function test_local_previews_missing_files_and_external_urls(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/cover.jpg', 'image');
        $column = MediaImageColumn::make('url');
        $this->assertSame('/storage/media/cover.jpg', $column->getImageUrl('/storage/media/cover.jpg'));
        $this->assertSame('/storage/media/cover.jpg', $column->getImageUrl('media/cover.jpg'));
        $this->assertSame('https://cdn.example.com/image.jpg', $column->getImageUrl('https://cdn.example.com/image.jpg'));
        $this->assertNull($column->getImageUrl('/storage/missing.jpg'));
        $this->assertStringStartsWith('data:image/svg+xml,', $column->getDefaultImageUrl());
        $catalog = app(LocalMediaCatalog::class);
        $this->assertNull($catalog->preview('data:text/html,<script>alert(1)</script>'));
        $this->assertNull($catalog->preview('blob:https://example.com/id'));

        MediaAsset::create(['hash' => str_repeat('a', 64), 'url' => '/storage/missing.jpg', 'folder' => 'media', 'disk_env' => 'self-hosted']);
        MediaAsset::create(['hash' => str_repeat('b', 64), 'url' => 'https://cdn.example.com/image.jpg', 'folder' => 'legacy', 'disk_env' => 'shared']);
        $items = app(LocalMediaCatalog::class)->items();
        $this->assertTrue($items->contains(fn ($item) => $item->folder === 'media' && $item->missing));
        $this->assertTrue($items->contains(fn ($item) => $item->url === 'https://cdn.example.com/image.jpg' && ! $item->missing));
    }

    public function test_registered_storage_paths_do_not_appear_twice_when_url_is_absolute(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/example.jpg', 'image');
        MediaAsset::create([
            'hash' => str_repeat('c', 64), 'original_name' => 'example.jpg',
            'url' => 'https://example.com/storage/media/example.jpg', 'folder' => 'media',
            'storage_disk' => 'public', 'storage_path' => 'media/example.jpg', 'disk_env' => 'self-hosted',
        ]);

        $items = app(LocalMediaCatalog::class)->items()->filter(fn ($item) => $item->name === 'example.jpg');
        $this->assertCount(1, $items);
    }

    public function test_selecting_a_discovered_file_registers_and_dispatches_the_asset(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('editor/selected.png', 'image');
        $url = '/storage/editor/selected.png';
        $this->assertDatabaseMissing('media_assets', ['url' => $url]);

        Livewire::test(MediaLibraryModal::class, ['statePath' => 'data.image_asset_id'])
            ->call('selectLocalAsset', 'storage', base64_encode('editor/selected.png'))
            ->assertDispatched('media-asset-selected');

        $this->assertDatabaseHas('media_assets', ['url' => $url, 'disk_env' => 'local-reference', 'storage_path' => null]);
        Storage::disk('public')->assertExists('editor/selected.png');
    }

    public function test_upload_tab_does_not_scan_the_catalog(): void
    {
        $this->mock(LocalMediaCatalog::class)->shouldNotReceive('items');
        Livewire::test(MediaLibraryModal::class, [
            'statePath' => 'data.image_asset_id', 'initialTab' => 'upload',
        ])->assertSee('Upload & Select', false);
    }

    public function test_selection_rejects_traversal_and_symlinks(): void
    {
        Storage::fake('public');
        $catalog = app(LocalMediaCatalog::class);
        $this->assertNull($catalog->file('storage', '../private/image.png'));
        $this->assertNull($catalog->file('unknown', 'image.png'));
        $this->assertNull($catalog->file('assets', '.hidden.png'));
        Storage::disk('public')->put('original.png', 'image');
        $link = Storage::disk('public')->path('link.png');
        if (symlink(Storage::disk('public')->path('original.png'), $link)) {
            $this->assertNull($catalog->file('storage', 'link.png'));
            unlink($link);
        }
        $this->expectException(\RuntimeException::class);
        $catalog->select('storage', '../private/image.png');
    }
}
