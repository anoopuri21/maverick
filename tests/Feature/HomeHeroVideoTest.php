<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHero;
use App\Models\User;
use App\Settings\HeroSettings;
use App\Support\HomeHeroVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeHeroVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_youtube_url_and_homepage_renders_muted_looping_embed(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

        Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.video_url', $url)
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(HeroSettings::class);
        $this->assertSame($url, app(HeroSettings::class)->video_url);
        $html = $this->heroHtml();
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&amp;mute=1&amp;loop=1&amp;playlist=dQw4w9WgXcQ', $html);
        $this->assertStringContainsString('&amp;enablejsapi=1&amp;origin=', $html);
        $this->assertStringContainsString('allow="autoplay; encrypted-media; picture-in-picture"', $html);
        $this->assertStringNotContainsString('<video ', $html);
    }

    public function test_self_hosted_mp4_and_webm_are_rendered_as_direct_videos(): void
    {
        foreach (['/storage/videos/hero.mp4?version=1', 'https://cdn.example.com/hero.webm', 'assets/videos/hero.mp4', 'videos/hero.mp4'] as $url) {
            $hero = app(HeroSettings::class);
            $hero->video_url = $url;
            $hero->save();
            $html = $this->heroHtml();
            $expected = str_starts_with($url, 'assets/') || str_starts_with($url, 'videos/') ? '/'.$url : $url;
            $this->assertStringContainsString('src="'.$expected.'"', $html);
            $this->assertStringContainsString('autoplay muted loop playsinline', $html);
            $this->assertStringNotContainsString('type="video/webm"', $html);
            $this->assertStringNotContainsString('<iframe ', $html);
        }
    }

    public function test_youtube_url_formats_and_invalid_inputs(): void
    {
        foreach ([
            'https://youtu.be/dQw4w9WgXcQ?t=5',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://m.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube.com/live/dQw4w9WgXcQ',
        ] as $url) {
            $video = HomeHeroVideo::resolve($url);
            $this->assertSame('youtube', $video['type']);
            $this->assertStringContainsString('/dQw4w9WgXcQ?', $video['url']);
        }
        foreach ([null, '', 'javascript:alert(1)', '//example.com/video.mp4', 'https://youtube.com/watch?v=invalid'] as $url) {
            $this->assertNull(HomeHeroVideo::resolve($url));
        }
    }

    public function test_invalid_video_renders_only_the_background_fallback(): void
    {
        $hero = app(HeroSettings::class);
        $hero->video_url = 'javascript:alert(1)';
        $hero->save();
        $html = $this->heroHtml();
        $this->assertStringContainsString('hero__video-fallback', $html);
        $this->assertStringNotContainsString('<video ', $html);
        $this->assertStringNotContainsString('<iframe ', $html);
    }

    private function heroHtml(): string
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~<section id="hero".*?</section>~s', $html, $matches);
        $this->assertNotEmpty($matches);

        return $matches[0];
    }
}
