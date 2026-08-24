<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteScan extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CRAWLING = 'crawling';

    public const STATUS_ANALYZING = 'analyzing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'website_id',
        'user_id',
        'status',
        'max_pages',
        'request_delay_ms',
        'timeout_seconds',
        'pages_discovered',
        'crawl_result',
        'analysis_result',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'max_pages' => 'integer',
            'request_delay_ms' => 'integer',
            'timeout_seconds' => 'integer',
            'pages_discovered' => 'integer',
            'crawl_result' => 'array',
            'analysis_result' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
