<?php

namespace App\Services;

use App\Models\CareerApplication;
use App\Models\CareerApplicationOutbox;
use App\Models\OpenPosition;
use App\Models\ZapierWebhook;
use App\Support\ResumeFile;
use App\Support\ZapierEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CareerApplicationService
{
    private const RESUME_DISK = 'career';

    private const COMPLETE_STATUSES = ['sent', 'skipped'];

    public function __construct(
        private FormMailer $formMailer,
        private ZapierWebhookDispatcher $zapierWebhookDispatcher,
    ) {}

    /**
     * Persist the application and its private resume before attempting any
     * external delivery. Repeating the same idempotency key resumes delivery
     * instead of creating another application or resending completed work.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(Request $request, OpenPosition $position, array $data, UploadedFile $resume): CareerApplication
    {
        $type = ResumeFile::detect($resume);
        if ($type === null || ResumeFile::mime($type) === null) {
            throw new \InvalidArgumentException('The resume type could not be verified.');
        }

        $key = $this->idempotencyKey($request, $position, $data, $resume);
        $requestHash = $this->requestHash($position, $data, $resume);
        $existing = CareerApplication::query()->where('idempotency_key', $key)->first();

        if ($existing) {
            $this->ensureSameRequest($existing, $requestHash);
            $this->process($existing, true);

            return $existing;
        }

        $reference = (string) Str::uuid();
        $path = $reference.'/resume.'.$type;

        try {
            $this->storeResume($resume, $path);
        } catch (Throwable $e) {
            $this->discardResume($path);
            throw $e;
        }

        try {
            $application = DB::transaction(function () use ($reference, $key, $requestHash, $path, $position, $data, $resume, $type): CareerApplication {
                $application = CareerApplication::query()->create([
                    'reference' => $reference,
                    'position_id' => $position->id,
                    'position_title' => $position->title,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'linkedin' => $data['linkedin'] ?? null,
                    'message' => $data['message'] ?? null,
                    'idempotency_key' => $key,
                    'request_hash' => $requestHash,
                    'resume_disk' => self::RESUME_DISK,
                    'resume_path' => $path,
                    'resume_original_name' => ResumeFile::normalizedName($resume, $type),
                    'resume_mime_type' => ResumeFile::mime($type),
                    'resume_size' => $this->resumeSize($resume),
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);

                $application->outbox()->create([
                    'dedupe_key' => 'mail:'.$application->id,
                    'channel' => 'mail',
                    'payload' => [
                        'fields' => $this->mailFields($application),
                        'subject' => 'New Career Application: '.$application->position_title,
                        'reply_to' => $application->email,
                    ],
                    'status' => 'pending',
                    'available_at' => now(),
                ]);

                $webhooks = ZapierWebhook::query()
                    ->forEvent(ZapierEvents::CAREER_APPLICATION_SUBMITTED)
                    ->where('is_enabled', true)
                    ->get();

                foreach ($webhooks as $webhook) {
                    $application->outbox()->create([
                        'dedupe_key' => 'zapier:'.$application->id.':'.$webhook->id,
                        'channel' => 'zapier',
                        'webhook_id' => $webhook->id,
                        'payload' => $this->crmPayload($application),
                        'status' => 'pending',
                        'available_at' => now(),
                    ]);
                }

                return $application;
            });
        } catch (Throwable $e) {
            $this->discardResume($path);

            // A concurrent retry may have won the unique idempotency-key
            // insert. Reuse that durable application rather than losing it.
            $existing = CareerApplication::query()->where('idempotency_key', $key)->first();
            if ($existing) {
                $this->ensureSameRequest($existing, $requestHash);
                $this->process($existing, true);

                return $existing;
            }

            throw $e;
        }

        $this->process($application, true);

        return $application;
    }

    /**
     * Process due outbox rows for one application. A forced request retry can
     * retry failed rows immediately; the scheduler only processes due rows.
     */
    public function process(CareerApplication $application, bool $force = false): void
    {
        $rows = CareerApplicationOutbox::query()
            ->where('career_application_id', $application->id)
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $this->processRow($row, $force);
        }

        $this->syncApplicationStatus($application);
    }

    /**
     * Process a bounded batch from the scheduler, including stale claims left
     * by a worker or PHP process that stopped mid-delivery.
     */
    public function processDue(int $limit = 50): int
    {
        $limit = max(1, min($limit, 200));
        $now = now();

        CareerApplicationOutbox::query()
            ->where('status', 'processing')
            ->where('updated_at', '<=', $now->copy()->subMinutes(15))
            ->update([
                'status' => 'failed',
                'available_at' => $now,
                'updated_at' => $now,
            ]);

        $applicationIds = CareerApplicationOutbox::query()
            ->whereIn('status', ['pending', 'failed'])
            ->where(function ($query) use ($now): void {
                $query->whereNull('available_at')
                    ->orWhere('available_at', '<=', $now);
            })
            ->limit($limit)
            ->pluck('career_application_id')
            ->unique()
            ->values();

        $processed = 0;
        foreach ($applicationIds as $applicationId) {
            $application = CareerApplication::query()->find($applicationId);
            if (! $application) {
                continue;
            }

            $this->process($application);
            $processed++;
        }

        return $processed;
    }

    private function processRow(CareerApplicationOutbox $row, bool $force): bool
    {
        if (! in_array($row->status, ['pending', 'failed'], true)) {
            return false;
        }

        $now = now();
        $claim = CareerApplicationOutbox::query()
            ->whereKey($row->id)
            ->whereIn('status', ['pending', 'failed'])
            ->when(! $force, function (Builder $query) use ($now): void {
                $query->where(function ($query) use ($now): void {
                    $query->whereNull('available_at')
                        ->orWhere('available_at', '<=', $now);
                });
            })
            ->increment('attempts', 1, [
                'status' => 'processing',
                'updated_at' => $now,
            ]);

        if ($claim !== 1) {
            return false;
        }

        $row->refresh();

        try {
            $result = $this->deliver($row);

            if ($result['status'] === 'sent') {
                $row->forceFill([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'available_at' => null,
                    'last_error' => null,
                ])->save();
            } elseif ($result['status'] === 'skipped') {
                $row->forceFill([
                    'status' => 'skipped',
                    'available_at' => null,
                    'last_error' => $result['message'],
                ])->save();
            } else {
                $this->markFailed($row, $result['message']);
            }

            return $result['status'] === 'sent' || $result['status'] === 'skipped';
        } catch (Throwable $e) {
            report($e);
            $this->markFailed($row, $e->getMessage());

            return false;
        }
    }

    /**
     * @return array{status: 'sent'|'failed'|'skipped', message: string}
     */
    private function deliver(CareerApplicationOutbox $row): array
    {
        $application = $row->application;
        if (! $application) {
            return ['status' => 'failed', 'message' => 'The career application no longer exists.'];
        }

        if ($row->channel === 'mail') {
            $payload = $row->payload ?? [];
            $sent = $this->formMailer->send(
                $payload['fields'] ?? [],
                (string) ($payload['subject'] ?? 'New Career Application'),
                [
                    'reply_to' => $payload['reply_to'] ?? $application->email,
                    'attachments' => [[
                        'disk' => $application->resume_disk,
                        'path' => $application->resume_path,
                        'name' => $application->resume_original_name,
                        'mime' => $application->resume_mime_type,
                    ]],
                ],
            );

            return $sent
                ? ['status' => 'sent', 'message' => 'Mail sent.']
                : ['status' => 'failed', 'message' => 'Mail delivery failed.'];
        }

        if ($row->channel === 'zapier') {
            $webhook = ZapierWebhook::query()->find($row->webhook_id);
            if (! $webhook || ! $webhook->is_enabled) {
                return ['status' => 'skipped', 'message' => 'The CRM webhook is disabled or no longer exists.'];
            }

            $result = $this->zapierWebhookDispatcher->dispatchToWebhook($webhook, $row->payload ?? []);

            return $result['ok']
                ? ['status' => 'sent', 'message' => $result['message']]
                : ['status' => 'failed', 'message' => $result['message']];
        }

        return ['status' => 'failed', 'message' => 'Unknown outbox delivery channel.'];
    }

    private function markFailed(CareerApplicationOutbox $row, string $message): void
    {
        $exponent = min(6, max(0, (int) $row->attempts - 1));
        $delay = min(60, 2 ** $exponent);

        $row->forceFill([
            'status' => 'failed',
            'available_at' => now()->addMinutes($delay),
            'last_error' => mb_substr($message !== '' ? $message : 'Delivery failed.', 0, 2000),
        ])->save();
    }

    private function syncApplicationStatus(CareerApplication $application): void
    {
        $statuses = $application->outbox()->pluck('status');
        $mailStatus = $application->outbox()->where('channel', 'mail')->value('status');

        if ($mailStatus !== 'sent') {
            $status = $mailStatus === 'failed' ? 'failed' : 'pending';
        } else {
            $complete = $statuses->every(
                fn (string $status): bool => in_array($status, self::COMPLETE_STATUSES, true)
            );
            $status = $complete ? 'sent' : 'pending';
        }

        $application->forceFill(['status' => $status])->save();
    }

    private function ensureSameRequest(CareerApplication $application, string $requestHash): void
    {
        if (! hash_equals((string) $application->request_hash, $requestHash)) {
            throw new \InvalidArgumentException('The idempotency key belongs to a different application.');
        }
    }

    private function discardResume(string $path): void
    {
        try {
            Storage::disk(self::RESUME_DISK)->delete($path);
        } catch (Throwable $cleanupError) {
            report($cleanupError);
        }
    }

    private function storeResume(UploadedFile $resume, string $path): void
    {
        $source = $resume->getRealPath();
        if (! is_string($source) || ! is_readable($source)) {
            throw new \RuntimeException('The uploaded resume could not be read.');
        }

        $stream = fopen($source, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('The uploaded resume could not be opened.');
        }

        try {
            $stored = Storage::disk(self::RESUME_DISK)->put($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new \RuntimeException('The private resume could not be stored.');
        }
    }

    private function resumeSize(UploadedFile $resume): int
    {
        $path = $resume->getRealPath();
        $size = is_string($path) && is_file($path) ? filesize($path) : false;

        return $size === false ? (int) $resume->getSize() : (int) $size;
    }

    private function idempotencyKey(Request $request, OpenPosition $position, array $data, UploadedFile $resume): string
    {
        $provided = $request->header('Idempotency-Key');
        if (! is_string($provided) || trim($provided) === '') {
            $provided = $request->input('idempotency_key', '');
        }
        $provided = is_scalar($provided) ? trim((string) $provided) : '';

        if ($provided !== '') {
            return hash('sha256', 'provided:'.$position->id.':'.$provided);
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : (string) $request->ip();

        return hash('sha256', implode('|', [
            'fallback',
            $sessionId,
            $position->id,
            strtolower((string) ($data['email'] ?? '')),
            $this->requestHash($position, $data, $resume),
        ]));
    }

    private function requestHash(OpenPosition $position, array $data, UploadedFile $resume): string
    {
        $path = $resume->getRealPath();
        $resumeHash = is_string($path) && is_file($path) ? hash_file('sha256', $path) : false;
        if ($resumeHash === false) {
            $resumeHash = hash('sha256', (string) $resume->getClientOriginalName().'|'.(string) $resume->getSize());
        }

        return hash('sha256', serialize([
            $position->id,
            $data['name'] ?? '',
            $data['email'] ?? '',
            $data['phone'] ?? '',
            $data['linkedin'] ?? '',
            $data['message'] ?? '',
            $resumeHash,
        ]));
    }

    /**
     * @return array<string, string>
     */
    private function mailFields(CareerApplication $application): array
    {
        return [
            'Position' => $application->position_title,
            'Name' => $application->name,
            'Email' => $application->email,
            'Phone' => $application->phone ?? '',
            'LinkedIn' => $application->linkedin ?? '',
            'Message' => $application->message ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function crmPayload(CareerApplication $application): array
    {
        return [
            'application_id' => $application->id,
            'application_reference' => $application->reference,
            'idempotency_key' => $application->idempotency_key,
            'position_id' => $application->position_id,
            'position' => $application->position_title,
            'name' => $application->name,
            'email' => $application->email,
            'phone' => $application->phone ?? '',
            'linkedin' => $application->linkedin ?? '',
            'message' => $application->message ?? '',
        ];
    }
}
