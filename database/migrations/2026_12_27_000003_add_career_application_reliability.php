<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('position_id')->index();
            $table->string('position_title');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('linkedin')->nullable();
            $table->text('message')->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->string('request_hash', 64);
            $table->string('resume_disk', 50);
            $table->string('resume_path');
            $table->string('resume_original_name', 180);
            $table->string('resume_mime_type', 100);
            $table->unsignedBigInteger('resume_size');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });

        Schema::create('career_application_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_application_id')
                ->constrained('career_applications')
                ->cascadeOnDelete();
            $table->string('dedupe_key', 100)->unique();
            $table->string('channel', 20);
            $table->unsignedBigInteger('webhook_id')->nullable()->index();
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at']);
            $table->index(['career_application_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_application_outbox');
        Schema::dropIfExists('career_applications');
    }
};
