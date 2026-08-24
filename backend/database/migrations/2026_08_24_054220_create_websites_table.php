<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('department_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('name', 150);
            $table->text('base_url');

            $table->unsignedSmallInteger('max_pages')
                ->default(20);

            $table->unsignedInteger('request_delay_ms')
                ->default(500);

            $table->unsignedSmallInteger('timeout_seconds')
                ->default(10);

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->unique([
                'department_id',
                'base_url',
            ]);

            $table->index([
                'department_id',
                'is_active',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
