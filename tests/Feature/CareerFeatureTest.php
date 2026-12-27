<?php

namespace Tests\Feature;

use App\Mail\GenericFormMail;
use App\Models\OpenPosition;
use App\Settings\CareerPageSettings;
use App\Settings\CareerSeoSettings;
use App\Settings\ZohoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesRecaptcha;
use Tests\TestCase;

class CareerFeatureTest extends TestCase
{
    use FakesRecaptcha;
    use RefreshDatabase;

    public function test_career_page_lists_only_open_positions_with_job_details_and_application_controls(): void
    {
        $this->createPosition([
            'title' => 'Senior Admissions Advisor',
            'department' => 'Admissions',
            'location' => 'Dubai, UAE',
            'employment_type' => 'Full-time',
            'description' => '<p>Guide prospective students through their enrolment journey.</p>',
            'responsibilities' => '<ul><li>Advise students</li></ul>',
            'requirements' => '<p>Relevant customer experience</p>',
        ]);
        $this->createPosition(['title' => 'Inactive Role', 'is_active' => false]);
        $this->createPosition(['title' => 'Closed Role', 'closed_at' => now()->subDay()->toDateString()]);

        $response = $this->get(route('career'));

        $response->assertOk();
        $response->assertSee('Senior Admissions Advisor');
        $response->assertSee('Guide prospective students through their enrolment journey.');
        $response->assertSee('Responsibilities');
        $response->assertSee('Requirements');
        $response->assertSee('data-career-position', false);
        $response->assertSee('data-career-apply', false);
        $response->assertSee('accept=".pdf,.doc,.docx"', false);
        $response->assertSee('name="website"', false);
        $response->assertDontSee('Inactive Role');
        $response->assertDontSee('Closed Role');
    }

    public function test_career_application_validates_basic_fields_and_resume_type(): void
    {
        $position = $this->createPosition();

        $response = $this->from(route('career'))->post(route('career.apply'), [
            'position_id' => $position->id,
            'name' => '',
            'email' => 'not-an-email',
            'resume' => $this->pdfUpload('resume.exe'),
        ]);

        $response->assertRedirect(route('career'));
        $response->assertSessionHasErrors(['name', 'email', 'resume']);
    }

    public function test_valid_career_application_sends_position_details_and_resume_attachment(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $this->useCareerRecipient();
        $position = $this->createPosition(['title' => 'Marketing Coordinator']);

        $response = $this->from(route('career'))->post(route('career.apply'), [
            'position_id' => $position->id,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+971 50 000 0000',
            'linkedin' => 'https://www.linkedin.com/in/ada',
            'message' => 'I am excited about this role.',
            'website' => '',
            'resume' => $this->pdfUpload(),
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertRedirectToRoute('thank-you');

        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail) use ($position): bool {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $mail->hasTo('careers-test@example.com')
                && $mail->replyToAddress === 'ada@example.com'
                && $values->get('Position') === $position->title
                && $values->get('Name') === 'Ada Lovelace'
                && count($mail->attachments) === 1;
        });
    }

    public function test_filled_honeypot_silently_drops_application_without_mail(): void
    {
        Mail::fake();
        $position = $this->createPosition();

        $response = $this->from(route('career'))->post(route('career.apply'), [
            'position_id' => $position->id,
            'name' => 'Spam Bot',
            'email' => 'spam@example.com',
            'website' => 'https://spam.example',
            'resume' => $this->pdfUpload(),
        ]);

        $response->assertRedirectToRoute('thank-you');
        Mail::assertNotSent(GenericFormMail::class);
    }

    public function test_invalid_recaptcha_blocks_application_mail(): void
    {
        Mail::fake();
        $this->fakeRecaptcha(false);
        $position = $this->createPosition();

        $response = $this->from(route('career'))->post(route('career.apply'), [
            'position_id' => $position->id,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'website' => '',
            'resume' => $this->pdfUpload(),
            'g-recaptcha-response' => 'invalid-token',
        ]);

        $response->assertSessionHasErrors('recaptcha');
        Mail::assertNotSent(GenericFormMail::class);
    }

