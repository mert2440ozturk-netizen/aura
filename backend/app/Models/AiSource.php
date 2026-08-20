<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'document_id',
        'document_title',
        'chunk_index',
        'page_number',
        'source',
        'similarity_score',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'chunk_index' => 'integer',
            'page_number' => 'integer',
            'similarity_score' => 'float',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
