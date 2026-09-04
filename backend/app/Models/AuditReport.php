<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_scan_id',
        'overall_score',
        'seo_score',
        'security_score',
        'performance_score',
        'accessibility_score',
        'weights',
        'weighted_scores',
        'general_assessment',
        'priority_recommendations',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'float',
            'seo_score' => 'float',
            'security_score' => 'float',
            'performance_score' => 'float',
            'accessibility_score' => 'float',
            'weights' => 'array',
            'weighted_scores' => 'array',
            'priority_recommendations' => 'array',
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
