<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_scan_id',
        'category',
        'metric_key',
        'metric_value',
        'unit',
        'page_url',
    ];

    protected function casts(): array
    {
        return [
            'metric_value' => 'array',
        ];
    }

    public function scan(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteScan::class,
            'website_scan_id'
        );
    }
}
