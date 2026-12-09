<?php

namespace Tests\Feature;

use App\Mail\GenericFormMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'country' => 'United Arab Emirates',
            'program' => 'BBA (Rushford)',
            'start_timeline' => '1-3-months',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk()->assertJsonPath('message', 'Thank you. Your enquiry has been sent to admissions.');
        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail): bool {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $values->get('Name') === 'Jane Doe'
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

    public function test_invalid_recaptcha_prevents_an_enquiry_email(): void
    {
        Mail::fake();
        $this->fakeRecaptcha(false);

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'program' => 'BBA (Rushford)',
            'g-recaptcha-response' => 'invalid-token',
        ]);

        $response->assertUnprocessable()->assertJsonPath('message', 'Complete the security check and try again.');
        Mail::assertNothingSent();
    }
}
