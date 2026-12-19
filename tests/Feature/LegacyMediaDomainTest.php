<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegacyMediaDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_and_migration_only_rewrite_verified_image_references(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('insight-content-images/example.png', 'image');
        Schema::create('legacy_media_test', function (Blueprint $table): void {
            $table->id();
            $table->text('content');
            $table->text('payload');
        });

        $old = 'https://demo.vsinfosys.in/storage/insight-content-images/example.png';
        $relative = '/storage/insight-content-images/example.png';
        $content = '<p>Text <img src="'.$old.'?v=1"><a href="'.$old.'">link</a><img src="https://other.example/storage/example.png"></p>';
        $payload = json_encode(['image' => $old, 'nested' => ['html' => '<img src="'.$old.'">'], 'external' => 'https://other.example/example.png']);
        DB::table('legacy_media_test')->insert(['id' => 1, 'content' => $content, 'payload' => $payload]);

        $this->artisan('media:normalize-legacy-domain')->assertSuccessful();
        $this->assertSame($content, DB::table('legacy_media_test')->value('content'));
        $this->assertSame($payload, DB::table('legacy_media_test')->value('payload'));

        $this->artisan('media:normalize-legacy-domain', ['--confirm' => true])->assertSuccessful();
        $row = DB::table('legacy_media_test')->first();
        $this->assertStringContainsString('src="'.$relative.'?v=1"', $row->content);
        $this->assertStringContainsString('href="'.$old.'"', $row->content);
        $this->assertStringContainsString('https://other.example/storage/example.png', $row->content);
        $decoded = json_decode($row->payload, true);
        $this->assertSame($relative, $decoded['image']);
        $this->assertSame('<img src="'.$relative.'">', $decoded['nested']['html']);
        $this->assertSame('https://other.example/example.png', $decoded['external']);

        $this->artisan('media:normalize-legacy-domain', ['--confirm' => true])->assertSuccessful();
        $this->assertSame($row->payload, DB::table('legacy_media_test')->value('payload'));
    }

    public function test_missing_images_remain_unchanged_and_are_reported(): void
    {
        Storage::fake('public');
        Schema::create('legacy_media_test', function (Blueprint $table): void {
            $table->id();
            $table->text('content');
        });
        $old = 'https://demo.vsinfosys.in/storage/missing.png';
        DB::table('legacy_media_test')->insert(['content' => '<img src="'.$old.'">']);

        $this->artisan('media:normalize-legacy-domain', ['--confirm' => true])->assertFailed();
        $this->assertSame('<img src="'.$old.'">', DB::table('legacy_media_test')->value('content'));
    }

    public function test_public_disk_generates_domain_independent_urls(): void
    {
        $this->assertSame('/storage/insight-content-images/example.png', Storage::disk('public')->url('insight-content-images/example.png'));
    }
}
