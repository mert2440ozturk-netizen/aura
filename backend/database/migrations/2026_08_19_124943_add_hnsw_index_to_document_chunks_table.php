<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            <<<'SQL'
            CREATE INDEX document_chunks_embedding_hnsw_index
            ON document_chunks
            USING hnsw (embedding vector_cosine_ops)
            WITH (m = 16, ef_construction = 64)
            SQL
        );
    }

    public function down(): void
    {
        DB::statement(
            'DROP INDEX IF EXISTS '
            . 'document_chunks_embedding_hnsw_index'
        );
    }
};
