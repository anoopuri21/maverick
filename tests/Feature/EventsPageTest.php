<?php

namespace Tests\Feature;

use App\Mail\FormAutoReplyMail;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\FakesRecaptcha;
use Tests\TestCase;

class EventsPageTest extends TestCase
{
    use FakesRecaptcha;

    use RefreshDatabase;

    public function test_events_listing_page_loads_successfully()
    {
        Event::create([
            'title' => 'Global Leadership Masterclass',
            'event_type' => 'Masterclass',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_start_time' => '10:00 AM',
            'event_end_time' => '01:00 PM',
            'location' => 'London, UK',
            'description' => 'Join us for a global leadership summit.',
            'is_active' => true,
        ]);

        $response = $this->get(route('events'));

        $response->assertStatus(200);
        $response->assertSee('Global Leadership Masterclass');
        $response->assertSee('Masterclass');
        $response->assertSee('10:00 AM - 01:00 PM');
        $response->assertSee('London, UK');
        $response->assertSee('Upcoming Events');
        $response->assertSee('Past Events');
    }

    public function test_event_images_support_storage_urls_legacy_paths_and_external_urls(): void
    {
        $event = Event::create([
            'title' => 'Event with images',
            'event_date' => now()->addDay()->toDateString(),
            'display_image' => '/storage/media/cloudinary/cover.jpg',
            'gallery_images' => [
                ['url' => '/storage/media/cloudinary/gallery.jpg'],
                ['url' => 'storage/media/gallery-2.jpg'],
                ['url' => 'events/legacy.jpg'],
                ['url' => 'https://example.com/external.jpg'],
            ],
            'is_active' => true,
        ]);

        $cover = asset('storage/media/cloudinary/cover.jpg');
        $gallery = [
            asset('storage/media/cloudinary/gallery.jpg'),
            asset('storage/media/gallery-2.jpg'),
            asset('storage/events/legacy.jpg'),
            'https://example.com/external.jpg',
        ];

        $this->assertSame($cover, $event->display_image_url);
        $this->assertSame($gallery, $event->gallery_image_urls);

        $this->get(route('events'))->assertOk()->assertSee($cover);
        $detail = $this->get(route('events.show', $event->slug))->assertOk()->assertSee($cover);
        foreach ($gallery as $url) {
            $detail->assertSee($url);
        }
        $detail->assertDontSee('/storage/storage/');

        $event->display_image = 'events/legacy-cover.jpg';
        $this->assertSame(asset('storage/events/legacy-cover.jpg'), $event->display_image_url);
        $event->display_image = 'https://example.com/cover.jpg';
        $this->assertSame('https://example.com/cover.jpg', $event->display_image_url);
    }

    public function test_events_ajax_infinite_load_returns_json()
    {
        for ($i = 1; $i <= 15; $i++) {
            Event::create([
                'title' => "Past Event Number $i",
                'event_date' => now()->subDays($i)->toDateString(),
                'is_active' => true,
            ]);
        }

        $response = $this->getJson(route('events', ['type' => 'past', 'offset' => 10]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'html',
            'has_more',
            'next_offset',
            'total',
        ]);

        $data = $response->json();
        $this->assertFalse($data['has_more']);
        $this->assertEquals(15, $data['next_offset']);
        $this->assertEquals(15, $data['total']);
    }

