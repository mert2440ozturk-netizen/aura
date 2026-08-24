<?php

namespace App\Services;

use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PythonWebsiteService
{
    /**
     * @return array{
     *     status: string,
     *     website_id: int,
     *     scan_id: int,
     *     page_count: int,
     *     pages: array<int, array<string, mixed>>
     * }
     */
    public function crawl(
        Website $website,
        WebsiteScan $scan
    ): array {
        $serviceUrl = config('services.python.url');
        $apiKey = config(
            'services.python.internal_api_key'
        );

        if (! is_string($serviceUrl) || $serviceUrl === '') {
            throw new RuntimeException(
                'Python service URL is not configured.'
            );
        }

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException(
                'Python internal API key is not configured.'
            );
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'X-Internal-API-Key' => $apiKey,
            ])
            ->connectTimeout(5)
            ->timeout($this->requestTimeout($scan))
            ->post(
                rtrim($serviceUrl, '/')
                .'/internal/websites/crawl',
                [
                    'website_id' => $website->id,
                    'scan_id' => $scan->id,
                    'base_url' => $website->base_url,
                    'max_pages' => $scan->max_pages,
                    'request_delay_ms' => (
                    $scan->request_delay_ms
                    ),
                    'timeout_seconds' => (
                    $scan->timeout_seconds
                    ),
                ]
            );

        $response->throw();

        $result = $response->json();
        $status = $response->json('status');
        $pageCount = $response->json('page_count');
        $pages = $response->json('pages');

        if (
            ! is_array($result)
            || $status !== 'crawled'
            || ! is_int($pageCount)
            || ! is_array($pages)
        ) {
            throw new RuntimeException(
                'Python service returned an invalid '
                .'website crawl response.'
            );
        }

        if ($pageCount !== count($pages)) {
            throw new RuntimeException(
                'Crawl page count does not match '
                .'the returned page list.'
            );
        }

        if ($pageCount > $scan->max_pages) {
            throw new RuntimeException(
                'Crawler exceeded the configured page limit.'
            );
        }

        return $result;
    }

    private function requestTimeout(
        WebsiteScan $scan
    ): int {
        $estimatedSeconds = (
                (
                    $scan->timeout_seconds
                    + ($scan->request_delay_ms / 1000)
                )
                * $scan->max_pages
            ) + 30;

        return min(
            360,
            max(30, (int) ceil($estimatedSeconds))
        );
    }
}
