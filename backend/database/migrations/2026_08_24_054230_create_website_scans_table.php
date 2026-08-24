<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_scans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('website_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('status', 20)
                ->default('pending');

            $table->unsignedSmallInteger('max_pages');
            $table->unsignedInteger('request_delay_ms');
            $table->unsignedSmallInteger('timeout_seconds');

            $table->unsignedInteger('pages_discovered')
                ->default(0);

            $table->jsonb('crawl_result')
                ->nullable();

            $table->jsonb('analysis_result')
                ->nullable();

            $table->text('error_message')
                ->nullable();

            $table->timestamp('started_at')
                ->nullable();

            $table->timestamp('completed_at')
                ->nullable();

            $table->timestamps();

            $table->index([
                'website_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_scans');
    }
};
