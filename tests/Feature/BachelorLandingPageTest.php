<?php

namespace Tests\Feature;

use App\Filament\Pages\BachelorLandingPage\ManageContent;
use App\Models\GupPartnerUniversity;
use App\Models\MediaAsset;
use App\Models\OurStoryTestimonial;
use App\Models\PartnerLogo;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Models\UniversityPartner;
use App\Models\User;
use App\Settings\BachelorLandingPageSettings;
use App\Settings\BachelorLandingSeoSettings;
use App\Settings\MbaMastersTestimonialsSettings;
use App\Settings\VoicesTestimonialsSettings;
use App\Support\TestimonialPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BachelorLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_bachelor_landing_page_is_server_rendered_at_its_approved_url(): void
    {
        PartnerLogo::create([
            'name' => 'Test Accreditation',
            'logo_url' => 'https://example.test/accreditation.svg',
            'type' => 'accreditation',
            'is_active' => true,
        ]);
        GupPartnerUniversity::create([
            'slug' => 'rbs',
            'name' => 'Rushford Business School',
            'abbreviation' => 'RBS',
            'country' => 'Switzerland',
            'logo_url' => 'https://example.test/rushford.svg',
            'is_active' => true,
        ]);
        GupPartnerUniversity::create([
            'slug' => 'gau',
            'name' => 'Girne American University',
            'abbreviation' => 'GAU',
            'country' => 'North Cyprus',
            'logo_url' => 'https://example.test/gau.svg',
            'is_active' => true,
        ]);
        GupPartnerUniversity::create([
            'slug' => 'uws',
            'name' => 'University of the West of Scotland',
            'abbreviation' => 'UWS',
            'country' => 'United Kingdom',
            'logo_url' => 'https://example.test/uws.svg',
            'is_active' => true,
        ]);
        OurStoryTestimonial::create([
            'name' => 'Bachelor page testimonial',
            'testimonial' => 'A test quote for the shared testimonial component.',
            'pages' => [TestimonialPages::MBA_MASTERS_LANDING],
            'is_active' => true,
        ]);
        OurStoryTestimonial::create([
            'name' => 'Another Bachelor page testimonial',
            'testimonial' => 'A second quote confirms the carousel controls render.',
            'pages' => [TestimonialPages::MBA_MASTERS_LANDING],
            'is_active' => true,
        ]);
        $mbaTestimonials = app(MbaMastersTestimonialsSettings::class);
        $mbaTestimonials->show_section = true;
        $mbaTestimonials->save();
        $globalTestimonials = app(VoicesTestimonialsSettings::class);
        $globalTestimonials->show_section = true;
        $globalTestimonials->save();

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
        $response->assertDontSee('assets/css/main.css', false);
        $response->assertSee('assets/css/bachelor-landing-shared.css', false);
        $response->assertSee('assets/css/voices-testimonials.css', false);
        $response->assertSee('assets/css/bachelor-landing-responsive.css', false);
        $response->assertSee('assets/js/voices-testimonials.js', false);
        $response->assertSee('id="accreditations"', false);
        $response->assertSee('data-bachelor-logo-slider', false);
        $response->assertSee('src="https://example.test/rushford.svg" alt="Rushford Business School logo"', false);
        $response->assertSee('src="https://example.test/gau.svg" alt="Girne American University logo"', false);
        $response->assertSee('src="https://example.test/uws.svg" alt="University of the West of Scotland logo"', false);
        $response->assertSee('partners-university-grid', false);
        $response->assertSee('partners-orbit__ring--blue', false);
        $response->assertSee('partners-orbit__ring--red', false);
        $response->assertSame(4, substr_count($response->getContent(), 'partner-university-card reveal card-3d'));
        $response->assertDontSee('accred-card reveal card-3d', false);
        $response->assertSee('A test quote for the shared testimonial component.', false);
        $response->assertSee('id="programmes"', false);
        $response->assertSee('id="mlp-testimonials"', false);
        $response->assertSee('data-testimonial-prev', false);
        $response->assertSee('data-testimonial-next', false);
        $response->assertSee('data-testimonial-toggle', false);
        $response->assertSee('id="catalogue"', false);
        $response->assertSee('data-testid="gbp-comparison"', false);
        $response->assertSee('Bachelor&#039;s Degree Fees in UAE &amp; GCC: Compare Study Costs', false);
        $response->assertDontSee("Compare the Traditional Route with Maverick's Smart Bachelor's Pathway", false);
        $response->assertSee('data-testid="gbp-comparison-card-1"', false);
        $response->assertSee('Traditional Route', false);
        $response->assertSee('Maverick Hybrid / Online Route', false);
        $response->assertSee('Maverick On-Campus Route', false);
        $response->assertSee('EUR 58,000', false);
        $response->assertSee('id="fees"', false);
        $response->assertDontSee('id="mlp-partners"', false);
        $response->assertDontSee('mba-partners.css', false);
        $response->assertDontSee('archive-partners.js', false);

        $html = $response->getContent();
        $overviewStart = strpos($html, 'id="online-degrees-uae"');
        $overviewEnd = strpos($html, '</section>', $overviewStart);
        $accreditationsStart = strpos($html, 'id="accreditations"');
        $existingCardsStart = strpos($html, 'id="partners"');
        $programmesStart = strpos($html, 'id="programmes"');
        $testimonialsStart = strpos($html, 'id="mlp-testimonials"');
        $catalogueStart = strpos($html, 'id="catalogue"');

        $this->assertNotFalse($overviewStart);
        $this->assertNotFalse($overviewEnd);
        $this->assertNotFalse($accreditationsStart);
        $this->assertNotFalse($existingCardsStart);
        $this->assertNotFalse($programmesStart);
        $this->assertNotFalse($testimonialsStart);
        $this->assertNotFalse($catalogueStart);
        $this->assertGreaterThan($overviewEnd, $accreditationsStart);
        $this->assertLessThan($existingCardsStart, $accreditationsStart);
        $this->assertGreaterThan($accreditationsStart, $programmesStart);
        $this->assertGreaterThan($programmesStart, $testimonialsStart);
        $this->assertGreaterThan($testimonialsStart, $catalogueStart);
        $this->assertSame(1, substr_count($html, 'id="accreditations"'));
        $this->assertSame(1, substr_count($html, 'id="mlp-testimonials"'));
    }

    public function test_settings_drive_public_copy_and_seo_and_output_is_escaped(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $content = $page->content ?? [];
        $content['hero']['heading'] = '<script>alert(1)</script>Managed bachelor page';
        $content['faq']['items'][0]['question'] = 'How can I compare programmes?';
        $content['partners']['cards'][0]['title'] = 'Managed provider card';
        $content['programmes']['routes'][0]['title'] = 'Managed programme route';
        $content['catalogue']['rows'][0]['name'] = 'Managed catalogue listing';
        $content['ui']['eyebrows']['overview'] = 'Managed overview eyebrow';
        $content['ui']['actions']['hero_primary'] = 'Managed hero action';
        $content['ui']['hero_points']['one'] = 'Managed hero highlight';
        $content['ui']['overview_guide']['heading'] = 'Managed route checklist heading';
        $content['ui']['overview_routes']['bba_title'] = 'Managed overview route';
        $content['ui']['catalogue_ui']['table_title'] = 'Managed catalogue title';
        $content['ui']['chrome']['nav_courses'] = 'Managed navigation label';
        $page->content = $content;
        $page->save();

        $seo = app(BachelorLandingSeoSettings::class);
        $seo->meta_title = 'Managed bachelor SEO title';
        $seo->meta_description = 'A carefully reviewed, editable page description.';
        $seo->save();

        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk();
        $response->assertSee('<title>Managed bachelor SEO title</title>', false);
        $response->assertSee('content="A carefully reviewed, editable page description."', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;Managed bachelor page', false);
        $response->assertDontSee('<script>alert(1)</script>Managed bachelor page', false);
        $response->assertSee('How can I compare programmes?', false);
        $response->assertSee('Managed provider card', false);
        $response->assertSee('Managed programme route', false);
        $response->assertDontSee('Managed catalogue listing', false);
        $response->assertSee('Managed overview eyebrow', false);
        $response->assertSee('Managed hero action', false);
        $response->assertSee('Managed hero highlight', false);
        $response->assertSee('Managed route checklist heading', false);
        $response->assertSee('Managed overview route', false);
        $response->assertSee('Managed catalogue title', false);
        $response->assertSee('Managed navigation label', false);
    }

    public function test_admin_can_save_rich_copy_and_media_without_editing_enquiry_field_labels(): void
    {
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = ['ui' => ['form_copy' => ['name_label' => 'Applicant name']]];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.overview_routes.bba_text', '<p>Updated <strong>reviewed</strong> BBA summary.</p>')
            ->set('data.content.ui.chrome.nav_courses', 'Study options')
            ->set('data.content.media.hero_background', 'https://example.test/bachelor-hero.webp')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Enquiry form labels and options');

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;

        $this->assertSame('<p>Updated <strong>reviewed</strong> BBA summary.</p>', $content['ui']['overview_routes']['bba_text']);
        $this->assertSame('Study options', $content['ui']['chrome']['nav_courses']);
        $this->assertSame('Applicant name', $content['ui']['form_copy']['name_label']);
        $this->assertSame('https://example.test/bachelor-hero.webp', $content['media']['hero_background']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Applicant name')
            ->assertSee('<strong>reviewed</strong>', false)
            ->assertSee('src="https://example.test/bachelor-hero.webp"', false);
    }

    public function test_admin_media_library_selection_is_saved_as_frontend_image_url(): void
    {
        $asset = MediaAsset::query()->create([
            'hash' => str_repeat('b', 64),
            'original_name' => 'bachelor-hero.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/bachelor-hero.webp',
            'folder' => 'bachelor-landing/hero',
            'disk_env' => 'testing',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.media.hero_background_asset_id', $asset->id)
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;

        $this->assertSame($asset->id, $content['media']['hero_background_asset_id']);
        $this->assertSame('https://cdn.example.test/bachelor-hero.webp', $content['media']['hero_background']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('src="https://cdn.example.test/bachelor-hero.webp"', false);

        // A linked asset must win over a stale/legacy URL if older admin data
        // was saved before the selected asset URL had been synchronized.
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = [
            'media' => [
                'hero_background' => 'https://cdn.example.test/old-hero.webp',
                'hero_background_asset_id' => $asset->id,
            ],
        ];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('src="https://cdn.example.test/bachelor-hero.webp"', false)
            ->assertDontSee('src="https://cdn.example.test/old-hero.webp"', false);
    }

    public function test_admin_content_form_is_prefilled_when_database_copy_is_empty(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->assertSet('data.content.hero.heading', 'Bachelor’s degree routes for students in the UAE and GCC')
            ->assertSet('data.content.documents.groups.0.items.0.text', 'Passport copy')
            ->assertSet('data.content.ui.form_copy.name_label', 'Full name')
            ->assertSee('Hero & overview')
            ->assertSee('Overview & routes')
            ->assertSee('Advice & requirements')
            ->assertSee('Fees & preparation')
            ->assertSee('Support & FAQs')
            ->assertSee('Programme catalogue')
            ->assertSee('Images & media')
            ->assertDontSee('Section headings and introductions')
            ->assertDontSee('Enquiry form labels and options');
    }

    public function test_missing_settings_copy_falls_back_to_the_full_editable_page_content(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();

        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk();
        foreach ([
            'hero', 'online-degrees-uae', 'partners', 'study-destinations', 'programmes',
            'catalogue', 'questions', 'benefits', 'audience', 'process',
            'admission-documents', 'cost-time-advantage', 'fees', 'route-checklist',
            'counsellor', 'faq', 'cta',
        ] as $sectionId) {
            $response->assertSee('id="'.$sectionId.'"', false);
        }

        $response->assertSee('BBA, Rushford Business School (Switzerland)');
        $response->assertSee('United Arab Emirates · online study');
        $response->assertSee('Share your route preference');
        $response->assertSee('Passport copy');
        $response->assertSee('Can previous diploma or university study be reviewed?');
        $response->assertSee('Request programme, awarding body and payment terms in writing.');
    }

    public function test_programme_directory_uses_public_bachelor_records_and_reflects_admin_changes(): void
    {
        $category = ProgramCategory::create(['name' => 'Bachelor', 'slug' => ProgramCategory::BACHELOR_SLUG]);
        $otherCategory = ProgramCategory::create(['name' => 'Masters', 'slug' => 'masters']);
        $partner = UniversityPartner::create(['name' => 'Test University', 'country' => 'UAE']);

        $programme = Program::create([
            'program_category_id' => $category->id,
            'university_partner_id' => $partner->id,
            'title' => 'BSc Marketing',
            'slug' => 'bsc-marketing',
            'level' => 'BSc',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        Program::create([
            'program_category_id' => $category->id,
            'title' => 'Inactive BSc Psychology',
            'slug' => 'inactive-bsc-psychology',
            'is_active' => false,
        ]);
        Program::create([
            'program_category_id' => $otherCategory->id,
            'title' => 'MBA Marketing',
            'slug' => 'mba-marketing',
            'is_active' => true,
        ]);

        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk();
        $response->assertSee('data-count="all">1', false);
        $response->assertSee('data-count="Marketing">1', false);
        $response->assertSee('BSc Marketing');
        $response->assertSee('Test University');
        $response->assertDontSee('Inactive BSc Psychology');
        $response->assertDontSee('MBA Marketing');

        $addedProgramme = Program::create([
            'program_category_id' => $category->id,
            'university_partner_id' => $partner->id,
            'title' => 'BSc Psychology',
            'slug' => 'bsc-psychology',
            'level' => 'BSc',
            'is_active' => true,
        ]);
        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('BSc Psychology')
            ->assertSee('data-count="all">2', false);

        $programme->delete();
        $addedProgramme->delete();
        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertDontSee('BSc Marketing')
            ->assertDontSee('BSc Psychology');
    }

    public function test_public_page_neutralizes_unsafe_stored_links_icons_and_social_metadata(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $content = $page->content ?? [];
        $content['partners']['cards'][0]['link_url'] = 'javascript:alert(1)';
        $content['partners']['cards'][0]['icon'] = 'x" onload="alert(1)';
        $content['benefits']['callout_link_url'] = 'data:text/html,<script>alert(1)</script>';
        $content['ui']['overview_guide']['heading'] = '<script>alert(1)</script>Unsafe title';
        $page->content = $content;
        $page->save();

        $seo = app(BachelorLandingSeoSettings::class);
        $seo->og_image_url = 'javascript:alert(1)';
        $seo->twitter_image_url = 'data:image/svg+xml,<svg onload=alert(1)>';
        $seo->robots = 'index, follow" onload="alert(1)';
        $seo->twitter_card = 'not-a-card';
        $seo->save();

        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk();
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertDontSee('data:text/html', false);
        $response->assertDontSee('data:image/svg+xml', false);
        $response->assertDontSee('onload="alert(1)', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;Unsafe title', false);
        $response->assertDontSee('<script>alert(1)</script>Unsafe title', false);
        $response->assertSee('content="index, follow"', false);
        $response->assertSee('name="twitter:card" content="summary"', false);
    }

    public function test_legacy_static_asset_url_redirects_permanently_to_the_canonical_page(): void
    {
        $this->get('/assets/bachelor-landing-page.html')
            ->assertStatus(301)
            ->assertRedirect(route('bachelor-landing-page'));
    }
}
