<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'activity_logs',
            function (Blueprint $table): void {
                $table->id();

                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();

                $table->string('event', 100)->index();
                $table->string('status', 20)->index();
                $table->string('method', 10);
                $table->string('path', 2048);
                $table->string('resource_type', 100)->nullable();
                $table->unsignedBigInteger('resource_id')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->unsignedSmallInteger('response_status');
                $table->json('context')->nullable();
                $table->timestamps();

                $table->index([
                    'resource_type',
                    'resource_id',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
