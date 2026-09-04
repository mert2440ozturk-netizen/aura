<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'status',
        'page_count',
        'processing_error',
    ];

    protected function casts(): array // sayısal alanların PHP tarafında gerçekten sayı olarak gelmesini sağlar.
    {
        return [
            'file_size' => 'integer',
            'page_count' => 'integer',
        ];
    }

    public function user(): BelongsTo // her dokümanın bir kullanıcıya ait olduğunu belirtir.
    {
        return $this->belongsTo(User::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunk::class);
    }

    public function aiSources(): HasMany
    {
        return $this->hasMany(AiSource::class);
    }

    public const CATEGORY_GENERAL = 'general';

    public const CATEGORY_WEB_STANDARDS = 'web_standards';

    public const CATEGORIES = [
        self::CATEGORY_GENERAL,
        self::CATEGORY_WEB_STANDARDS,
    ];

}
