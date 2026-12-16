<?php

namespace App\Mail;

use App\Settings\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class FormAutoReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public const DEFAULT_SUBJECT = 'Thank you for your interest in Maverick Business Academy London';

    public function __construct(
        public string $emailSubject = self::DEFAULT_SUBJECT,
        public ?string $fromAddress = null,
        public ?string $fromName = null,
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: filled($this->fromAddress)
                ? new Address($this->fromAddress, $this->fromName ?: '')
                : null,
            replyTo: filled($this->replyToAddress)
                ? [new Address($this->replyToAddress)]
                : [],
            subject: $this->emailSubject,
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'Auto-Submitted' => 'auto-replied',
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
                'Precedence' => 'bulk',
            ],
        );
    }

    public function content(): Content
    {
        $site = safe_settings(SiteSettings::class);

        return new Content(
            view: 'emails.form-auto-reply',
            text: 'emails.form-auto-reply-text',
            with: [
                'heading' => $this->emailSubject,
                'logoUrl' => $this->absoluteUrl(
                    media_url($site->logo_white_url ?? null, 'https://mbalondon.org.uk/assets/images/logo-white.png?v=1784704976')
                ),
                'siteName' => 'Maverick Business Academy London',
            ],
        );
    }

    /**
     * Emails need absolute URLs — relative asset paths resolved against app.url.
     */
    private function absoluteUrl(?string $url): ?string
    {
        if (! $url || ! str_starts_with($url, '/')) {
            return $url;
        }

        return rtrim((string) config('app.url'), '/').$url;
    }
}
