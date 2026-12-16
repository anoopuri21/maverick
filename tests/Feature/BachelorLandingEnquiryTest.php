<?php

namespace Tests\Feature;

use App\Mail\FormAutoReplyMail;
use App\Mail\GenericFormMail;
use App\Models\ZapierWebhook;
use App\Services\FormMailer;
use App\Support\ZapierEvents;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\FakesRecaptcha;
use Tests\TestCase;

class BachelorLandingEnquiryTest extends TestCase
{
    use FakesRecaptcha;
    use RefreshDatabase;

    public function test_valid_enquiry_uses_the_masters_public_field_contract_and_is_sent(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $response = $this->from(route('bachelor-landing-page'))->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'country' => 'United Arab Emirates',
            'program' => 'BBA (Rushford)',
            'start_timeline' => '1-3-months',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Thank you. Your enquiry has been sent to admissions.')
            ->assertJsonPath('redirect_url', route('thank-you'));
        $response->assertSessionHas('thank_you_previous_url', route('bachelor-landing-page'));
        Mail::assertSent(FormAutoReplyMail::class, fn (FormAutoReplyMail $mail): bool => $mail->hasTo('jane@example.com')
            && $mail->bcc === []);
        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail): bool {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $mail->emailSubject === 'Bachelor programme enquiry: BBA (Rushford)'
                && $mail->hasReplyTo('jane@example.com')
                && $values->get('Name') === 'Jane Doe'
                && $values->get('Email') === 'jane@example.com'
                && $values->get('Phone / WhatsApp') === '+971 50 000 0000'
                && $values->get('Program interested in') === 'BBA (Rushford)'
                && $values->get('Country') === 'United Arab Emirates'
                && $values->get('How soon you want to start') === '1–3 months';
        });
    }

    public function test_enquiry_requires_the_same_core_contact_fields_as_masters(): void
    {
        $response = $this->postJson('/bachelor-enquiry', []);

        $response->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'phone']);
        $response->assertJsonMissingValidationErrors(['country', 'program', 'start_timeline']);
    }

    public function test_optional_route_fields_may_be_left_blank(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk();
        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail): bool {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $values->get('Program interested in') === null
                && $values->get('How soon you want to start') === null;
        });
    }

    public function test_invalid_optional_select_values_are_rejected_before_side_effects(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'program' => 'Unapproved programme',
            'start_timeline' => 'tomorrow',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['program', 'start_timeline']);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_invalid_recaptcha_prevents_mail_and_zapier_dispatch(): void
    {
        Mail::fake();
        ZapierWebhook::query()->create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry',
            'is_enabled' => true,
        ]);
        $this->fakeRecaptcha(false, [
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'program' => 'BBA (Rushford)',
            'g-recaptcha-response' => 'invalid-token',
        ]);

        $response->assertUnprocessable()->assertJsonPath('message', 'Complete the security check and try again.');
        Mail::assertNothingSent();
        Http::assertNotSent(fn ($request) => $request->url() === 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry');
    }

    public function test_honeypot_submissions_are_silently_dropped_before_mail_captcha_or_zapier(): void
    {
        Mail::fake();
        ZapierWebhook::query()->create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry',
            'is_enabled' => true,
        ]);
        Http::fake();

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'phone' => '123',
            'website' => 'https://spam.example',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Your enquiry has been received.')
            ->assertJsonPath('redirect_url', route('thank-you'));
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_successful_submission_dispatches_a_flat_legacy_compatible_zapier_payload(): void
    {
        Mail::fake();
        ZapierWebhook::query()->create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry',
            'is_enabled' => true,
        ]);
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'country' => 'United Arab Emirates',
            'program' => 'BSc (GAU)',
            'start_timeline' => '3-6-months',
            'website' => '',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk();
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry'
                && $request['name'] === 'Jane Doe'
                && $request['email'] === 'jane@example.com'
                && $request['country'] === 'United Arab Emirates'
                && $request['program'] === 'BSc (GAU)'
                && $request['programme'] === 'BSc (GAU)'
                && $request['start_timeline'] === '3–6 months'
                && $request['qualification'] === ''
                && $request['_event'] === ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED
                && isset($request['_triggered_at'])
                && ! isset($request['website']);
        });
    }

    public function test_zapier_failure_does_not_prevent_the_enquiry_confirmation(): void
    {
        Mail::fake();
        $webhook = ZapierWebhook::query()->create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry',
            'is_enabled' => true,
        ]);
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('unavailable', 500),
        ]);

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk()->assertJsonPath('message', 'Thank you. Your enquiry has been sent to admissions.');
        $this->assertSame('failed', $webhook->fresh()->last_status);
    }

    public function test_email_failure_keeps_a_retry_error_but_still_dispatches_the_crm_lead(): void
    {
        ZapierWebhook::query()->create([
            'event_key' => ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry',
            'is_enabled' => true,
        ]);
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP down'));

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'program' => 'BBA (Rushford)',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertStatus(503)->assertJsonPath('message', 'We could not send your enquiry just now. Please try again in a moment.');
        Http::assertSent(fn ($request) => $request->url() === 'https://hooks.zapier.com/hooks/catch/bachelor-enquiry'
            && $request['_event'] === ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED);
    }

    public function test_recaptcha_config_exposes_only_the_public_site_key(): void
    {
        config([
            'services.recaptcha.enabled' => true,
            'services.recaptcha.site_key' => 'public-site-key',
            'services.recaptcha.secret_key' => 'private-secret-key',
        ]);

        $response = $this->getJson('/bachelor-enquiry/config');

        $response->assertOk()->assertExactJson([
            'recaptcha_enabled' => true,
            'recaptcha_site_key' => 'public-site-key',
        ]);
        $this->assertStringNotContainsString('private-secret-key', $response->getContent());
    }

    public function test_bachelor_enquiry_route_keeps_the_web_csrf_stack_and_throttle(): void
    {
        $route = Route::getRoutes()->getByName('bachelor-enquiry.submit');
        $this->assertNotNull($route);
        $this->assertNotContains(ValidateCsrfToken::class, $route->excludedMiddleware());
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains('throttle:5,1', $route->gatherMiddleware());
    }

    public function test_non_json_bachelor_enquiry_redirects_to_thank_you_page(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $previousPage = route('bachelor-landing-page');
        $response = $this->from($previousPage)->post('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertRedirectToRoute('thank-you');
        $response->assertSessionHas('thank_you_previous_url', $previousPage);
        Mail::assertSent(FormAutoReplyMail::class, fn (FormAutoReplyMail $mail): bool => $mail->hasTo('jane@example.com'));
    }

    public function test_auto_reply_failure_does_not_block_bachelor_enquiry_success(): void
    {
        $this->fakeRecaptcha();
        $this->mock(FormMailer::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andReturn(true);
            $mock->shouldReceive('sendAutoReply')->once()->with('jane@example.com')->andReturn(false);
        });

        $response = $this->from(route('bachelor-landing-page'))->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk()->assertJsonPath('redirect_url', route('thank-you'));
    }

    public function test_non_json_bachelor_enquiry_failures_redirect_to_hero_anchor(): void
    {
        $validationResponse = $this->post('/bachelor-enquiry', []);
        $validationResponse->assertRedirect(route('bachelor-landing-page').'#hero-enquiry');
        $validationResponse->assertSessionHasErrors(['name', 'email', 'phone']);

        Mail::fake();
        $this->fakeRecaptcha(false);
        $recaptchaResponse = $this->post('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'invalid-token',
        ]);
        $recaptchaResponse->assertRedirect(route('bachelor-landing-page').'#hero-enquiry');
        $recaptchaResponse->assertSessionHasErrors('recaptcha');
        Mail::assertNothingSent();

        $this->fakeRecaptcha();
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP down'));
        $mailFailResponse = $this->post('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'g-recaptcha-response' => 'test-token',
        ]);
        $mailFailResponse->assertRedirect(route('bachelor-landing-page').'#hero-enquiry');
        $mailFailResponse->assertSessionHas('error');
    }
}