    public function test_inactive_position_cannot_receive_an_application(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();
        $position = $this->createPosition(['is_active' => false]);

        $response = $this->from(route('career'))->post(route('career.apply'), [
            'position_id' => $position->id,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'website' => '',
            'resume' => $this->pdfUpload(),
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertSessionHasErrors('position_id');
        Mail::assertNotSent(GenericFormMail::class);
    }

    public function test_career_hero_has_shared_cinematic_markup_and_a_positions_anchor(): void
    {
        $this->createPosition();

        $page = app(CareerPageSettings::class);
        $page->eyebrow = null;
        $page->heading = null;
        $page->heading_italic = null;
        $page->description = null;
        $page->hero_background_image = null;
        $page->hero_background_image_asset_id = null;
        $page->cta_label = null;
        $page->save();
        app()->forgetInstance(CareerPageSettings::class);

        $response = $this->get(route('career'));

        $response->assertOk();
        $response->assertSee('cinematic-hero career-hero', false);
        $response->assertSee('assets/css/components/cinematic-hero.css', false);
        $response->assertSee('CAREERS AT MAVERICK');
        $response->assertSee('Explore Open Roles');
        $response->assertSee('<em>At Maverick</em>', false);
        $response->assertSee('Explore open positions at Maverick Business Academy. Review the job details and apply for the role that matches your experience and goals.');
        $response->assertSee('href="#open-positions"', false);
        $response->assertSee('View Open Positions');
        $response->assertSee('id="open-positions"', false);
        $response->assertSee('data-career-accordion', false);
        $response->assertSee('assets/images/homepage/mba.jpg', false);
    }

    public function test_career_hero_uses_admin_managed_copy_and_background(): void
    {
        $page = app(CareerPageSettings::class);
        $page->eyebrow = 'JOIN OUR TEAM';
        $page->heading = 'Find your next role';
        $page->heading_italic = 'Grow with us';
        $page->description = '<p>Custom career description.</p>';
        $page->hero_background_image = 'assets/images/homepage/business.jpg';
        $page->hero_background_image_asset_id = null;
        $page->cta_label = 'Browse open roles';
        $page->save();
        app()->forgetInstance(CareerPageSettings::class);

        $response = $this->get(route('career'));

        $response->assertOk();
        $response->assertSee('JOIN OUR TEAM');
        $response->assertSee('Find your next role');
        $response->assertSee('<em>Grow with us</em>', false);
        $response->assertSee('Custom career description.');
        $response->assertSee('Browse open roles');
        $response->assertSee('assets/images/homepage/business.jpg', false);
        $response->assertDontSee('Build Your Future With Us');
    }

    public function test_career_hero_settings_migration_preserves_custom_admin_copy(): void
    {
        $page = app(CareerPageSettings::class);
        $page->eyebrow = 'Careers at Maverick';
        $page->heading = 'Custom admin heading';
        $page->description = 'Explore open roles at Maverick Business Academy and find a team where your ambition and experience can make a difference.';
        $page->save();

        $seo = app(CareerSeoSettings::class);
        $seo->meta_description = 'Custom admin SEO description';
        $seo->save();

        $migration = require database_path('migrations/2026_12_27_000002_add_cinematic_hero_to_career_page_settings.php');
        $migration->up();

        app()->forgetInstance(CareerPageSettings::class);
        app()->forgetInstance(CareerSeoSettings::class);

        $this->assertSame('CAREERS AT MAVERICK', app(CareerPageSettings::class)->eyebrow);
        $this->assertSame('Custom admin heading', app(CareerPageSettings::class)->heading);
        $this->assertSame(
            'Explore open positions at Maverick Business Academy. Review the job details and apply for the role that matches your experience and goals.',
            app(CareerPageSettings::class)->description
        );
        $this->assertSame('Custom admin SEO description', app(CareerSeoSettings::class)->meta_description);
    }

    private function createPosition(array $attributes = []): OpenPosition
    {
        return OpenPosition::create(array_merge([
            'title' => 'Open Position',
            'department' => 'People',
            'location' => 'London, UK',
            'employment_type' => 'Full-time',
            'summary' => 'Join our team.',
            'description' => '<p>Job description</p>',
            'is_active' => true,
            'sort_order' => 0,
        ], $attributes));
    }

    private function pdfUpload(string $name = 'resume.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF"
        );
    }

    private function useCareerRecipient(): void
    {
        $zoho = app(ZohoSettings::class);
        $zoho->enabled = false;
        $zoho->default_recipient = 'careers-test@example.com';
        $zoho->additional_recipients = [];
        $zoho->save();
    }
}
