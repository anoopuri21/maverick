<?php

namespace Tests\Feature;

use App\Filament\Pages\BachelorLandingPage\ManageAdmissions;
use App\Filament\Pages\BachelorLandingPage\ManageContent;
use App\Filament\Pages\BachelorLandingPage\ManageFeesFaqs;
use App\Filament\Pages\BachelorLandingPage\ManageGuidance;
use App\Filament\Pages\BachelorLandingPage\ManageExploreDegree;
use App\Filament\Pages\BachelorLandingPage\ManageHero;
use App\Filament\Pages\BachelorLandingPage\ManagePartners;
use App\Filament\Pages\BachelorLandingPage\ManageProgrammes;
use App\Filament\Pages\BachelorLandingPage\ManageSeo;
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
use App\Settings\GbpComparisonSettings;
use App\Settings\HeroSettings;
use App\Settings\MbaMastersTestimonialsSettings;
use App\Settings\VoicesTestimonialsSettings;
use App\Support\BachelorLandingPageContentDefaults;
use App\Support\TestimonialPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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
        $this->assertSame(4, substr_count($response->getContent(), 'partner-university-card reveal card-3d'));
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

    public function test_explore_degree_editor_manages_the_full_section_and_other_section_saves_preserve_it(): void
    {
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = [];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $admin = User::factory()->create(['is_admin' => true]);
        $values = [
            'ui.eyebrows.overview' => 'Explore Degree eyebrow updated',
            'overview.heading' => 'Explore Degree heading updated',
            'overview.intro' => '<p>Introduction with <strong>rich text</strong>.</p>',
            'overview.secondary' => '<p>Additional introduction updated.</p>',
            'ui.overview_graphic.aria_label' => 'Accessible degree illustration description',
            'ui.overview_graphic.overline' => 'Graphic overline updated',
            'ui.overview_graphic.credential_top' => 'UPDATED',
            'ui.overview_graphic.credential_bottom' => 'DEGREE',
            'ui.overview_graphic.issuer' => 'Awarding institution prompt updated',
            'ui.overview_graphic.issuer_note' => 'Awarding detail updated',
            'ui.overview_graphic.caption' => '<p>Graphic caption with <em>rich text</em>.</p>',
            'ui.overview_graphic.city_one' => 'Dubai updated',
            'ui.overview_graphic.city_two' => 'Riyadh updated',
            'ui.overview_graphic.city_three' => 'Doha updated',
            'ui.overview_graphic.city_four' => 'Muscat updated',
            'ui.overview_guide.kicker' => 'Guide kicker updated',
            'ui.overview_guide.heading' => 'Guide heading updated',
            'ui.overview_guide.intro' => '<p>Guide introduction updated.</p>',
            'ui.overview_guide.award_label' => 'Award prompt updated',
            'ui.overview_guide.award_text' => '<p>Award guidance updated.</p>',
            'ui.overview_guide.format_label' => 'Format prompt updated',
            'ui.overview_guide.format_text' => '<p>Format guidance updated.</p>',
            'ui.overview_guide.entry_label' => 'Entry prompt updated',
            'ui.overview_guide.entry_text' => '<p>Entry guidance updated.</p>',
            'ui.overview_guide.cost_label' => 'Cost prompt updated',
            'ui.overview_guide.cost_text' => '<p>Cost guidance updated.</p>',
            'ui.actions.overview_primary' => 'Explore CTA updated',
            'ui.actions.overview_secondary' => 'Explore text link updated',
            'ui.overview_routes.bba_title' => 'BBA card title updated',
            'ui.overview_routes.bba_text' => '<p>BBA card copy updated.</p>',
            'ui.overview_routes.bba_link' => 'BBA card link updated',
            'ui.overview_routes.gau_title' => 'GAU card title updated',
            'ui.overview_routes.gau_text' => '<p>GAU card copy updated.</p>',
            'ui.overview_routes.gau_link' => 'GAU card link updated',
            'ui.overview_routes.additional_title' => 'Additional card title updated',
            'ui.overview_routes.additional_text' => '<p>Additional card copy updated.</p>',
            'ui.overview_routes.additional_link' => 'Additional card link updated',
            'ui.overview_footer.lead' => 'Closing lead updated',
            'ui.overview_footer.text' => '<p>Closing guidance updated.</p>',
        ];

        $editor = Livewire::actingAs($admin)->test(ManageExploreDegree::class);
        foreach ($values as $path => $value) {
            $editor->set('data.content.'.$path, $value);
        }
        $editor->call('save')->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Save another Bachelor section')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Graphic overline');

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame($values['overview.heading'], $content['overview']['heading']);
        $this->assertSame($values['ui.overview_routes.bba_title'], $content['ui']['overview_routes']['bba_title']);
        $this->assertSame('blp-explore-degree', ManageExploreDegree::getSlug());
        $this->assertSame('Bachelor Landing Page', ManageExploreDegree::getNavigationGroup());
        $this->assertSame('Explore Degree', ManageExploreDegree::getNavigationLabel());
        $this->assertSame(2, ManageExploreDegree::getNavigationSort());
        $this->assertNotSame(ManageExploreDegree::getSlug(), ManageHero::getSlug());

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Explore Degree eyebrow updated')
            ->assertSee('Explore Degree heading updated')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('Additional introduction updated')
            ->assertSee('aria-label="Accessible degree illustration description"', false)
            ->assertSee('Graphic overline updated')
            ->assertSee('Awarding institution prompt updated')
            ->assertSee('Awarding detail updated')
            ->assertSee('<em>rich text</em>', false)
            ->assertSee('Dubai updated')
            ->assertSee('Riyadh updated')
            ->assertSee('Doha updated')
            ->assertSee('Muscat updated')
            ->assertSee('Guide kicker updated')
            ->assertSee('Guide heading updated')
            ->assertSee('Guide introduction updated')
            ->assertSee('Award prompt updated')
            ->assertSee('Award guidance updated')
            ->assertSee('Format prompt updated')
            ->assertSee('Format guidance updated')
            ->assertSee('Entry prompt updated')
            ->assertSee('Entry guidance updated')
            ->assertSee('Cost prompt updated')
            ->assertSee('Cost guidance updated')
            ->assertSee('Explore CTA updated')
            ->assertSee('Explore text link updated')
            ->assertSee('BBA card title updated')
            ->assertSee('BBA card copy updated')
            ->assertSee('BBA card link updated')
            ->assertSee('GAU card title updated')
            ->assertSee('GAU card copy updated')
            ->assertSee('GAU card link updated')
            ->assertSee('Additional card title updated')
            ->assertSee('Additional card copy updated')
            ->assertSee('Additional card link updated')
            ->assertSee('Closing lead updated')
            ->assertSee('Closing guidance updated');
    }

    public function test_partners_editor_controls_cards_and_custom_logos_without_losing_them_on_other_section_saves(): void
    {
        $asset = MediaAsset::query()->create([
            'hash' => str_repeat('c', 64),
            'original_name' => 'bachelor-partner-logo.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/bachelor-partner-logo.webp',
            'folder' => 'bachelor-landing/partners',
            'disk_env' => 'testing',
        ]);
        $cards = BachelorLandingPageContentDefaults::all()['partners']['cards'];
        $cards[0] = array_replace($cards[0], [
            'title' => 'Bachelor-specific partner',
            'icon' => 'layers',
            'description' => '<p>Partner card <em>copy</em> updated.</p>',
            'link_label' => 'Partner details link',
            'link_url' => '#fees',
            'logo_url_asset_id' => $asset->id,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManagePartners::class)
            ->set('data.content.ui.eyebrows.partners', 'Partner eyebrow updated')
            ->set('data.content.partners.heading', 'Partner heading updated')
            ->set('data.content.partners.intro', '<p>Partner introduction with <strong>rich text</strong>.</p>')
            ->set('data.content.partners.cards', $cards)
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('https://cdn.example.test/bachelor-partner-logo.webp', $content['partners']['cards'][0]['logo_url']);
        $this->assertSame($asset->id, $content['partners']['cards'][0]['logo_url_asset_id']);
        $this->assertSame('Bachelor-specific partner', $content['partners']['cards'][0]['title']);
        $this->assertCount(4, $content['partners']['cards']);
        $this->assertSame('blp-partners', ManagePartners::getSlug());
        $this->assertSame('Partners', ManagePartners::getNavigationLabel());
        $this->assertSame('Bachelor Landing Page', ManagePartners::getNavigationGroup());
        $this->assertSame(3, ManagePartners::getNavigationSort());

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Save an unrelated Bachelor section')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Provider and pathway cards')
            ->assertDontSee('Provider cards eyebrow');

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame($asset->id, $content['partners']['cards'][0]['logo_url_asset_id']);
        $this->assertSame('Partner eyebrow updated', $content['ui']['eyebrows']['partners']);
        $this->assertSame('Save an unrelated Bachelor section', $content['ui']['chrome']['nav_courses']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Partner eyebrow updated')
            ->assertSee('Partner heading updated')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('Bachelor-specific partner')
            ->assertSee('Partner card <em>copy</em> updated.', false)
            ->assertSee('Partner details link')
            ->assertSee('href="#fees"', false)
            ->assertSee('src="https://cdn.example.test/bachelor-partner-logo.webp"', false);
    }

    public function test_programme_admin_manages_both_sections_and_other_section_saves_preserve_them(): void
    {
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = [];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $category = ProgramCategory::create(['name' => 'Bachelor', 'slug' => ProgramCategory::BACHELOR_SLUG]);
        $partner = UniversityPartner::create(['name' => 'Programme Test University', 'country' => 'UAE']);
        Program::create([
            'program_category_id' => $category->id,
            'university_partner_id' => $partner->id,
            'title' => 'Admin-managed BSc Marketing',
            'slug' => 'admin-managed-bsc-marketing',
            'level' => 'BSc',
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $editor = Livewire::actingAs($admin)->test(ManageProgrammes::class);
        $editor
            ->assertSet('data.content.programmes.heading', 'Compare bachelor’s and top-up options')
            ->assertSet('data.content.catalogue.heading', 'Find your programme by subject')
            ->assertSee('Programmes')
            ->assertSee('Catalogue')
            ->set('data.content.ui.eyebrows.programmes', 'Programme eyebrow updated')
            ->set('data.content.programmes.heading', 'Programme heading updated')
            ->set('data.content.programmes.intro', '<p>Programme introduction with <strong>rich text</strong>.</p>')
            ->set('data.content.programmes.routes', [
                [
                    'icon' => 'book',
                    'flow_label' => 'Updated flow',
                    'title' => 'Updated BBA route title',
                    'subtitle' => 'Updated route subtitle',
                    'description' => '<p>Updated route <em>description</em>.</p>',
                    'tags' => [['text' => 'Updated route tag'], ['text' => 'Second route tag']],
                ],
                [
                    'icon' => 'layers',
                    'flow_label' => 'Added flow',
                    'title' => 'Added route title',
                    'subtitle' => 'Added route subtitle',
                    'description' => '<p>Added route description.</p>',
                    'tags' => [['text' => 'Added route tag']],
                ],
            ])
            ->set('data.content.ui.prior_study.heading', 'Prior study heading updated')
            ->set('data.content.ui.prior_study.diploma_title', 'Diploma title updated')
            ->set('data.content.ui.prior_study.diploma_text', '<p>Diploma copy updated.</p>')
            ->set('data.content.ui.prior_study.credits_title', 'Credits title updated')
            ->set('data.content.ui.prior_study.credits_text', '<p>Credits copy updated.</p>')
            ->set('data.content.ui.prior_study.before_title', 'Before proceeding title updated')
            ->set('data.content.ui.prior_study.before_text', '<p>Before proceeding copy updated.</p>')
            ->set('data.content.ui.eyebrows.catalogue', 'Catalogue eyebrow updated')
            ->set('data.content.catalogue.heading', 'Catalogue heading updated')
            ->set('data.content.catalogue.intro', '<p>Catalogue introduction with <strong>rich text</strong>.</p>');

        $catalogueFields = [
            'index_aria_label' => 'programme records',
            'index_first_line' => 'available',
            'index_second_line' => 'degrees',
            'browse_subjects' => 'Updated filter heading',
            'select_hint' => 'Updated filter hint',
            'all_subjects' => 'Every subject',
            'availability_note' => '<p>Updated availability note.</p>',
            'browse_listings' => 'Updated results eyebrow',
            'table_title' => 'Updated results heading',
            'count_prefix' => 'Displaying',
            'count_singular' => 'degree',
            'count_plural' => 'degrees',
            'programme_column' => 'Degree name',
            'institution_column' => 'Awarding body',
            'subject_column' => 'Study area',
            'footnote' => '<p>Updated catalogue footnote.</p>',
        ];
        foreach ($catalogueFields as $field => $value) {
            $editor->set("data.content.ui.catalogue_ui.{$field}", $value);
        }

        $editor->call('save')->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Programme eyebrow updated', $content['ui']['eyebrows']['programmes']);
        $this->assertSame('Programme heading updated', $content['programmes']['heading']);
        $this->assertSame('<p>Programme introduction with <strong>rich text</strong>.</p>', $content['programmes']['intro']);
        $this->assertSame('book', $content['programmes']['routes'][0]['icon']);
        $this->assertSame('Updated flow', $content['programmes']['routes'][0]['flow_label']);
        $this->assertSame('Updated BBA route title', $content['programmes']['routes'][0]['title']);
        $this->assertSame('Updated route subtitle', $content['programmes']['routes'][0]['subtitle']);
        $this->assertSame('<p>Updated route <em>description</em>.</p>', $content['programmes']['routes'][0]['description']);
        $this->assertSame('Updated route tag', $content['programmes']['routes'][0]['tags'][0]['text']);
        $this->assertSame('Second route tag', $content['programmes']['routes'][0]['tags'][1]['text']);
        $this->assertSame('Added route title', $content['programmes']['routes'][1]['title']);
        $this->assertSame('Prior study heading updated', $content['ui']['prior_study']['heading']);
        $this->assertSame('Diploma title updated', $content['ui']['prior_study']['diploma_title']);
        $this->assertSame('<p>Diploma copy updated.</p>', $content['ui']['prior_study']['diploma_text']);
        $this->assertSame('Credits title updated', $content['ui']['prior_study']['credits_title']);
        $this->assertSame('<p>Credits copy updated.</p>', $content['ui']['prior_study']['credits_text']);
        $this->assertSame('Before proceeding title updated', $content['ui']['prior_study']['before_title']);
        $this->assertSame('<p>Before proceeding copy updated.</p>', $content['ui']['prior_study']['before_text']);
        $this->assertSame('Catalogue eyebrow updated', $content['ui']['eyebrows']['catalogue']);
        $this->assertSame('Catalogue heading updated', $content['catalogue']['heading']);
        $this->assertSame('<p>Catalogue introduction with <strong>rich text</strong>.</p>', $content['catalogue']['intro']);
        foreach ($catalogueFields as $field => $value) {
            $this->assertSame($value, $content['ui']['catalogue_ui'][$field]);
        }

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Programme edits survive other-section save')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Programme route cards')
            ->assertDontSee('Prior study copy')
            ->assertDontSee('Programme catalogue interface copy')
            ->assertDontSee('Listing count accessibility label');

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Programme heading updated', $content['programmes']['heading']);
        $this->assertSame('Catalogue heading updated', $content['catalogue']['heading']);
        $this->assertSame('Updated filter heading', $content['ui']['catalogue_ui']['browse_subjects']);
        $this->assertSame('Programme edits survive other-section save', $content['ui']['chrome']['nav_courses']);
        $this->assertSame('blp-programme', ManageProgrammes::getSlug());
        $this->assertSame('Programme', ManageProgrammes::getNavigationLabel());
        $this->assertSame(4, ManageProgrammes::getNavigationSort());

        $response = $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Programme eyebrow updated')
            ->assertSee('Programme heading updated')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('Updated flow')
            ->assertSee('Updated BBA route title')
            ->assertSee('Updated route subtitle')
            ->assertSee('<em>description</em>', false)
            ->assertSee('Second route tag')
            ->assertSee('Added route title')
            ->assertSee('Prior study heading updated')
            ->assertSee('Diploma title updated')
            ->assertSee('Before proceeding copy updated.')
            ->assertSee('Catalogue eyebrow updated')
            ->assertSee('Catalogue heading updated')
            ->assertSee('Updated filter heading')
            ->assertSee('Updated results heading')
            ->assertSee('Degree name')
            ->assertSee('Updated availability note.')
            ->assertSee('Updated catalogue footnote.')
            ->assertSee('Admin-managed BSc Marketing');

        foreach ($catalogueFields as $value) {
            $response->assertSee(strip_tags($value));
        }
    }

    public function test_study_destinations_tab_manages_full_section_and_survives_other_section_saves(): void
    {
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = [];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $admin = User::factory()->create(['is_admin' => true]);
        $editor = Livewire::actingAs($admin)->test(ManagePartners::class);
        $editor
            ->assertSet('data.content.destinations.heading', 'Study location and delivery')
            ->assertSet('data.content.destinations.items', function ($items): bool {
                $destinations = is_array($items) ? array_values($items) : [];
                $points = data_get($destinations[0] ?? [], 'points', []);
                $points = is_array($points) ? array_values($points) : [];

                return data_get($points[0] ?? [], 'text') === 'The Rushford BBA route is online and can be studied from the UAE/GCC.';
            })
            ->assertSee('Study Destinations')
            ->set('data.content.ui.eyebrows.destinations', 'Destinations eyebrow updated')
            ->set('data.content.destinations.heading', 'Study destinations heading updated')
            ->set('data.content.destinations.intro', '<p>Destination introduction with <strong>rich text</strong>.</p>')
            ->set('data.content.destinations.items', [
                [
                    'code' => 'CY',
                    'title' => 'North Cyprus study',
                    'points' => [
                        ['text' => 'First reordered point.'],
                        ['text' => 'Second destination point.'],
                    ],
                    'note' => '',
                ],
                [
                    'code' => 'UAE',
                    'title' => 'United Arab Emirates study',
                    'points' => [['text' => 'Updated destination point for online study.']],
                    'note' => '<p>Confirm programme delivery details.</p>',
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Save a different Bachelor section')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Destination cards')
            ->assertDontSee('Study destinations eyebrow');

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Destinations eyebrow updated', $content['ui']['eyebrows']['destinations']);
        $this->assertSame('Study destinations heading updated', $content['destinations']['heading']);
        $this->assertSame('North Cyprus study', $content['destinations']['items'][0]['title']);
        $this->assertSame('First reordered point.', $content['destinations']['items'][0]['points'][0]['text']);
        $this->assertSame('Second destination point.', $content['destinations']['items'][0]['points'][1]['text']);
        $this->assertSame('United Arab Emirates study', $content['destinations']['items'][1]['title']);
        $this->assertSame('Updated destination point for online study.', $content['destinations']['items'][1]['points'][0]['text']);
        $this->assertSame('<p>Confirm programme delivery details.</p>', $content['destinations']['items'][1]['note']);
        $this->assertSame('Save a different Bachelor section', $content['ui']['chrome']['nav_courses']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Destinations eyebrow updated')
            ->assertSee('Study destinations heading updated')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('UAE', false)
            ->assertSee('United Arab Emirates study')
            ->assertSee('Updated destination point for online study.')
            ->assertSee('Confirm programme delivery details.');
    }

    public function test_bachelor_hero_editor_saves_its_copy_and_image_without_changing_homepage_or_field_labels(): void
    {
        $heroAsset = MediaAsset::query()->create([
            'hash' => str_repeat('1', 64),
            'original_name' => 'bachelor-hero.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/bachelor-hero.webp',
            'folder' => 'bachelor-landing/hero',
            'disk_env' => 'testing',
        ]);
        $pageSettings = app(BachelorLandingPageSettings::class);
        $pageSettings->content = ['ui' => ['form_copy' => [
            'name_label' => 'Applicant name',
            'phone_label' => 'Phone fixed copy',
            'email_label' => 'Email fixed copy',
            'country_label' => 'Country fixed copy',
            'programme_label' => 'Programme fixed copy',
            'timeline_label' => 'Timeline fixed copy',
            'honeypot_label' => 'Honeypot fixed copy',
        ]]];
        $pageSettings->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $homepageHeroBefore = app(HeroSettings::class)->toArray();
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageHero::class)
            ->set('data.content.hero.heading', 'Bachelor hero heading updated')
            ->set('data.content.hero.subheading', '<p>Bachelor subheading with <strong>rich text</strong>.</p>')
            ->set('data.content.hero.form_heading', 'Bachelor enquiry heading updated')
            ->set('data.content.hero.form_intro', '<p>Talk to our <em>Bachelor</em> admissions team.</p>')
            ->set('data.content.ui.hero_graphic.title', 'Bachelor graphic title')
            ->set('data.content.ui.hero_graphic.location_line', 'Bachelor location copy')
            ->set('data.content.ui.hero_points.one', 'Bachelor highlight one')
            ->set('data.content.ui.hero_points.two', 'Bachelor highlight two')
            ->set('data.content.ui.hero_points.three', 'Bachelor highlight three')
            ->set('data.content.ui.hero_points.four', 'Bachelor highlight four')
            ->set('data.content.ui.actions.hero_primary', 'Bachelor primary CTA')
            ->set('data.content.ui.actions.hero_secondary', 'Bachelor secondary CTA')
            ->set('data.content.ui.hero_form_kicker', 'Bachelor admissions kicker')
            ->set('data.content.ui.form_copy.name_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.phone_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.email_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.country_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.programme_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.timeline_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.honeypot_label', 'Attempt to change fixed label')
            ->set('data.content.ui.form_copy.name_placeholder', 'Bachelor name prompt')
            ->set('data.content.ui.form_copy.phone_placeholder', 'Bachelor phone prompt')
            ->set('data.content.ui.form_copy.email_placeholder', 'Bachelor email prompt')
            ->set('data.content.ui.form_copy.country_placeholder', 'Bachelor country prompt')
            ->set('data.content.ui.form_copy.select_placeholder', 'Bachelor choose prompt')
            ->set('data.content.ui.form_copy.programme_bba', 'Bachelor BBA option')
            ->set('data.content.ui.form_copy.programme_bsc', 'Bachelor BSc option')
            ->set('data.content.ui.form_copy.programme_uws', 'Bachelor BA option')
            ->set('data.content.ui.form_copy.programme_topup', 'Bachelor top-up option')
            ->set('data.content.ui.form_copy.programme_unsure', 'Bachelor undecided option')
            ->set('data.content.ui.form_copy.timeline_not_decided', 'Bachelor timeline undecided')
            ->set('data.content.ui.form_copy.timeline_one_to_three', 'Bachelor start soon')
            ->set('data.content.ui.form_copy.timeline_three_to_six', 'Bachelor start later')
            ->set('data.content.ui.form_copy.timeline_over_six', 'Bachelor start much later')
            ->set('data.content.ui.form_copy.privacy_text', 'Bachelor privacy note')
            ->set('data.content.ui.form_copy.privacy_link_label', 'Bachelor privacy link')
            ->set('data.content.ui.actions.form_submit', 'Send Bachelor enquiry')
            ->set('data.content.ui.form_copy.wait_message', 'Bachelor form preparation copy')
            ->set('data.content.ui.form_copy.captcha_load_error', 'Bachelor captcha load copy')
            ->set('data.content.ui.form_copy.captcha_required', 'Bachelor captcha required copy')
            ->set('data.content.ui.form_copy.sending_label', 'Bachelor sending copy')
            ->set('data.content.ui.form_copy.submit_error', 'Bachelor submit error copy')
            ->set('data.content.media.hero_background_asset_id', $heroAsset->id)
            ->set('data.content.media.hero_background_alt', 'Custom Bachelor skyline description')
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;

        $this->assertSame('Bachelor hero heading updated', $content['hero']['heading']);
        $this->assertSame('<p>Bachelor subheading with <strong>rich text</strong>.</p>', $content['hero']['subheading']);
        $this->assertSame('Bachelor enquiry heading updated', $content['hero']['form_heading']);
        $this->assertSame('Bachelor graphic title', $content['ui']['hero_graphic']['title']);
        $this->assertSame('Bachelor location copy', $content['ui']['hero_graphic']['location_line']);
        $this->assertSame('Bachelor highlight four', $content['ui']['hero_points']['four']);
        $this->assertSame('Bachelor primary CTA', $content['ui']['actions']['hero_primary']);
        $this->assertSame('Bachelor secondary CTA', $content['ui']['actions']['hero_secondary']);
        $this->assertSame('Bachelor name prompt', $content['ui']['form_copy']['name_placeholder']);
        $this->assertSame('Bachelor BSc option', $content['ui']['form_copy']['programme_bsc']);
        $this->assertSame('Bachelor start much later', $content['ui']['form_copy']['timeline_over_six']);
        $this->assertSame('Bachelor privacy link', $content['ui']['form_copy']['privacy_link_label']);
        $this->assertSame('Applicant name', $content['ui']['form_copy']['name_label']);
        $this->assertSame('Phone fixed copy', $content['ui']['form_copy']['phone_label']);
        $this->assertSame('Email fixed copy', $content['ui']['form_copy']['email_label']);
        $this->assertSame('Country fixed copy', $content['ui']['form_copy']['country_label']);
        $this->assertSame('Programme fixed copy', $content['ui']['form_copy']['programme_label']);
        $this->assertSame('Timeline fixed copy', $content['ui']['form_copy']['timeline_label']);
        $this->assertSame('Honeypot fixed copy', $content['ui']['form_copy']['honeypot_label']);
        $this->assertSame('https://cdn.example.test/bachelor-hero.webp', $content['media']['hero_background']);
        $this->assertSame('Custom Bachelor skyline description', $content['media']['hero_background_alt']);
        $this->assertSame($homepageHeroBefore, app(HeroSettings::class)->toArray());
        $this->assertSame('blp-manage-hero', ManageHero::getSlug());
        $this->assertNotSame(ManageHero::getSlug(), \App\Filament\Pages\ManageHero::getSlug());

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Bachelor hero heading updated')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('Bachelor enquiry heading updated')
            ->assertSee('<em>Bachelor</em>', false)
            ->assertSee('Bachelor admissions kicker')
            ->assertSee('Bachelor graphic title')
            ->assertSee('Bachelor location copy')
            ->assertSee('Bachelor highlight one')
            ->assertSee('Bachelor highlight two')
            ->assertSee('Bachelor highlight three')
            ->assertSee('Bachelor highlight four')
            ->assertSee('Bachelor primary CTA')
            ->assertSee('Bachelor secondary CTA')
            ->assertSee('placeholder="Bachelor name prompt"', false)
            ->assertSee('placeholder="Bachelor phone prompt"', false)
            ->assertSee('placeholder="Bachelor email prompt"', false)
            ->assertSee('placeholder="Bachelor country prompt"', false)
            ->assertSee('Bachelor choose prompt')
            ->assertSee('Bachelor BBA option')
            ->assertSee('Bachelor BSc option')
            ->assertSee('Bachelor BA option')
            ->assertSee('Bachelor top-up option')
            ->assertSee('Bachelor undecided option')
            ->assertSee('Bachelor timeline undecided')
            ->assertSee('Bachelor start soon')
            ->assertSee('Bachelor start later')
            ->assertSee('Bachelor start much later')
            ->assertSee('Bachelor privacy note')
            ->assertSee('Bachelor privacy link')
            ->assertSee('Send Bachelor enquiry')
            ->assertSee('data-wait-message="Bachelor form preparation copy"', false)
            ->assertSee('data-captcha-load-error="Bachelor captcha load copy"', false)
            ->assertSee('data-captcha-required="Bachelor captcha required copy"', false)
            ->assertSee('data-sending-label="Bachelor sending copy"', false)
            ->assertSee('data-submit-error="Bachelor submit error copy"', false)
            ->assertSee('Applicant name')
            ->assertSee('Phone fixed copy')
            ->assertSee('Email fixed copy')
            ->assertSee('Country fixed copy')
            ->assertSee('Programme fixed copy')
            ->assertSee('Timeline fixed copy')
            ->assertSee('Honeypot fixed copy')
            ->assertSee('src="https://cdn.example.test/bachelor-hero.webp"', false)
            ->assertSee('alt="Custom Bachelor skyline description"', false)
            ->assertDontSee('Attempt to change fixed label');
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
            ->test(ManageHero::class)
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

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Save another Bachelor section')
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame($asset->id, $content['media']['hero_background_asset_id']);
        $this->assertSame('https://cdn.example.test/bachelor-hero.webp', $content['media']['hero_background']);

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

        Livewire::actingAs($admin)
            ->test(ManageHero::class)
            ->assertSet('data.content.media.hero_background_asset_id', $asset->id)
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('https://cdn.example.test/bachelor-hero.webp', $content['media']['hero_background']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('src="https://cdn.example.test/bachelor-hero.webp"', false)
            ->assertDontSee('src="https://cdn.example.test/old-hero.webp"', false);
    }

    public function test_guidance_sections_save_independently_and_survive_page_settings_saves(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $audienceAsset = MediaAsset::query()->create([
            'hash' => str_repeat('a', 64),
            'original_name' => 'audience-card.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/audience-card.webp',
            'folder' => 'bachelor-landing/audience',
            'disk_env' => 'testing',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageGuidance::class)
            ->set('data.content.ui.eyebrows.questions', 'Questions eyebrow updated')
            ->set('data.content.questions.heading', 'Questions heading updated')
            ->set('data.content.questions.items', [[
                'icon' => 'message',
                'question' => 'How is the question card updated?',
                'answer' => '<p>Answer with <strong>rich text</strong>.</p>',
                'link_label' => 'Question link',
                'link_url' => '#fees',
            ]])
            ->set('data.content.ui.eyebrows.benefits', 'Benefits eyebrow updated')
            ->set('data.content.benefits.heading', 'Benefits heading updated')
            ->set('data.content.benefits.intro', '<p>Benefits introduction updated.</p>')
            ->set('data.content.benefits.cards', [[
                'icon' => 'laptop',
                'title' => 'Benefit card updated',
                'text' => '<p>Benefit card copy updated.</p>',
                'link_label' => 'Benefit link',
                'link_url' => '#route-checklist',
            ]])
            ->set('data.content.benefits.callout_title', 'Benefits callout title updated')
            ->set('data.content.benefits.callout_text', '<p>Benefits callout copy updated.</p>')
            ->set('data.content.benefits.callout_link_label', 'Benefits callout link')
            ->set('data.content.benefits.callout_link_url', '#fees')
            ->set('data.content.ui.eyebrows.audience', 'Audience eyebrow updated')
            ->set('data.content.audience.heading', 'Audience heading updated')
            ->set('data.content.audience.cards', [[
                'title' => 'Audience card updated',
                'text' => '<p>Audience card copy updated.</p>',
                'link_label' => 'Audience link',
                'link_url' => '#programmes',
            ]])
            ->set('data.content.media.audience_one_asset_id', $audienceAsset->id)
            ->set('data.content.media.audience_one_alt', 'Audience photo alternative updated')
            ->set('data.content.ui.eyebrows.process', 'Process eyebrow updated')
            ->set('data.content.process.heading', 'Process heading updated')
            ->set('data.content.process.steps', [[
                'icon' => 'message',
                'title' => 'Process step updated',
                'text' => '<p>Process step copy updated.</p>',
            ]])
            ->set('data.content.process.audience_heading', 'Applicant groups heading updated')
            ->set('data.content.process.audience_cards', [[
                'title' => 'Applicant card updated',
                'text' => '<p>Applicant card copy updated.</p>',
            ]])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Guidance settings survive unrelated saves')
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Questions heading updated', $content['questions']['heading']);
        $this->assertSame('How is the question card updated?', $content['questions']['items'][0]['question']);
        $this->assertSame('Benefits callout title updated', $content['benefits']['callout_title']);
        $this->assertSame('Audience heading updated', $content['audience']['heading']);
        $this->assertSame('https://cdn.example.test/audience-card.webp', $content['media']['audience_one']);
        $this->assertSame('Audience photo alternative updated', $content['media']['audience_one_alt']);
        $this->assertSame('Process step updated', $content['process']['steps'][0]['title']);
        $this->assertSame('Guidance settings survive unrelated saves', $content['ui']['chrome']['nav_courses']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Questions eyebrow updated')
            ->assertSee('How is the question card updated?')
            ->assertSee('<strong>rich text</strong>', false)
            ->assertSee('Question link')
            ->assertSee('Benefits heading updated')
            ->assertSee('Benefit card updated')
            ->assertSee('Benefits callout title updated')
            ->assertSee('Audience heading updated')
            ->assertSee('Audience card updated')
            ->assertSee('src="https://cdn.example.test/audience-card.webp"', false)
            ->assertSee('alt="Audience photo alternative updated"', false)
            ->assertSee('Process heading updated')
            ->assertSee('Process step updated')
            ->assertSee('Applicant groups heading updated')
            ->assertSee('Applicant card updated');
    }

    public function test_admissions_sections_save_nested_content_actions_and_section_images(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $counsellorAsset = MediaAsset::query()->create([
            'hash' => str_repeat('b', 64),
            'original_name' => 'admissions-support.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/admissions-support.webp',
            'folder' => 'bachelor-landing/counsellor',
            'disk_env' => 'testing',
        ]);
        $ctaAsset = MediaAsset::query()->create([
            'hash' => str_repeat('d', 64),
            'original_name' => 'final-cta.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/final-cta.webp',
            'folder' => 'bachelor-landing/final-cta',
            'disk_env' => 'testing',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageAdmissions::class)
            ->set('data.content.ui.eyebrows.documents', 'Documents eyebrow updated')
            ->set('data.content.documents.heading', 'Documents heading updated')
            ->set('data.content.documents.intro', '<p>Documents intro updated.</p>')
            ->set('data.content.documents.groups', [[
                'number' => '01',
                'title' => 'Personal documents updated',
                'qualifier' => 'For every route',
                'items' => [['text' => 'Updated passport item'], ['text' => 'Updated transcript item']],
            ]])
            ->set('data.content.documents.note', '<p>Documents closing note updated.</p>')
            ->set('data.content.ui.eyebrows.checklist', 'Checklist eyebrow updated')
            ->set('data.content.checklist.heading', 'Checklist heading updated')
            ->set('data.content.checklist.intro', '<p>Checklist intro updated.</p>')
            ->set('data.content.checklist.items', [[
                'title' => 'Checklist card updated',
                'text' => '<p>Checklist card copy updated.</p>',
            ]])
            ->set('data.content.ui.eyebrows.counsellor', 'Counsellor eyebrow updated')
            ->set('data.content.counsellor.heading', 'Counsellor heading updated')
            ->set('data.content.counsellor.intro', '<p>Counsellor intro updated.</p>')
            ->set('data.content.counsellor.secondary', '<p>Counsellor secondary copy updated.</p>')
            ->set('data.content.ui.actions.counsellor_primary', 'Primary admissions action updated')
            ->set('data.content.ui.actions.counsellor_secondary', 'Secondary admissions action updated')
            ->set('data.content.media.counsellor_image_asset_id', $counsellorAsset->id)
            ->set('data.content.media.counsellor_image_alt', 'Counsellor photo alt updated')
            ->set('data.content.ui.eyebrows.final', 'CTA eyebrow updated')
            ->set('data.content.final.heading', 'CTA heading updated')
            ->set('data.content.final.intro', '<p>CTA introduction updated.</p>')
            ->set('data.content.ui.actions.final_primary', 'CTA button label updated')
            ->set('data.content.final.reassurance', [[
                'icon' => 'coins',
                'text' => 'CTA reassurance updated',
            ]])
            ->set('data.content.media.final_cta_background_asset_id', $ctaAsset->id)
            ->set('data.content.media.final_cta_background_alt', 'Final CTA image alt updated')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Admissions edits survive page settings save')
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Updated transcript item', $content['documents']['groups'][0]['items'][1]['text']);
        $this->assertSame('<p>Documents closing note updated.</p>', $content['documents']['note']);
        $this->assertSame('Checklist card updated', $content['checklist']['items'][0]['title']);
        $this->assertSame('Primary admissions action updated', $content['ui']['actions']['counsellor_primary']);
        $this->assertSame('CTA button label updated', $content['ui']['actions']['final_primary']);
        $this->assertSame('https://cdn.example.test/admissions-support.webp', $content['media']['counsellor_image']);
        $this->assertSame('Counsellor photo alt updated', $content['media']['counsellor_image_alt']);
        $this->assertSame('https://cdn.example.test/final-cta.webp', $content['media']['final_cta_background']);
        $this->assertSame('Final CTA image alt updated', $content['media']['final_cta_background_alt']);
        $this->assertSame('Admissions edits survive page settings save', $content['ui']['chrome']['nav_courses']);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Documents eyebrow updated')
            ->assertSee('Documents heading updated')
            ->assertSee('Personal documents updated')
            ->assertSee('Updated transcript item')
            ->assertSee('Documents closing note updated.')
            ->assertSee('Checklist heading updated')
            ->assertSee('Checklist card updated')
            ->assertSee('Counsellor eyebrow updated')
            ->assertSee('Counsellor heading updated')
            ->assertSee('Primary admissions action updated')
            ->assertSee('Secondary admissions action updated')
            ->assertSee('src="https://cdn.example.test/admissions-support.webp"', false)
            ->assertSee('alt="Counsellor photo alt updated"', false)
            ->assertSee('CTA eyebrow updated')
            ->assertSee('CTA heading updated')
            ->assertSee('CTA button label updated')
            ->assertSee('CTA reassurance updated')
            ->assertSee('src="https://cdn.example.test/final-cta.webp"', false)
            ->assertSee('alt="Final CTA image alt updated"', false);
    }

    public function test_fees_faq_admin_uses_bachelor_only_comparison_data(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $sharedFeesBefore = app(GbpComparisonSettings::class)->toArray();
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageFeesFaqs::class)
            ->set('data.content.ui.eyebrows.value', 'Cost eyebrow updated')
            ->set('data.content.value.heading', 'Cost heading updated')
            ->set('data.content.value.intro', '<p>Cost intro updated.</p>')
            ->set('data.content.value.cards', [[
                'label' => 'TIME',
                'title' => 'Cost card updated',
                'text' => '<p>Cost card copy updated.</p>',
                'link_label' => 'Cost card link',
                'link_url' => '#fees',
            ]])
            ->set('data.content.ui.eyebrows.fees', 'Fees eyebrow updated')
            ->set('data.content.fees_comparison.heading', '<p>Fees heading <strong>updated</strong>.</p>')
            ->set('data.content.fees_comparison.cards', [[
                'is_recommended' => true,
                'title' => 'Bachelor fee card updated',
                'duration' => '18 months',
                'tagline' => 'Bachelor-only tagline',
                'bullets' => [['text' => 'Fee card point one'], ['text' => 'Fee card point two']],
                'price_mode' => 'rows',
                'price_label' => 'Estimated fees',
                'price_value' => '',
                'prices' => [['country' => 'UAE', 'amount' => 'AED 12,000']],
            ]])
            ->set('data.content.fees_comparison.callout_label', 'Fees callout label updated')
            ->set('data.content.fees_comparison.callout_value', 'Fees callout value updated')
            ->set('data.content.fees_comparison.callout_description', '<p>Fees callout copy updated.</p>')
            ->set('data.content.ui.eyebrows.faq', 'FAQ eyebrow updated')
            ->set('data.content.faq.heading', 'FAQ heading updated')
            ->set('data.content.faq.items', [[
                'question' => 'FAQ question updated?',
                'answer' => '<p>FAQ answer with <strong>rich text</strong>.</p>',
                'link_label' => 'FAQ link updated',
                'link_url' => '#fees',
            ]])
            ->assertSet('data.content.fees_comparison.cards', function ($cards): bool {
                $cards = is_array($cards) ? array_values($cards) : [];

                return ($cards[0]['title'] ?? null) === 'Bachelor fee card updated';
            })
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $feesSavedContent = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Bachelor fee card updated', $feesSavedContent['fees_comparison']['cards'][0]['title'] ?? null);

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->set('data.content.ui.chrome.nav_courses', 'Fee and FAQ edits survive page settings save')
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingPageSettings::class);
        $content = app(BachelorLandingPageSettings::class)->content;
        $this->assertSame('Bachelor fee card updated', $content['fees_comparison']['cards'][0]['title']);
        $this->assertSame(['Fee card point one', 'Fee card point two'], $content['fees_comparison']['cards'][0]['bullets']);
        $this->assertSame('AED 12,000', $content['fees_comparison']['cards'][0]['prices'][0]['amount']);
        $this->assertSame('FAQ question updated?', $content['faq']['items'][0]['question']);
        $this->assertSame('Fee and FAQ edits survive page settings save', $content['ui']['chrome']['nav_courses']);
        $this->assertSame($sharedFeesBefore, app(GbpComparisonSettings::class)->toArray());
        $this->assertSame('blp-guidance', ManageGuidance::getSlug());
        $this->assertSame('blp-admissions', ManageAdmissions::getSlug());
        $this->assertSame('blp-fees-faqs', ManageFeesFaqs::getSlug());

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('Cost eyebrow updated')
            ->assertSee('Cost heading updated')
            ->assertSee('Cost card updated')
            ->assertSee('Fees eyebrow updated')
            ->assertSee('<strong>updated</strong>', false)
            ->assertSee('Bachelor fee card updated')
            ->assertSee('Fee card point two')
            ->assertSee('AED 12,000')
            ->assertSee('Fees callout value updated')
            ->assertSee('FAQ eyebrow updated')
            ->assertSee('FAQ heading updated')
            ->assertSee('FAQ question updated?')
            ->assertSee('<strong>rich text</strong>', false);
    }

    public function test_bachelor_seo_admin_saves_search_social_and_media_library_fields_to_the_public_page(): void
    {
        $ogAsset = MediaAsset::query()->create([
            'hash' => str_repeat('e', 64),
            'original_name' => 'bachelor-og.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/bachelor-og.webp',
            'folder' => 'bachelor-landing/seo',
            'disk_env' => 'testing',
        ]);
        $twitterAsset = MediaAsset::query()->create([
            'hash' => str_repeat('f', 64),
            'original_name' => 'bachelor-social.webp',
            'mime_type' => 'image/webp',
            'url' => 'https://cdn.example.test/bachelor-social.webp',
            'folder' => 'bachelor-landing/seo',
            'disk_env' => 'testing',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $sitemapCacheKey = 'sitemap.xml.'.hash('sha256', request()->getSchemeAndHttpHost());
        Cache::put($sitemapCacheKey, 'stale sitemap', now()->addMinutes(30));

        Livewire::actingAs($admin)
            ->test(ManageSeo::class)
            ->assertSet('data.seo.twitter_card', 'summary')
            ->assertSee('Open Graph image URL')
            ->assertSee('Choose Open Graph image')
            ->set('data.seo.meta_title', 'Managed Bachelor SEO title')
            ->set('data.seo.meta_description', 'Managed description for search results and social shares.')
            ->set('data.seo.robots', 'noindex, follow')
            ->set('data.seo.og_title', 'Managed Open Graph title')
            ->set('data.seo.og_description', 'Managed Open Graph description.')
            ->set('data.seo.og_image_url_asset_id', $ogAsset->id)
            ->set('data.seo.twitter_card', 'summary_large_image')
            ->set('data.seo.twitter_title', 'Managed X card title')
            ->set('data.seo.twitter_description', 'Managed X card description.')
            ->set('data.seo.twitter_image_url_asset_id', $twitterAsset->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(Cache::has($sitemapCacheKey), 'Saving SEO must invalidate the host-specific sitemap cache.');
        app()->forgetInstance(BachelorLandingSeoSettings::class);
        $seo = app(BachelorLandingSeoSettings::class);
        $this->assertSame('Managed Bachelor SEO title', $seo->meta_title);
        $this->assertSame('Managed description for search results and social shares.', $seo->meta_description);
        $this->assertSame('noindex, follow', $seo->robots);
        $this->assertSame('Managed Open Graph title', $seo->og_title);
        $this->assertSame('Managed Open Graph description.', $seo->og_description);
        $this->assertSame('https://cdn.example.test/bachelor-og.webp', $seo->og_image_url);
        $this->assertSame('summary_large_image', $seo->twitter_card);
        $this->assertSame('Managed X card title', $seo->twitter_title);
        $this->assertSame('Managed X card description.', $seo->twitter_description);
        $this->assertSame('https://cdn.example.test/bachelor-social.webp', $seo->twitter_image_url);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('<title>Managed Bachelor SEO title</title>', false)
            ->assertSee('name="description" content="Managed description for search results and social shares."', false)
            ->assertSee('name="robots" content="noindex, follow"', false)
            ->assertSee('property="og:title" content="Managed Open Graph title"', false)
            ->assertSee('property="og:description" content="Managed Open Graph description."', false)
            ->assertSee('property="og:image" content="https://cdn.example.test/bachelor-og.webp"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('name="twitter:title" content="Managed X card title"', false)
            ->assertSee('name="twitter:description" content="Managed X card description."', false)
            ->assertSee('name="twitter:image" content="https://cdn.example.test/bachelor-social.webp"', false);

        Livewire::actingAs($admin)
            ->test(ManageSeo::class)
            ->set('data.seo.og_image_url', null)
            ->set('data.seo.og_image_url_asset_id', null)
            ->set('data.seo.twitter_image_url', null)
            ->set('data.seo.twitter_image_url_asset_id', null)
            ->call('save')
            ->assertHasNoErrors();

        app()->forgetInstance(BachelorLandingSeoSettings::class);
        $seo = app(BachelorLandingSeoSettings::class);
        $this->assertNull($seo->og_image_url);
        $this->assertNull($seo->twitter_image_url);

        $this->get(route('bachelor-landing-page'))
            ->assertOk()
            ->assertSee('property="og:image" content="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&amp;q=80&amp;auto=format&amp;fit=crop"', false)
            ->assertSee('name="twitter:image" content="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&amp;q=80&amp;auto=format&amp;fit=crop"', false);
    }

    public function test_empty_bachelor_seo_values_fall_back_consistently_for_search_social_and_schema(): void
    {
        $seo = app(BachelorLandingSeoSettings::class);
        $seo->meta_title = null;
        $seo->meta_description = null;
        $seo->og_title = null;
        $seo->og_description = null;
        $seo->twitter_title = null;
        $seo->twitter_description = null;
        $seo->twitter_card = null;
        $seo->save();
        app()->forgetInstance(BachelorLandingSeoSettings::class);

        $response = $this->get(route('bachelor-landing-page'));

        $response->assertOk()
            ->assertSee('<title>Bachelor’s Degrees in UAE &amp; GCC | Maverick Business Academy</title>', false)
            ->assertSee('property="og:title" content="Bachelor’s Degrees in UAE &amp; GCC | Maverick Business Academy"', false)
            ->assertSee('property="og:description" content="Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details."', false)
            ->assertSee('name="twitter:title" content="Bachelor’s Degrees in UAE &amp; GCC | Maverick Business Academy"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('"name":"Bachelor’s Degrees in UAE \\u0026 GCC | Maverick Business Academy"', false)
            ->assertSee('"description":"Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details."', false);
    }

    public function test_admin_content_form_is_prefilled_when_database_copy_is_empty(): void
    {
        $page = app(BachelorLandingPageSettings::class);
        $page->content = [];
        $page->save();
        app()->forgetInstance(BachelorLandingPageSettings::class);

        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(ManageHero::class)
            ->assertSet('data.content.hero.heading', 'Bachelor’s degree routes for students in the UAE and GCC')
            ->assertSet('data.content.ui.form_copy.name_placeholder', 'Your name')
            ->assertSee('Text beneath the heading')
            ->assertSee('Background image')
            ->assertDontSee('Background Video URL')
            ->assertDontSee('Headline Line 3 (Accent/Red)');

        Livewire::actingAs($admin)
            ->test(ManageExploreDegree::class)
            ->assertSet('data.content.overview.heading', 'Bachelor’s degree options for UAE and GCC students')
            ->assertSet('data.content.ui.overview_graphic.city_one', 'Dubai')
            ->assertSee('Introduction')
            ->assertSee('Degree graphic')
            ->assertSee('Comparison guide')
            ->assertSee('Degree route cards')
            ->assertDontSee('Background Video URL');

        Livewire::actingAs($admin)
            ->test(ManageGuidance::class)
            ->assertSet('data.content.questions.heading', 'Questions about the bachelor’s routes')
            ->assertSee('Questions')
            ->assertSee('Benefits')
            ->assertSee('Audience')
            ->assertSee('Process')
            ->assertSee('Audience card image 1')
            ->assertDontSee('Preview Bachelor landing page');

        Livewire::actingAs($admin)
            ->test(ManageAdmissions::class)
            ->assertSet('data.content.documents.groups', function ($groups): bool {
                $groups = is_array($groups) ? array_values($groups) : [];
                $items = data_get($groups[0] ?? [], 'items', []);
                $items = is_array($items) ? array_values($items) : [];

                return data_get($items[0] ?? [], 'text') === 'Passport copy';
            })
            ->assertSee('Admission Documents')
            ->assertSee('Route Checklist')
            ->assertSee('Counsellor')
            ->assertSee('Final CTA')
            ->assertSee('Final enquiry background image')
            ->assertDontSee('Preview Bachelor landing page');

        Livewire::actingAs($admin)
            ->test(ManageFeesFaqs::class)
            ->assertSet('data.content.value.heading', 'Compare cost and study duration')
            ->assertSee('Cost & Duration')
            ->assertSee('Fees')
            ->assertSee('FAQ')
            ->assertSee('Fee comparison cards')
            ->assertDontSee('Preview Bachelor landing page');

        Livewire::actingAs($admin)
            ->test(ManageContent::class)
            ->assertSee('Page navigation and footer copy')
            ->assertSee('Preview Bachelor landing page')
            ->assertDontSee('Prior study copy')
            ->assertDontSee('Programme route cards')
            ->assertDontSee('Programme catalogue interface copy')
            ->assertDontSee('Fees & preparation')
            ->assertDontSee('Images & media')
            ->assertDontSee('Graphic overline')
            ->assertDontSee('Programme overview — additional paragraph')
            ->assertDontSee('Hero and enquiry panel')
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
