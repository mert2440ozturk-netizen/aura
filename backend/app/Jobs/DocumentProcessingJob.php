<?php

namespace App\Jobs;

use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DocumentProcessingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public bool $failOnTimeout = true;

    public function __construct(
        public Document $document
    ) {
    }

    public function handle(): void
    {
        $this->document->update([
            'status' => Document::STATUS_PROCESSING,
            'processing_error' => null,
        ]);

        try {
            $serviceUrl = config('services.python.url');
            $apiKey = config('services.python.internal_api_key');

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
                ->timeout(120)
                ->post(
                    rtrim($serviceUrl, '/')
                    . '/internal/documents/process',
                    [
                        'document_id' => $this->document->id,
                        'file_path' => $this->document->file_path,
                        'mime_type' => $this->document->file_type,
                    ]
                );

            $response->throw();

            if ($response->json('status') !== 'processed') {
                throw new RuntimeException(
                    'Python service returned an unexpected response.'
                );
            }

            $this->document->update([
                'status' => Document::STATUS_PROCESSED,
                'page_count' => $response->json('page_count'),
                'processing_error' => null,
            ]);
        } catch (Throwable $exception) {
            $this->document->update([
                'status' => Document::STATUS_FAILED,
                'processing_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
