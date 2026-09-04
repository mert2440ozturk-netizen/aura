<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_metrics', function (Blueprint $table) {
            $table->id();

            $table->foreignId('website_scan_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('category', 30);
            $table->string('metric_key', 150);
            $table->jsonb('metric_value');

            $table->string('unit', 30)
                ->nullable();

            $table->text('page_url')
                ->nullable();

            $table->timestamps();

            $table->index([
                'website_scan_id',
                'category',
            ]);

            $table->index([
                'website_scan_id',
                'metric_key',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_metrics');
    }
};
