<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BachelorLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_bachelor_landing_page_is_server_rendered_at_its_approved_url(): void
    {
        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk();
        $response->assertSee('<title>Bachelor’s Degrees in UAE &amp; GCC | Maverick Business Academy</title>', false);
        $response->assertSee('rel="canonical" href="'.route('bachelor-landing-page').'"', false);
        $response->assertSee('Bachelor’s degree routes for students in the UAE and GCC', false);
        $response->assertSee('id="catalogueTable"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="phone"', false);
        $response->assertSee('name="country"', false);
        $response->assertSee('name="program"', false);
        $response->assertSee('name="start_timeline"', false);
        $response->assertDontSee('name="programme"', false);
        $response->assertDontSee('name="qualification"', false);
        $response->assertSee('assets/css/bachelor-landing-motion.css', false);
        $response->assertSee('assets/js/bachelor-landing-motion.js', false);
    }

    public function test_legacy_static_asset_url_redirects_permanently_to_the_canonical_page(): void
    {
        $this->get('/assets/bachelor-landing-page.html')
            ->assertStatus(301)
            ->assertRedirect(route('bachelor-landing-page'));
    }
}
