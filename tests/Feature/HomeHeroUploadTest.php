<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHero;
use App\Models\User;
use App\Settings\HeroSettings;
use App\Support\HeroVideoStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class HomeHeroUploadTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'hero-videos/11111111-1111-4111-8111-111111111111.mp4';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_can_replace_an_uploaded_video_and_old_file_is_removed(): void
    {
        $this->setVideo('/storage/'.self::OLD);
        Storage::disk('public')->put(self::OLD, 'old');
        $admin = User::factory()->create(['is_admin' => true]);

        $component = Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.video_source', 'upload')
            // FilePond removes the current single-file selection before uploading a replacement.
            ->set('data.video_upload', [])
            ->set('data.video_upload', UploadedFile::fake()->createWithContent('hero.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"))
            ->call('save');
        $this->assertSame([], $component->errors()->messages());

        app()->forgetInstance(HeroSettings::class);
        $url = app(HeroSettings::class)->video_url;
        $path = HeroVideoStorage::pathFromUrl($url);
        $this->assertNotNull($path);
        $this->assertNotSame(self::OLD, $path);
        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertMissing(self::OLD);
        $this->get('/')->assertOk()->assertSee('src="'.$url.'"', false)->assertSee('autoplay muted loop playsinline', false);
    }

    public function test_switching_to_url_deletes_only_the_old_managed_upload(): void
    {
        $this->setVideo('/storage/'.self::OLD);
        Storage::disk('public')->put(self::OLD, 'old');
        Storage::disk('public')->put('other/video.mp4', 'keep');
        $admin = User::factory()->create(['is_admin' => true]);
        Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.video_source', 'url')
            ->set('data.video_url', 'https://cdn.example.com/hero.mp4')
            ->call('save')->assertHasNoErrors();

        app()->forgetInstance(HeroSettings::class);
        $this->assertSame('https://cdn.example.com/hero.mp4', app(HeroSettings::class)->video_url);
        Storage::disk('public')->assertMissing(self::OLD);
        Storage::disk('public')->assertExists('other/video.mp4');
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~<section id="hero".*?</section>~s', $html, $matches);
        $this->assertNotEmpty($matches);
        $this->assertStringContainsString('src="https://cdn.example.com/hero.mp4"', $matches[0]);
        $this->assertStringNotContainsString('type="video/webm"', $matches[0]);
    }

    public function test_failed_save_preserves_the_existing_video(): void
    {
        $this->setVideo('/storage/'.self::OLD);
        Storage::disk('public')->put(self::OLD, 'old');
        $admin = User::factory()->create(['is_admin' => true]);
        Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.video_source', 'upload')
            ->set('data.video_upload', null)
            ->call('save')->assertHasErrors();
        app()->forgetInstance(HeroSettings::class);
        $this->assertSame('/storage/'.self::OLD, app(HeroSettings::class)->video_url);
        Storage::disk('public')->assertExists(self::OLD);
    }

    public function test_saving_without_replacing_the_upload_keeps_it(): void
    {
        $this->setVideo('/storage/'.self::OLD);
        Storage::disk('public')->put(self::OLD, 'old');
        $admin = User::factory()->create(['is_admin' => true]);
        Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.eyebrow', 'Updated heading')
            ->call('save')->assertHasNoErrors();
        app()->forgetInstance(HeroSettings::class);
        $this->assertSame('/storage/'.self::OLD, app(HeroSettings::class)->video_url);
        Storage::disk('public')->assertExists(self::OLD);
    }

    public function test_cleanup_never_deletes_external_or_unmanaged_paths(): void
    {
        Storage::disk('public')->put(self::OLD, 'old');
        Storage::disk('public')->put('other/video.mp4', 'keep');
        foreach (['/storage/other/video.mp4', 'https://example.com/storage/'.self::OLD, '/storage/hero-videos/../other/video.mp4'] as $url) {
            HeroVideoStorage::deletePrevious($url, null);
        }
        Storage::disk('public')->assertExists(self::OLD);
        Storage::disk('public')->assertExists('other/video.mp4');
    }

    public function test_temporary_upload_rules_preserve_image_limit_and_restrict_videos_to_admins(): void
    {
        $rules = config('livewire.temporary_file_upload.rules');
        $video = UploadedFile::fake()->create('video.mp4', 100, 'video/mp4');
        $this->assertTrue(Validator::make(['file' => $video], ['file' => $rules])->fails());
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->assertTrue(Validator::make(['file' => $video], ['file' => $rules])->passes());
        $oversized = UploadedFile::fake()->create('video.mp4', 51201, 'video/mp4');
        $this->assertTrue(Validator::make(['file' => $oversized], ['file' => $rules])->fails());
        $image = UploadedFile::fake()->image('image.png')->size(5121);
        $this->assertTrue(Validator::make(['file' => $image], ['file' => $rules])->fails());
    }

    public function test_filename_generation_rejects_unexpected_mime_types(): void
    {
        $this->assertStringEndsWith('.mp4', HeroVideoStorage::filename('video/mp4'));
        $this->assertStringEndsWith('.webm', HeroVideoStorage::filename('video/webm'));
        $this->expectException(\InvalidArgumentException::class);
        HeroVideoStorage::filename('application/octet-stream');
    }

    public function test_livewire_upload_endpoint_accepts_admin_video_and_rejects_non_admin_video(): void
    {
        Storage::fake('tmp-for-tests');
        $url = app(\Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl::class)->forLocal();
        $this->postJson($url, ['files' => [UploadedFile::fake()->create('hero.mp4', 10, 'video/mp4')]])
            ->assertUnprocessable();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->postJson($url, ['files' => [UploadedFile::fake()->create('hero.mp4', 10, 'video/mp4')]])
            ->assertOk()->assertJsonStructure(['paths']);
    }

    private function setVideo(?string $url): void
    {
        $settings = app(HeroSettings::class);
        $settings->video_url = $url;
        $settings->save();
    }
}
