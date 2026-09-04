<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_issues', function (Blueprint $table) {
            $table->id();

            $table->foreignId('website_scan_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('category', 30);
            $table->string('code', 150);
            $table->string('severity', 10);
            $table->text('message');

            $table->text('recommendation')
                ->nullable();

            $table->text('page_url')
                ->nullable();

            $table->timestamps();

            $table->index([
                'website_scan_id',
                'severity',
            ]);

            $table->index([
                'website_scan_id',
                'category',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_issues');
    }
};
