<?php

namespace App\Services;

use App\Mail\FormAutoReplyMail;
use App\Mail\GenericFormMail;
use App\Settings\SiteSettings;
use App\Settings\ZohoSettings;
use App\Support\ResumeFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FormMailer
{
    private const MAX_VALUE_LENGTH = 5000;

    private const SKIP_KEYS = [
        '_token',
        '_method',
        'website',
        'honeypot',
        'resume',
        'g-recaptcha-response',
    ];

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $options  to (email or email list), reply_to, labels, attachments
     *         (UploadedFile list or private stored-file descriptors)
     */
    public function send(array $fields, string $subject, array $options = []): bool
    {
        try {
            $rows = $this->normalizeRows($fields, $options['labels'] ?? []);

            if ($rows === []) {
                logger()->info('FormMailer skipped send: no non-empty fields.');

                return false;
            }

            $zoho = safe_settings(ZohoSettings::class);
            $site = safe_settings(SiteSettings::class);

            $toRecipients = $this->normalizeRecipients($options['to'] ?? null);
            if ($toRecipients === []) {
                $toRecipients = $this->resolvePrimaryRecipients($zoho, $site);
            }

            $bccRecipients = $this->normalizeRecipients($zoho->additional_recipients ?? []);
            $toLookup = array_fill_keys(array_map('strtolower', $toRecipients), true);
            $bccRecipients = array_values(array_filter(
                $bccRecipients,
                fn (string $recipient): bool => ! isset($toLookup[strtolower($recipient)])
            ));

            $replyTo = $options['reply_to']
                ?? (filled($zoho->reply_to ?? null) ? $zoho->reply_to : null)
                ?? $this->firstEmailValue($rows);

            [$fromAddress, $fromName] = $this->resolveSender($zoho);

            $mailable = new GenericFormMail(
                $subject,
                $rows,
                $fromAddress,
                $fromName,
                $replyTo,
            );

            $this->attachUploadedFiles($mailable, $options['attachments'] ?? []);

            $mailer = $this->resolveMailer($zoho);
            $pendingMail = $mailer->to($toRecipients);

            if ($bccRecipients !== []) {
                $pendingMail->bcc($bccRecipients);
            }

            $pendingMail->send($mailable);

            return true;
        } catch (Throwable $e) {
            logger()->error('FormMailer failed: '.$e->getMessage(), [
                'subject' => $subject,
            ]);

            return false;
        }
    }

    /**
     * Send a non-blocking thank-you confirmation email directly to the visitor.
     * Uses the configured Zoho/default mailer without BCCing admin recipients.
     */
    public function sendAutoReply(?string $recipientEmail, ?string $subject = null): bool
    {
        $mailSubject = filled($subject)
            ? trim((string) $subject)
            : FormAutoReplyMail::DEFAULT_SUBJECT;

        try {
            $recipients = $this->normalizeRecipients($recipientEmail);

            if ($recipients === []) {
                logger()->info('FormMailer skipped auto-reply: invalid or empty recipient email.');

                return false;
            }

            $zoho = safe_settings(ZohoSettings::class);
            $site = safe_settings(SiteSettings::class);

            [$fromAddress, $fromName] = $this->resolveSender($zoho);
            $replyTo = $this->normalizeRecipients($zoho->reply_to ?? null)[0]
                ?? $this->resolvePrimaryRecipients($zoho, $site)[0]
                ?? null;

            $mailable = new FormAutoReplyMail(
                $mailSubject,
                $fromAddress,
                $fromName ?: 'Maverick Business Academy London',
                $replyTo,
            );

            $this->resolveMailer($zoho)
                ->to($recipients[0])
                ->send($mailable);

            return true;
        } catch (Throwable $e) {
            logger()->error('FormMailer auto-reply failed: '.$e->getMessage(), [
                'subject' => $mailSubject,
            ]);

            return false;
        }
    }

    /**
     * Attach temporary uploads or durable files from a non-public disk.
     *
     * @param  mixed  $attachments
     */
    private function attachUploadedFiles(GenericFormMail $mailable, mixed $attachments): void
    {
        if ($attachments === null || $attachments === []) {
            return;
        }

        if (! is_array($attachments)) {
            throw new \InvalidArgumentException('Email attachments must be provided as a list of files.');
        }

        foreach ($attachments as $attachment) {
            if ($attachment instanceof UploadedFile) {
                $path = $attachment->getRealPath();

                if (! is_string($path) || $path === '' || ! is_file($path)) {
                    throw new \InvalidArgumentException('The uploaded attachment could not be read.');
                }

                $resumeType = ResumeFile::detect($attachment);
                $mailable->attach($path, [
                    'as' => $this->attachmentName($attachment, $resumeType),
                    'mime' => $this->attachmentMimeType($attachment, $resumeType),
                ]);

                continue;
            }

            if (
                is_array($attachment)
                && isset($attachment['path'])
                && is_string($attachment['path'])
                && $attachment['path'] !== ''
            ) {
                $this->attachStoredFile($mailable, $attachment);

                continue;
            }

            throw new \InvalidArgumentException('Email attachments must be uploaded or stored files.');
        }
    }

    /**
     * @param  array{disk?: string, path: string, name?: string, mime?: string}  $attachment
     */
    private function attachStoredFile(GenericFormMail $mailable, array $attachment): void
    {
        $disk = $attachment['disk'] ?? 'career';
        $path = $attachment['path'] ?? null;
        $originalName = $attachment['name'] ?? (is_string($path) ? basename($path) : 'resume');
        $mime = $attachment['mime'] ?? 'application/octet-stream';

        if (
            ! is_string($disk) || $disk === ''
            || ! is_string($path) || $path === ''
            || ! is_string($originalName) || ! is_string($mime)
        ) {
            throw new \InvalidArgumentException('The stored attachment descriptor is invalid.');
        }

        $storage = Storage::disk($disk);

        if (! $storage->exists($path)) {
            throw new \InvalidArgumentException('The stored attachment could not be read.');
        }

        $name = $this->sanitizeAttachmentName($originalName);
        $mime = (string) $mime;
        $allowed = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $mime = in_array($mime, $allowed, true) ? $mime : 'application/octet-stream';

        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            $absolutePath = $storage->path($path);
            if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
                throw new \InvalidArgumentException('The stored attachment could not be read.');
            }

            // Keep the same mailable attachment shape as temporary uploads.
            $mailable->attach($absolutePath, [
                'as' => $name,
                'mime' => $mime,
            ]);

            return;
        }

        $contents = $storage->get($path);
        if (! is_string($contents)) {
            throw new \InvalidArgumentException('The stored attachment could not be read.');
        }

        $mailable->attachData($contents, $name, ['mime' => $mime]);
    }

    private function attachmentName(UploadedFile $attachment, ?string $resumeType = null): string
    {
        return ResumeFile::normalizedName($attachment, $resumeType);
    }

    private function attachmentMimeType(UploadedFile $attachment, ?string $resumeType = null): string
    {
        $resumeType ??= ResumeFile::detect($attachment);
        if ($resumeType !== null && ResumeFile::mime($resumeType) !== null) {
            return (string) ResumeFile::mime($resumeType);
        }

        // Never trust the client-supplied Content-Type header. Unknown file
        // types remain attachments, but are labelled as generic binary data.
        $mime = $attachment->getMimeType();
        $allowed = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        return is_string($mime) && in_array($mime, $allowed, true)
            ? $mime
            : 'application/octet-stream';
    }

    private function sanitizeAttachmentName(string $originalName): string
    {
        $originalName = str_replace('\\', '/', $originalName);
        $name = basename($originalName);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'resume';
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'resume';
        }

        return mb_substr($name, 0, 180);
    }

    /**
     * @return \Illuminate\Contracts\Mail\Mailer
     */
    private function resolveMailer(object $zoho)
    {
        return ! empty($zoho->enabled) ? Mail::mailer('zoho') : Mail::mailer();
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveSender(object $zoho): array
    {
        $fromAddress = filled($zoho->username ?? null) ? trim((string) $zoho->username) : null;
        $fromName = filled($zoho->from_name ?? null) ? trim((string) $zoho->from_name) : null;

        return [$fromAddress, $fromName];
    }

    /**
     * @return list<string>
     */
    private function resolvePrimaryRecipients(object $zoho, object $site): array
    {
        $recipients = $this->normalizeRecipients($zoho->default_recipient ?? null);
        if ($recipients !== []) {
            return $recipients;
        }

        $recipients = $this->normalizeRecipients($site->email ?? null);
        if ($recipients !== []) {
            return $recipients;
        }

        $fallback = filled(config('site.fallback_email'))
            ? trim((string) config('site.fallback_email'))
            : 'fazil@mbalondon.org.uk';

        return [$fallback];
    }

    /**
     * Accept email strings or Filament repeater rows, then filter and deduplicate them.
     *
     * @return list<string>
     */
    private function normalizeRecipients(mixed $recipients): array
    {
        if (is_string($recipients)) {
            $recipients = [$recipients];
        }

        if (! is_array($recipients)) {
            return [];
        }

        $validRecipients = [];

        foreach ($recipients as $recipient) {
            if (is_array($recipient)) {
                $recipient = $recipient['email'] ?? null;
            }

            if (! is_string($recipient)) {
                continue;
            }

            $email = trim($recipient);
            if (
                $email === ''
                || strlen($email) > 254
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            ) {
                continue;
            }

            $validRecipients[strtolower($email)] = $email;
        }

        return array_values($validRecipients);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $labels
     * @return list<array{label: string, value: string}>
     */
    public function normalizeRows(array $fields, array $labels = []): array
    {
        $rows = [];

        foreach ($fields as $key => $value) {
            if (in_array((string) $key, self::SKIP_KEYS, true)) {
                continue;
            }

            $text = $this->sanitizeValue($value);

            if ($text === '') {
                continue;
            }

            $label = $labels[$key] ?? $this->humanizeKey((string) $key);
            $rows[] = [
                'label' => $label,
                'value' => $text,
            ];
        }

        return $rows;
    }

    private function sanitizeValue(mixed $value): string
    {
        if (is_array($value)) {
            $value = implode(', ', array_map(fn ($item) => $this->sanitizeValue($item), $value));
        }

        $text = trim(strip_tags((string) $value));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        if (mb_strlen($text) > self::MAX_VALUE_LENGTH) {
            $text = mb_substr($text, 0, self::MAX_VALUE_LENGTH);
        }

        return $text;
    }

    private function humanizeKey(string $key): string
    {
        if ($key === '') {
            return 'Field';
        }

        if (str_contains($key, ' ')) {
            return $key;
        }

        return ucwords(str_replace(['_', '-'], ' ', $key));
    }

    /**
     * @param  list<array{label: string, value: string}>  $rows
     */
    private function firstEmailValue(array $rows): ?string
    {
        foreach ($rows as $row) {
            if (filter_var($row['value'], FILTER_VALIDATE_EMAIL)) {
                return $row['value'];
            }
        }

        return null;
    }
}
