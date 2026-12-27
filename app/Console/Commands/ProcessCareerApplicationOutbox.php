<?php

namespace App\Console\Commands;

use App\Services\CareerApplicationService;
use Illuminate\Console\Command;

class ProcessCareerApplicationOutbox extends Command
{
    protected $signature = 'career:process-outbox
                            {--limit=50 : Maximum number of due outbox rows to inspect}';

    protected $description = 'Retry due career application mail and CRM deliveries';

    public function handle(CareerApplicationService $careerApplications): int
    {
        $processed = $careerApplications->processDue((int) $this->option('limit'));
        $this->info("Processed {$processed} career application(s) with due deliveries.");

        return self::SUCCESS;
    }
}
