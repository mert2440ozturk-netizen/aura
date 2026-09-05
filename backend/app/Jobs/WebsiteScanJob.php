<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\WebsiteScan;
use App\Services\PythonWebsiteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class WebsiteScanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 420;

    public bool $failOnTimeout = true;

    public function __construct(
        public WebsiteScan $scan
    ) {}

    public function handle(
        PythonWebsiteService $pythonWebsiteService
    ): void {
        $this->scan->update([
            'status' => WebsiteScan::STATUS_CRAWLING,
            'error_message' => null,
            'started_at' => now(),
            'completed_at' => null,
        ]);

        $this->writeActivityLog(
            'website.scan_started',
            'success',
            202
        );

        try {
            $this->scan->loadMissing('website');

            $website = $this->scan->website;

            if ($website === null) {
                throw new RuntimeException(
                    'Website could not be found for the scan.'
                );
            }

            $crawlResult = $pythonWebsiteService->crawl(
                $website,
                $this->scan
            );

            $pageCount = (int) (
                $crawlResult['page_count']
                ?? 0
            );

            $this->scan->update([
                'status' => WebsiteScan::STATUS_COMPLETED,
                'pages_discovered' => $pageCount,
                'crawl_result' => $crawlResult,
                'error_message' => null,
                'completed_at' => now(),
            ]);

            $this->writeActivityLog(
                'website.scan_completed',
                'success',
                200,
                [
                    'pages_discovered' => $pageCount,
                ]
            );
        } catch (\Throwable $exception) {
            $this->scan->update([
                'status' => WebsiteScan::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'completed_at' => now(),
            ]);

            $this->writeActivityLog(
                'website.scan_failed',
                'failure',
                500,
                [
                    'exception' => class_basename(
                        $exception
                    ),
                ]
            );

            throw $exception;
        }
    }

    private function writeActivityLog(
        string $event,
        string $status,
        int $responseStatus,
        array $context = []
    ): void {
        if (
            ! config(
                'observability.activity_logging_enabled',
                true
            )
        ) {
            return;
        }

        try {
            ActivityLog::create([
                'user_id' => $this->scan->user_id,
                'event' => $event,
                'status' => $status,
                'method' => 'QUEUE',
                'path' => (
                    'websites/'
                    .$this->scan->website_id
                    .'/scans/'
                    .$this->scan->id
                ),
                'resource_type' => 'website_scan',
                'resource_id' => $this->scan->id,
                'ip_address' => null,
                'user_agent' => null,
                'response_status' => $responseStatus,
                'context' => $context,
            ]);
        } catch (\Throwable $loggingException) {
            Log::error(
                'website_scan_activity_log_write_failed',
                [
                    'scan_id' => $this->scan->id,
                    'exception' => get_class(
                        $loggingException
                    ),
                ]
            );
        }
    }
}
