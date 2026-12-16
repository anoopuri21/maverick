<?php

namespace Tests\Feature;

use App\Mail\FormAutoReplyMail;
use App\Mail\GenericFormMail;
use App\Services\FormMailer;
use App\Settings\SiteSettings;
use App\Settings\ZohoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FormMailerTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalize_rows_skips_empty_and_honeypot_fields(): void
    {
        $rows = app(FormMailer::class)->normalizeRows([
            'Name' => 'Ada',
            'Phone' => '',
            'website' => 'http://spam.test',
            '_token' => 'abc',
            'Message' => '<b>Hello</b> world',
        ]);

        $this->assertSame([
            ['label' => 'Name', 'value' => 'Ada'],
            ['label' => 'Message', 'value' => 'Hello world'],
        ], $rows);
    }

    public function test_send_uses_default_mailer_when_zoho_disabled(): void
    {
        Mail::fake();

        $ok = app(FormMailer::class)->send([
            'Email' => 'visitor@example.com',
            'Note' => '',
        ], 'Test subject');

        $this->assertTrue($ok);
        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail) {
            $values = collect($mail->rows)->pluck('value', 'label');

            return $mail->hasTo('admissions@mbalondon.org.uk')
                && $values->get('Email') === 'visitor@example.com'
                && ! $values->has('Note');
        });
    }

    public function test_send_selects_zoho_mailer_when_zoho_is_enabled(): void
    {
        $zoho = app(ZohoSettings::class);
        $zoho->enabled = true;
        $zoho->default_recipient = 'admissions@example.com';
        $zoho->additional_recipients = [];
        $zoho->save();

        $pendingMail = \Mockery::mock();
        $pendingMail->shouldReceive('send')
            ->once()
            ->with(\Mockery::type(GenericFormMail::class));

        $mailer = \Mockery::mock();
        $mailer->shouldReceive('to')
            ->once()
            ->with(['admissions@example.com'])
            ->andReturn($pendingMail);

        Mail::shouldReceive('mailer')
            ->once()
            ->with('zoho')
            ->andReturn($mailer);

        $this->assertTrue(app(FormMailer::class)->send([
            'Name' => 'Ada',
        ], 'Bachelor programme enquiry'));
    }

    public function test_send_bccs_unique_valid_additional_recipients(): void
    {
        Mail::fake();

        $zoho = app(ZohoSettings::class);
        $zoho->default_recipient = 'primary@example.com';
        $zoho->additional_recipients = [
            ['email' => 'ops@example.com'],
            ['email' => 'ops@example.com'],
            ['email' => 'primary@example.com'],
            ['email' => 'not-an-email'],
            ['email' => str_repeat('a', 255).'@example.com'],
        ];
        $zoho->save();

        $this->assertTrue(app(FormMailer::class)->send([
            'Name' => 'Ada',
        ], 'Test subject'));

        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail) {
            return $mail->hasTo('primary@example.com')
                && $mail->hasBcc('ops@example.com')
                && count($mail->bcc) === 1
                && ! $mail->hasBcc('primary@example.com')
                && ! $mail->hasBcc('not-an-email')
                && ! $mail->hasBcc(str_repeat('a', 255).'@example.com');
        });
    }

    public function test_form_recipient_override_takes_precedence_while_additional_recipients_remain_bcc(): void
    {
        Mail::fake();

        $zoho = app(ZohoSettings::class);
        $zoho->default_recipient = 'primary@example.com';
        $zoho->additional_recipients = [
            ['email' => 'ops@example.com'],
            ['email' => 'form@example.com'],
        ];
        $zoho->save();

        $this->assertTrue(app(FormMailer::class)->send([
            'Name' => 'Ada',
        ], 'Test subject', [
            'to' => 'form@example.com',
        ]));

        Mail::assertSent(GenericFormMail::class, function (GenericFormMail $mail) {
            return $mail->hasTo('form@example.com')
                && ! $mail->hasTo('primary@example.com')
                && $mail->hasBcc('ops@example.com')
                && ! $mail->hasBcc('form@example.com');
        });
    }

    public function test_send_uses_fazil_as_final_fallback_when_other_recipients_are_empty(): void
    {
        Mail::fake();

        $zoho = app(ZohoSettings::class);
        $zoho->default_recipient = null;
        $zoho->additional_recipients = [];
        $zoho->save();

        $site = app(SiteSettings::class);
        $site->email = null;
        $site->save();

        $this->assertTrue(app(FormMailer::class)->send([
            'Name' => 'Ada',
        ], 'Test subject'));

        Mail::assertSent(GenericFormMail::class, fn (GenericFormMail $mail): bool =>
            $mail->hasTo('fazil@mbalondon.org.uk')
        );
    }

    public function test_send_never_throws_on_empty_fields(): void
    {
        $this->assertFalse(app(FormMailer::class)->send([], 'Empty'));
    }

    public function test_send_auto_reply_sends_directly_to_visitor_without_bcc_and_with_loop_headers(): void
    {
        Mail::fake();

        $zoho = app(ZohoSettings::class);
        $zoho->enabled = false;
        $zoho->default_recipient = 'primary@example.com';
        $zoho->reply_to = 'admissions@example.com';
        $zoho->username = 'noreply@example.com';
        $zoho->from_name = 'Maverick Business Academy London';
        $zoho->additional_recipients = [
            ['email' => 'ops@example.com'],
        ];
        $zoho->save();

        $ok = app(FormMailer::class)->sendAutoReply('  student@example.com  ');

        $this->assertTrue($ok);
        Mail::assertSent(FormAutoReplyMail::class, function (FormAutoReplyMail $mail): bool {
            $headers = $mail->headers()->text;
            $content = $mail->content();
            $html = $mail->render();
            $text = view('emails.form-auto-reply-text', $content->with)->render();

            return $mail->hasTo('student@example.com')
                && $mail->bcc === []
                && $mail->hasFrom('noreply@example.com', 'Maverick Business Academy London')
                && $mail->hasReplyTo('admissions@example.com')
                && $mail->emailSubject === FormAutoReplyMail::DEFAULT_SUBJECT
                && $mail->envelope()->subject === FormAutoReplyMail::DEFAULT_SUBJECT
                && $content->text === 'emails.form-auto-reply-text'
                && ($headers['Auto-Submitted'] ?? null) === 'auto-replied'
                && ($headers['X-Auto-Response-Suppress'] ?? null) === 'OOF, AutoReply'
                && ($headers['Precedence'] ?? null) === 'bulk'
                && str_contains($html, 'Thank you for your interest in Maverick Business Academy London!')
                && str_contains($html, 'href="https://www.mbalondon.org.uk"')
                && str_contains($html, 'https://www.youtube.com/watch?v=0p9zgdziZeE')
                && str_contains($html, 'https://wa.me/message/BXVYSU64TZGHP1')
                && str_contains($text, 'https://www.mbalondon.org.uk')
                && str_contains($text, 'https://www.youtube.com/watch?v=0p9zgdziZeE')
                && str_contains($text, 'https://wa.me/message/BXVYSU64TZGHP1');
        });
    }

    public function test_send_auto_reply_falls_back_reply_to_primary_recipient_and_uses_zoho_when_enabled(): void
    {
        $zoho = app(ZohoSettings::class);
        $zoho->enabled = true;
        $zoho->reply_to = null;
        $zoho->default_recipient = 'primary@example.com';
        $zoho->additional_recipients = [['email' => 'ops@example.com']];
        $zoho->save();

        $pendingMail = \Mockery::mock();
        $pendingMail->shouldReceive('send')
            ->once()
            ->with(\Mockery::on(fn ($mail): bool => $mail instanceof FormAutoReplyMail
                && $mail->replyToAddress === 'primary@example.com'));
        $pendingMail->shouldNotReceive('bcc');

        $mailer = \Mockery::mock();
        $mailer->shouldReceive('to')
            ->once()
            ->with('student@example.com')
            ->andReturn($pendingMail);

        Mail::shouldReceive('mailer')
            ->once()
            ->with('zoho')
            ->andReturn($mailer);

        $this->assertTrue(app(FormMailer::class)->sendAutoReply('student@example.com'));
    }

    public function test_send_auto_reply_skips_invalid_email_and_handles_smtp_failure(): void
    {
        Mail::fake();

        $this->assertFalse(app(FormMailer::class)->sendAutoReply(''));
        $this->assertFalse(app(FormMailer::class)->sendAutoReply('not-an-email'));
        Mail::assertNothingSent();

        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP down'));
        $this->assertFalse(app(FormMailer::class)->sendAutoReply('student@example.com'));
    }
}
