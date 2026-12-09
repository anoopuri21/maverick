<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicMediaControllerTest extends TestCase
{
    public function test_uploaded_media_is_served_without_a_public_storage_symlink(): void
    {
        Storage::fake('public');
        config(['media.storage_disk' => 'public', 'media.storage_prefix' => 'media']);

        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/d5sAAAAASUVORK5CYII=', true);
        Storage::disk('public')->put('media/bachelor/hero.png', $image);

        $response = $this->get('/storage/media/bachelor/hero.png');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame($image, $response->streamedContent());
    }

    public function test_public_media_fallback_does_not_serve_files_outside_media_prefix(): void
    {
        Storage::fake('public');
        config(['media.storage_disk' => 'public', 'media.storage_prefix' => 'media']);
        Storage::disk('public')->put('private/secret.jpg', 'not public');

        $this->get('/storage/private/secret.jpg')->assertNotFound();
    }
}
