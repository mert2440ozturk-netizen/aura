<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Document;
use App\Models\Message;
use App\Models\Website;
use App\Models\WebsiteIssue;
use Illuminate\Support\Facades\DB;

class DashboardSummaryService
{
    public function get(): array
    {
        $today = now()->startOfDay();

        $dailyCounts = Message::query()
            ->where('role', Message::ROLE_USER)
            ->where(
                'created_at',
                '>=',
                $today->copy()->subDays(6)
            )
            ->selectRaw(
                'DATE(created_at) as usage_date, '.
                'COUNT(*) as total'
            )
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'usage_date');

        $dailyAiUsage = collect(
            range(6, 0)
        )->map(function (int $daysAgo) use (
            $today,
            $dailyCounts
        ): array {
            $date = $today
                ->copy()
                ->subDays($daysAgo)
                ->toDateString();

            return [
                'date' => $date,
                'count' => (int) (
                    $dailyCounts[$date] ?? 0
                ),
            ];
        });

        $mostUsedDocuments = DB::table(
            'ai_sources'
        )
            ->join(
                'documents',
                'documents.id',
                '=',
                'ai_sources.document_id'
            )
            ->select([
                'documents.id',
                'documents.title',
            ])
            ->selectRaw(
                'COUNT(DISTINCT ai_sources.message_id) '.
                'as usage_count'
            )
            ->groupBy([
                'documents.id',
                'documents.title',
            ])
            ->orderByDesc('usage_count')
            ->orderBy('documents.title')
            ->limit(5)
            ->get()
            ->map(
                fn ($document): array => [
                    'document_id' => (
                    $document->id
                    ),
                    'title' => $document->title,
                    'usage_count' => (int) (
                    $document->usage_count
                    ),
                ]
            );

        $categoryCounts = WebsiteIssue::query()
            ->select('category')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $issuesByCategory = collect(
            WebsiteIssue::CATEGORIES
        )->map(
            fn (string $category): array => [
                'category' => $category,
                'count' => (int) (
                    $categoryCounts[$category] ?? 0
                ),
            ]
        );

        $severityCounts = WebsiteIssue::query()
            ->select('severity')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('severity')
            ->pluck('total', 'severity');

        $issuesBySeverity = collect(
            WebsiteIssue::SEVERITIES
        )->map(
            fn (string $severity): array => [
                'severity' => $severity,
                'count' => (int) (
                    $severityCounts[$severity] ?? 0
                ),
            ]
        );

        return [
            'documents' => Document::query()->count(),
            'ai_questions' => Message::query()
                ->where(
                    'role',
                    Message::ROLE_USER
                )
                ->count(),
            'websites' => Website::query()->count(),
            'audits' => AuditReport::query()->count(),
            'daily_ai_usage' => (
            $dailyAiUsage->values()->all()
            ),
            'most_used_documents' => (
            $mostUsedDocuments->values()->all()
            ),
            'issues_by_category' => (
            $issuesByCategory->values()->all()
            ),
            'issues_by_severity' => (
            $issuesBySeverity->values()->all()
            ),
        ];
    }
}
