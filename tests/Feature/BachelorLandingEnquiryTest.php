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

    public function test_valid_enquiry_is_sent_and_returns_a_confirmed_response(): void
    {
        Mail::fake();
        $this->fakeRecaptcha();

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'programme' => 'BBA (Rushford)',
            'country' => 'United Arab Emirates',
            'qualification' => 'Diploma',
            'g-recaptcha-response' => 'test-token',
        ]);

        $response->assertOk()->assertJsonPath('message', 'Thank you. Your enquiry has been sent to admissions.');
        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail): bool {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $values->get('Name') === 'Jane Doe'
                && $values->get('Programme of interest') === 'BBA (Rushford)'
                && $values->get('Country') === 'United Arab Emirates';
        });
    }

    public function test_enquiry_requires_the_core_contact_and_route_details(): void
    {
        $response = $this->postJson('/bachelor-enquiry', []);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'name', 'email', 'phone', 'programme', 'country',
        ]);
    }

    public function test_invalid_recaptcha_prevents_an_enquiry_email(): void
    {
        Mail::fake();
        $this->fakeRecaptcha(false);

        $response = $this->postJson('/bachelor-enquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971 50 000 0000',
            'programme' => 'BBA (Rushford)',
            'country' => 'United Arab Emirates',
            'g-recaptcha-response' => 'invalid-token',
        ]);

        $response->assertUnprocessable()->assertJsonPath('message', 'Complete the security check and try again.');
        Mail::assertNothingSent();
    }
}
