<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteIssue extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'seo',
        'security',
        'performance',
        'accessibility',
    ];

    public const SEVERITIES = [
        'critical',
        'high',
        'medium',
        'low',
    ];

    protected $fillable = [
        'website_scan_id',
        'category',
        'code',
        'severity',
        'message',
        'recommendation',
        'page_url',
    ];

    public function scan(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteScan::class,
            'website_scan_id'
        );
    }
}