    public function test_events_ajax_clamps_a_negative_offset(): void
    {
        Event::create([
            'title' => 'Future Event',
            'event_date' => now()->addDay()->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->getJson(route('events', ['offset' => -10]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('next_offset'));
        $this->assertStringContainsString('Future Event', $response->json('html'));
    }

    public function test_event_detail_page_loads_with_gallery_and_videos()
    {
        $event = Event::create([
            'title' => 'Past Executive Forum 2025',
            'event_type' => 'Forum',
            'event_date' => now()->subMonth()->toDateString(),
            'event_start_time' => '02:00 PM',
            'event_end_time' => '05:00 PM',
            'location' => 'Dubai, UAE',
            'description' => 'A successful past executive networking event.',
            'display_image' => 'https://images.pexels.com/photos/2774556/pexels-photo-2774556.jpeg',
            'gallery_images' => [
                'https://images.pexels.com/photos/1181406/pexels-photo-1181406.jpeg',
                'https://images.pexels.com/photos/1181407/pexels-photo-1181407.jpeg',
            ],
            'gallery_videos' => [
                ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Keynote Opening Session'],
            ],
            'is_active' => true,
        ]);

        $response = $this->get(route('events.show', $event->slug));

        $response->assertStatus(200);
        $response->assertSee('Past Executive Forum 2025');
        $response->assertSee('Forum');
        $response->assertSee('02:00 PM - 05:00 PM');
        $response->assertSee('Dubai, UAE');
        $response->assertSee('Photo');
        $response->assertSee('2 Photos');
        $response->assertSee('Video');
        $response->assertSee('Keynote Opening Session');
        $response->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ');
        $response->assertSee('More Events');
    }

    public function test_empty_fields_do_not_throw_errors_or_render_empty_sections()
    {
        $event = Event::create([
            'title' => 'Minimal Event',
            'event_date' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->get(route('events.show', $event->slug));

        $response->assertStatus(200);
        $response->assertSee('Minimal Event');
        $response->assertDontSee('Photo Gallery');
        $response->assertDontSee('Video Gallery');
    }

    public function test_event_registration_page_loads_and_submits_successfully_with_checkboxes()
    {
        $event = Event::create([
            'title' => 'Generative AI 2.0 Masterclass',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_start_time' => '10:00 AM',
            'event_end_time' => '02:00 PM',
            'location' => 'Grand Mercure Hotel, Dubai',
            'registration_fields' => [
                [
                    'label' => 'Company Name',
                    'type' => 'text',
                    'is_required' => true,
                ],
                [
                    'label' => 'Topics of Interest',
                    'type' => 'checkbox',
                    'options' => ['Generative AI', 'Prompt Engineering', 'LLM Fine-Tuning'],
                    'is_required' => true,
                ],
            ],
            'is_active' => true,
        ]);

        config([
            'services.recaptcha.enabled' => true,
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);
        $getRes = $this->get(route('events.register', $event->slug));
        $getRes->assertStatus(200);
        $getRes->assertSee('class="g-recaptcha" data-sitekey="test-site-key"', false);
        $getRes->assertSee('Registration Form – Generative AI 2.0 Masterclass');
        $getRes->assertSee('Company Name');
        $getRes->assertSee('Topics of Interest');
        $getRes->assertSee('Prompt Engineering');

        Mail::fake();
        $this->fakeRecaptcha();
        $previousPage = route('events.register', $event->slug);
        $postRes = $this->from($previousPage)->post(route('events.register.submit', $event->slug), [
            'name' => 'Anoop Puri',
            'phone' => '+971500000000',
            'email' => 'puri.anoop21@gmail.com',
            'guest_count' => 'Single',
            'attending_masterclass' => "Yes, I'll be there",
            'custom_0' => 'Alutions FZE',
            'custom_1' => ['Generative AI', 'LLM Fine-Tuning'],
            'g-recaptcha-response' => 'test-token',
        ]);

        $postRes->assertRedirectToRoute('thank-you');
        $postRes->assertSessionHas('thank_you_previous_url', $previousPage);
        Mail::assertNotSent(FormAutoReplyMail::class);
    }

    public function test_event_ajax_registration_uses_clean_thank_you_url_and_flashes_previous_page(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $event = Event::create([
            'title' => 'AJAX registration event',
            'event_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $previousPage = route('events.register', $event->slug);
        $response = $this->from($previousPage)->postJson(route('events.register.submit', $event->slug), [
            'name' => 'Test Registrant',
            'email' => 'registrant@example.com',
            'phone' => '+971500000000',
            'guest_count' => 'Single',
            'attending_masterclass' => 'Yes',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk();
        $response->assertJsonPath('redirect_url', route('thank-you'));
        $response->assertSessionHas('thank_you_previous_url', $previousPage);
    }

    public function test_event_with_string_gallery_images_can_be_hydrated_and_rendered_without_error()
    {
        $event = Event::create([
            'title' => 'Legacy Gallery Event',
            'event_date' => now()->subDay()->toDateString(),
            'gallery_images' => [
                'https://images.pexels.com/photos/1181406/pexels-photo-1181406.jpeg',
            ],
            'gallery_videos' => [
                'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ],
            'is_active' => true,
        ]);

        $response = $this->get(route('events.show', $event->slug));
        $response->assertStatus(200);
        $response->assertSee('Legacy Gallery Event');
        $response->assertSee('https://images.pexels.com/photos/1181406/pexels-photo-1181406.jpeg');

        $editPage = new \App\Filament\Resources\EventResource\Pages\EditEvent();
        $refMethod = new \ReflectionMethod($editPage, 'mutateFormDataBeforeFill');
        $refMethod->setAccessible(true);

        $hydratedData = $refMethod->invoke($editPage, $event->attributesToArray());

        $this->assertIsArray($hydratedData['gallery_images'][0]);
        $this->assertEquals('https://images.pexels.com/photos/1181406/pexels-photo-1181406.jpeg', $hydratedData['gallery_images'][0]['url']);
        $this->assertIsArray($hydratedData['gallery_videos'][0]);
        $this->assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $hydratedData['gallery_videos'][0]['url']);
    }

    public function test_repeater_state_normalizer_handles_all_data_types()
    {
        $transform = fn ($item) => is_string($item) ? ['url' => $item] : (is_array($item) ? $item : null);

        // Case 1: null
        $this->assertEquals([], \App\Filament\Resources\EventResource::normalizeRepeaterState(null, $transform));

        // Case 2: raw string
        $this->assertEquals([['url' => 'https://example.com/a.jpg']], \App\Filament\Resources\EventResource::normalizeRepeaterState('https://example.com/a.jpg', $transform));

        // Case 3: JSON array string
        $this->assertEquals([['url' => 'https://example.com/b.jpg']], \App\Filament\Resources\EventResource::normalizeRepeaterState('["https://example.com/b.jpg"]', $transform));

        // Case 4: Array of strings
        $this->assertEquals([['url' => 'https://example.com/c.jpg']], \App\Filament\Resources\EventResource::normalizeRepeaterState(['https://example.com/c.jpg'], $transform));

        // Case 5: Standard associative array
        $this->assertEquals([['url' => 'https://example.com/d.jpg']], \App\Filament\Resources\EventResource::normalizeRepeaterState([['url' => 'https://example.com/d.jpg']], $transform));
    }

    public function test_invalid_recaptcha_blocks_event_registration_mail(): void
    {
        Mail::fake();
        $event = Event::create([
            'title' => 'CAPTCHA verification event',
            'event_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);
        $this->fakeRecaptcha(false);

        $response = $this->from(route('events.register', $event->slug))
            ->post(route('events.register.submit', $event->slug), [
                'name' => 'Invalid CAPTCHA',
                'email' => 'invalid@example.com',
                'phone' => '+971500000000',
                'guest_count' => 'Single',
                'attending_masterclass' => 'Yes',
                'g-recaptcha-response' => 'invalid-token',
            ]);

        $response->assertSessionHasErrors('recaptcha');
        Mail::assertNothingSent();
    }

    public function test_event_registration_page_displays_flash_error(): void
    {
        $event = Event::create([
            'title' => 'Flash Error Event',
            'event_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->withSession(['error' => 'We could not send your registration right now.'])
            ->get(route('events.register', $event->slug));

        $response->assertOk();
        $response->assertSee('We could not send your registration right now.');
        $response->assertSee('class="er-alert-error"', false);
    }
}
