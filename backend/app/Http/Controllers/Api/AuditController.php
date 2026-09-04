<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Website;
use App\Models\WebsiteIssue;
use App\Models\WebsiteScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AuditController extends Controller
{
    public function show(
        Request $request,
        WebsiteScan $scan
    ): JsonResponse {
        $scan->loadMissing('website');

        Gate::authorize('view', $scan->website);

        $filters = $request->validate([
            'severity' => [
                'nullable',
                Rule::in(WebsiteIssue::SEVERITIES),
            ],
            'category' => [
                'nullable',
                Rule::in(WebsiteIssue::CATEGORIES),
            ],
        ]);

        $issuesQuery = $scan->issues()
            ->orderByRaw(
                "CASE severity
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                    ELSE 5
                END"
            )
            ->orderBy('id');

        if (isset($filters['severity'])) {
            $issuesQuery->where(
                'severity',
                $filters['severity']
            );
        }

        if (isset($filters['category'])) {
            $issuesQuery->where(
                'category',
                $filters['category']
            );
        }

        $issues = $issuesQuery->get();

        $scan->load([
            'auditReport',
            'metrics',
            'user:id,name,email',
        ]);

        $report = $scan->auditReport;

        return response()->json([
            'scan' => [
                'id' => $scan->id,
                'website_id' => $scan->website_id,
                'status' => $scan->status,
                'pages_discovered' => (
                $scan->pages_discovered
                ),
                'started_at' => (
                $scan->started_at?->toISOString()
                ),
                'completed_at' => (
                $scan->completed_at?->toISOString()
                ),
                'created_at' => (
                $scan->created_at?->toISOString()
                ),
            ],
            'website' => [
                'id' => $scan->website->id,
                'name' => $scan->website->name,
                'base_url' => (
                $scan->website->base_url
                ),
            ],
            'scores' => $report === null
                ? null
                : [
                    'overall' => (
                    $report->overall_score
                    ),
                    'seo' => $report->seo_score,
                    'security' => (
                    $report->security_score
                    ),
                    'performance' => (
                    $report->performance_score
                    ),
                    'accessibility' => (
                    $report->accessibility_score
                    ),
                    'weights' => $report->weights,
                    'weighted_scores' => (
                    $report->weighted_scores
                    ),
                ],
            'ai_report' => $report === null
                ? null
                : [
                    'general_assessment' => (
                    $report->general_assessment
                    ),
                    'priority_recommendations' => (
                    $report
                        ->priority_recommendations
                    ),
                ],
            'filters' => [
                'severity' => (
                    $filters['severity'] ?? null
                ),
                'category' => (
                    $filters['category'] ?? null
                ),
            ],
            'issues' => $issues->map(
                fn (WebsiteIssue $issue): array => [
                    'id' => $issue->id,
                    'category' => $issue->category,
                    'code' => $issue->code,
                    'severity' => $issue->severity,
                    'message' => $issue->message,
                    'recommendation' => (
                    $issue->recommendation
                    ),
                    'page_url' => $issue->page_url,
                ]
            ),
            'metrics' => $scan->metrics->map(
                fn ($metric): array => [
                    'id' => $metric->id,
                    'category' => $metric->category,
                    'key' => $metric->metric_key,
                    'value' => $metric->metric_value,
                    'unit' => $metric->unit,
                    'page_url' => $metric->page_url,
                ]
            ),
        ]);
    }

    public function history(
        Website $website
    ): JsonResponse {
        Gate::authorize('view', $website);

        $scans = $website->scans()
            ->whereHas('auditReport')
            ->with([
                'auditReport:id,website_scan_id,'.
                'overall_score,seo_score,'.
                'security_score,performance_score,'.
                'accessibility_score',
            ])
            ->orderBy('completed_at')
            ->orderBy('id')
            ->get([
                'id',
                'website_id',
                'completed_at',
                'created_at',
            ]);

        return response()->json([
            'website' => [
                'id' => $website->id,
                'name' => $website->name,
                'base_url' => $website->base_url,
            ],
            'history' => $scans->map(
                fn (WebsiteScan $scan): array => [
                    'scan_id' => $scan->id,
                    'scanned_at' => (
                        $scan->completed_at
                        ?? $scan->created_at
                    )?->toISOString(),
                    'overall_score' => (
                    $scan
                        ->auditReport
                        ->overall_score
                    ),
                    'seo_score' => (
                    $scan
                        ->auditReport
                        ->seo_score
                    ),
                    'security_score' => (
                    $scan
                        ->auditReport
                        ->security_score
                    ),
                    'performance_score' => (
                    $scan
                        ->auditReport
                        ->performance_score
                    ),
                    'accessibility_score' => (
                    $scan
                        ->auditReport
                        ->accessibility_score
                    ),
                ]
            ),
        ]);
    }
}
