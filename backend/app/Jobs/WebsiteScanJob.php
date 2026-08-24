<?php

namespace App\Jobs;

use App\Models\WebsiteScan;
use App\Services\PythonWebsiteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class WebsiteScanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 420;

    public bool $failOnTimeout = true;

    public function __construct(
        public WebsiteScan $scan
    ) {
    }

    public function handle(
        PythonWebsiteService $pythonWebsiteService
    ): void {
        $this->scan->update([
            'status' => WebsiteScan::STATUS_CRAWLING,
            'error_message' => null,
            'started_at' => now(),
            'completed_at' => null,
        ]);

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

            $this->scan->update([
                'status' => WebsiteScan::STATUS_COMPLETED,
                'pages_discovered' => (
                $crawlResult['page_count']
                ),
                'crawl_result' => $crawlResult,
                'error_message' => null,
                'completed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $this->scan->update([
                'status' => WebsiteScan::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'completed_at' => now(),
            ]);

            throw $exception;
        }
    }
}
