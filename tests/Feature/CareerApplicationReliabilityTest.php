<?php

namespace Tests\Feature;

use App\Mail\GenericFormMail;
use App\Models\CareerApplication;
use App\Models\OpenPosition;
use App\Models\ZapierWebhook;
use App\Services\CareerApplicationService;
use App\Settings\ZohoSettings;
use App\Support\ZapierEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesRecaptcha;
use Tests\TestCase;

class CareerApplicationReliabilityTest extends TestCase
{
    use FakesRecaptcha;
    use RefreshDatabase;

    public function test_application_resume_is_private_and_delivery_is_durable(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);
        $this->useCareerRecipient();
        $position = $this->createPosition();
        $webhook = ZapierWebhook::create([
            'event_key' => ZapierEvents::CAREER_APPLICATION_SUBMITTED,
            'label' => 'Career CRM',
            'url' => 'https://hooks.zapier.com/hooks/catch/career',
            'is_enabled' => true,
        ]);

        $response = $this->from(route('career'))->post(route('career.apply'), $this->applicationData($position), [
            'Idempotency-Key' => 'career-application-1',
        ]);

        $response->assertRedirectToRoute('thank-you');
        $application = CareerApplication::query()->sole();
        Storage::disk('career')->assertExists($application->resume_path);
        $this->assertSame('career', $application->resume_disk);
        $this->assertSame('application/pdf', $application->resume_mime_type);
        $this->assertSame('resume.pdf', $application->resume_original_name);
        $this->assertDatabaseHas('career_application_outbox', [
            'career_application_id' => $application->id,
            'channel' => 'mail',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('career_application_outbox', [
            'career_application_id' => $application->id,
            'channel' => 'zapier',
            'webhook_id' => $webhook->id,
            'status' => 'sent',
        ]);
        Mail::assertSent(GenericFormMail::class);
        Http::assertSent(fn ($request): bool => isset($request['application_reference'])
            && $request['application_reference'] === $application->reference
            && $request['idempotency_key'] === $application->idempotency_key);
    }

    public function test_same_idempotency_key_reuses_application_and_does_not_resend_mail(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $this->useCareerRecipient();
        $position = $this->createPosition();

        foreach (['first', 'second'] as $attempt) {
            $response = $this->from(route('career'))->post(
                route('career.apply'),
                $this->applicationData($position),
                ['Idempotency-Key' => 'career-retry-key']
            );
            $response->assertRedirectToRoute('thank-you');
        }

        $this->assertSame(1, CareerApplication::query()->count());
        $this->assertCount(1, Storage::disk('career')->allFiles());
        Mail::assertSentCount(1);
    }

    public function test_idempotency_key_cannot_be_reused_for_a_different_application(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $this->useCareerRecipient();
        $position = $this->createPosition();

        $first = $this->from(route('career'))->post(
            route('career.apply'),
            $this->applicationData($position),
            ['Idempotency-Key' => 'career-retry-key']
        );
        $first->assertRedirectToRoute('thank-you');

        $different = $this->applicationData($position);
        $different['name'] = 'A Different Applicant';
        $second = $this->from(route('career'))->post(
            route('career.apply'),
            $different,
            ['Idempotency-Key' => 'career-retry-key']
        );

        $second->assertRedirect(route('career'));
        $second->assertSessionHas('error');
        $this->assertSame(1, CareerApplication::query()->count());
        Mail::assertSentCount(1);
    }

    public function test_mail_failure_keeps_application_resume_and_failed_outbox_row(): void
    {
        Storage::fake('career');
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->fakeRecaptcha();
        $this->useCareerRecipient();
        $position = $this->createPosition();

        $response = $this->from(route('career'))->post(route('career.apply'), $this->applicationData($position));

        $response->assertRedirect(route('career'));
        $response->assertSessionHas('error', 'We could not send your application right now. Please try again.');
        $application = CareerApplication::query()->sole();
        Storage::disk('career')->assertExists($application->resume_path);
        $this->assertDatabaseHas('career_application_outbox', [
            'career_application_id' => $application->id,
            'channel' => 'mail',
            'status' => 'failed',
        ]);
        $outbox = $application->outbox()->where('channel', 'mail')->sole();
        $this->assertSame(1, $outbox->attempts);
        $this->assertTrue($outbox->available_at->greaterThan(now()));
        $this->assertSame(0, app(CareerApplicationService::class)->processDue());
    }

    public function test_crm_failure_does_not_block_thank_you_and_due_retry_completes_outbox(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha(true, [
            'hooks.zapier.com/*' => Http::response('Error', 500),
        ]);
        $this->useCareerRecipient();
        $position = $this->createPosition();
        ZapierWebhook::create([
            'event_key' => ZapierEvents::CAREER_APPLICATION_SUBMITTED,
            'url' => 'https://hooks.zapier.com/hooks/catch/career-retry',
            'is_enabled' => true,
        ]);

        $response = $this->from(route('career'))->post(route('career.apply'), $this->applicationData($position));
        $response->assertRedirectToRoute('thank-you');

        $application = CareerApplication::query()->sole();
        $outbox = $application->outbox()->where('channel', 'zapier')->sole();
        $this->assertSame('failed', $outbox->status);
        $this->assertSame(1, $outbox->attempts);
        $this->assertTrue($outbox->available_at->greaterThan(now()));
        $this->assertSame(0, app(CareerApplicationService::class)->processDue());

        $outbox->update(['available_at' => now()->subMinute()]);
        Http::fake([
            'hooks.zapier.com/*' => Http::response('ok', 200),
        ]);

        $this->assertSame(1, app(CareerApplicationService::class)->processDue());
        $this->assertSame('sent', $outbox->fresh()->status);
        $this->assertSame('sent', $application->fresh()->status);
    }

    public function test_stale_processing_claim_is_recovered_and_delivered(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $this->useCareerRecipient();
        $position = $this->createPosition();

        $response = $this->from(route('career'))->post(
            route('career.apply'),
            $this->applicationData($position),
            ['Idempotency-Key' => 'stale-outbox-claim']
        );
        $response->assertRedirectToRoute('thank-you');

        $application = CareerApplication::query()->sole();
        $outbox = $application->outbox()->where('channel', 'mail')->sole();
        $outbox->forceFill([
            'status' => 'processing',
            'attempts' => 2,
            'available_at' => now(),
            'updated_at' => now()->subMinutes(16),
        ])->save();

        $this->assertSame(1, app(CareerApplicationService::class)->processDue());
        $this->assertSame('sent', $outbox->fresh()->status);
        $this->assertSame(3, $outbox->fresh()->attempts);
    }

    public function test_resume_content_and_filename_must_agree(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $position = $this->createPosition();
        $data = $this->applicationData($position);
        $data['resume'] = $this->pdfUpload('resume.docx');

        $response = $this->from(route('career'))->post(route('career.apply'), $data);

        $response->assertRedirect(route('career'));
        $response->assertSessionHasErrors('resume');
        $this->assertSame(0, CareerApplication::query()->count());
        $this->assertCount(0, Storage::disk('career')->allFiles());
    }

    public function test_resume_mime_cannot_override_invalid_file_contents(): void
    {
        Storage::fake('career');
        Mail::fake();
        $this->fakeRecaptcha();
        $position = $this->createPosition();
        $data = $this->applicationData($position);
        $data['resume'] = UploadedFile::fake()->createWithContent('resume.pdf', 'plain text, not a PDF');

        $response = $this->from(route('career'))->post(route('career.apply'), $data);

        $response->assertRedirect(route('career'));
        $response->assertSessionHasErrors('resume');
        $this->assertSame(0, CareerApplication::query()->count());
        $this->assertCount(0, Storage::disk('career')->allFiles());
    }

    public function test_outbox_command_is_discoverable_and_runs_without_due_rows(): void
    {
        $this->artisan('career:process-outbox', ['--limit' => 1])
            ->assertSuccessful();
    }

    public function test_career_disk_is_not_publicly_served(): void
    {
        $this->assertFalse(config('filesystems.disks.career.serve'));
        $this->assertSame('private', config('filesystems.disks.career.visibility'));
        $localRoot = rtrim((string) config('filesystems.disks.local.root'), '/');
        $careerRoot = rtrim((string) config('filesystems.disks.career.root'), '/');
        $this->assertFalse(
            $careerRoot === $localRoot || str_starts_with($careerRoot, $localRoot.'/'),
            'The private career disk must be outside the served local disk root.'
        );
    }

    private function createPosition(): OpenPosition
    {
        return OpenPosition::query()->create([
            'title' => 'Marketing Coordinator',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationData(OpenPosition $position): array
    {
        return [
            'position_id' => $position->id,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+971 50 000 0000',
            'linkedin' => 'https://www.linkedin.com/in/ada',
            'message' => 'I am excited about this role.',
            'website' => '',
            'resume' => $this->pdfUpload(),
            'g-recaptcha-response' => 'test-token',
        ];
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
