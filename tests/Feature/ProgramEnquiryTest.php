<?php

namespace Tests\Feature;

use App\Mail\FormAutoReplyMail;
use App\Mail\GenericFormMail;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Models\ZapierWebhook;
use App\Support\ZapierEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\FakesRecaptcha;
use Tests\TestCase;

class ProgramEnquiryTest extends TestCase
{
    use FakesRecaptcha;

    use RefreshDatabase;

    public function test_enquiry_allows_empty_optional_message(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $response = $this->from('/programs/sample')->post('/programs/enquire', [
            'programme' => 'Executive MBA',
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'country' => 'UAE',
            'study_mode' => 'Online',
            'qualification' => 'bachelor',
            'message' => '',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertRedirectToRoute('thank-you');
        $response->assertSessionHas('thank_you_previous_url', 'http://localhost/programs/sample');

        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail) {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $values->get('Programme') === 'Executive MBA'
                && $values->get('Country') === 'UAE'
                && $values->get('Study mode') === 'Online'
                && $values->get('Qualification') === "Bachelor's Degree"
                && ! $values->has('Message');
        });
    }

    public function test_enquiry_requires_core_fields(): void
    {
        $response = $this->post('/programs/enquire', []);

        $response->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_enquiry_dispatches_zapier_webhook_when_configured(): void
    {
        Mail::fake();
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);

        ZapierWebhook::create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/enquiry',
            'is_enabled' => true,
        ]);

        $response = $this->from('/programs/sample')->post('/programs/enquire', [
            'programme' => 'Executive MBA',
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'country' => 'UAE',
            'study_mode' => 'Online',
            'qualification' => 'bachelor',
            'message' => 'Interested in intake dates.',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertRedirectToRoute('thank-you');
        Mail::assertNotSent(FormAutoReplyMail::class);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://hooks.zapier.com/hooks/catch/enquiry'
                && $request['name'] === 'Jane Doe'
                && $request['programme'] === 'Executive MBA'
                && $request['_event'] === ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED;
        });
    }

    public function test_invalid_recaptcha_blocks_program_enquiry_mail(): void
    {
        Mail::fake();
        $this->fakeRecaptcha(false);

        $response = $this->from('/programs/sample')->post('/programs/enquire', [
            'programme' => 'Executive MBA',
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'invalid-token',
        ]);

        $response->assertRedirect(url('/programs/sample').'#enquire');
        $response->assertSessionHasErrors('recaptcha');
        Mail::assertNothingSent();
        Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify');
    }

    public function test_validation_and_mail_failure_redirect_to_enquire_anchor_and_render_old_input(): void
    {
        $category = ProgramCategory::query()->create([
            'name' => 'MBA',
            'slug' => 'mba-enquiry-test',
            'is_active' => true,
        ]);

        $program = Program::query()->create([
            'program_category_id' => $category->id,
            'title' => 'Executive MBA Test',
            'slug' => 'executive-mba-enquiry-test',
            'description' => 'Program detail enquiry test.',
            'is_active' => true,
        ]);

        $validationResponse = $this->from(route('programs.show', $program->slug).'#enquire')
            ->post('/programs/enquire', [
                'name' => 'Jane Doe',
                'email' => 'not-an-email',
                'phone' => '',
            ]);

        $validationResponse->assertRedirect(route('programs.show', $program->slug).'#enquire');
        $validationResponse->assertSessionHasErrors(['email', 'phone']);

        $validationPage = $this->get(route('programs.show', $program->slug));
        $validationPage->assertOk();
        $validationPage->assertSee('value="Jane Doe"', false);
        $validationPage->assertSee('aria-invalid="true"', false);
        $validationPage->assertSee('class="form-error-msg" role="alert"', false);

        $this->fakeRecaptcha();
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP down'));

        $mailFailResponse = $this->from(route('programs.show', $program->slug))
            ->post('/programs/enquire', [
                'programme' => $program->title,
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'phone' => '+971 50 000 0000',
                'country' => 'UAE',
                'preferred_program' => $program->id,
                'qualification' => 'bachelor',
                'message' => 'Please share intake dates.',
                'g-recaptcha-response' => 'test-token',
            ]);

        $mailFailResponse->assertRedirect(route('programs.show', $program->slug).'#enquire');
        $mailFailResponse->assertSessionHas('error');

        $page = $this->get(route('programs.show', $program->slug));
        $page->assertOk();
        $page->assertSee('We could not send your enquiry right now.');
        $page->assertSee('value="Jane Doe"', false);
        $page->assertSee('value="jane@example.com"', false);
        $page->assertSee('value="UAE"', false);
        $page->assertSee('value="'.$program->id.'" selected', false);
        $page->assertSee('value="bachelor" selected', false);
        $page->assertSee('Please share intake dates.');
    }
}
