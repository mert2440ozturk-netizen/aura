<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StartWebsiteScanRequest;
use App\Jobs\WebsiteScanJob;
use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class WebsiteScanController extends Controller
{
    public function store(
        StartWebsiteScanRequest $request,
        Website $website
    ): JsonResponse {
        Gate::authorize('scan', $website);

        if (! $website->is_active) {
            return response()->json([
                'message' => 'Pasif bir website taranamaz.',
            ], 422);
        }

        $hasActiveScan = $website->scans()
            ->whereIn('status', [
                WebsiteScan::STATUS_PENDING,
                WebsiteScan::STATUS_CRAWLING,
                WebsiteScan::STATUS_ANALYZING,
            ])
            ->exists();

        if ($hasActiveScan) {
            return response()->json([
                'message' => (
                'Bu website için devam eden bir tarama var.'
                ),
            ], 409);
        }

        $validated = $request->validated();

        $scan = $website->scans()->create([
            'user_id' => $request->user()->id,
            'status' => WebsiteScan::STATUS_PENDING,
            'max_pages' => (
                $validated['max_pages']
                ?? $website->max_pages
            ),
            'request_delay_ms' => (
                $validated['request_delay_ms']
                ?? $website->request_delay_ms
            ),
            'timeout_seconds' => (
                $validated['timeout_seconds']
                ?? $website->timeout_seconds
            ),
        ]);

        $scan->refresh();

        WebsiteScanJob::dispatch($scan);

        return response()->json([
            'message' => 'Website taraması kuyruğa alındı.',
            'scan' => $this->formatScan($scan),
        ], 202);
    }

    public function index(
        Website $website
    ): JsonResponse {
        Gate::authorize('view', $website);

        $scans = $website->scans()
            ->with('user:id,name,email')
            ->latest()
            ->get()
            ->map(
                fn (WebsiteScan $scan) => (
                $this->formatScan($scan)
                )
            );

        return response()->json([
            'website' => [
                'id' => $website->id,
                'name' => $website->name,
                'base_url' => $website->base_url,
            ],
            'scans' => $scans,
        ]);
    }

    private function formatScan(
        WebsiteScan $scan
    ): array {
        return [
            'id' => $scan->id,
            'website_id' => $scan->website_id,
            'status' => $scan->status,
            'max_pages' => $scan->max_pages,
            'request_delay_ms' => (
            $scan->request_delay_ms
            ),
            'timeout_seconds' => (
            $scan->timeout_seconds
            ),
            'pages_discovered' => (
            $scan->pages_discovered
            ),
            'crawl_result' => $scan->crawl_result,
            'analysis_result' => $scan->analysis_result,
            'error_message' => $scan->error_message,
            'started_at' => (
            $scan->started_at?->toISOString()
            ),
            'completed_at' => (
            $scan->completed_at?->toISOString()
            ),
            'created_at' => (
            $scan->created_at?->toISOString()
            ),
        ];
    }
}
