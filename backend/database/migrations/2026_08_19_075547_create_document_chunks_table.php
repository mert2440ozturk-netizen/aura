<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::create('document_chunks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedInteger('chunk_index');

            $table->unsignedInteger('page_number')
                ->nullable();

            $table->string('source');

            $table->text('content');

            $table->vector('embedding', dimensions: 384)
                ->nullable();

            $table->timestamps();

            $table->unique([
                'document_id',
                'chunk_index',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_chunks');
    }
};
