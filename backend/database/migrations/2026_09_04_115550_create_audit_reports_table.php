<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('website_scan_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('overall_score', 5, 2);
            $table->decimal('seo_score', 5, 2);
            $table->decimal('security_score', 5, 2);
            $table->decimal('performance_score', 5, 2);
            $table->decimal('accessibility_score', 5, 2);

            $table->jsonb('weights');
            $table->jsonb('weighted_scores');

            $table->text('general_assessment');

            $table->jsonb(
                'priority_recommendations'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_reports');
    }
};
