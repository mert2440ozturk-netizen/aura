<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DocumentProcessingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 420;

    public bool $failOnTimeout = true;

    public function __construct(
        public Document $document
    ) {}

    public function handle(): void
    {
        $this->document->update([
            'status' => Document::STATUS_PROCESSING,
            'processing_error' => null,
        ]);

        $this->writeActivityLog(
            'document.processing_started',
            'success',
            202
        );

        try {
            $serviceUrl = config('services.python.url');

            $apiKey = config(
                'services.python.internal_api_key'
            );

            if (
                ! is_string($serviceUrl)
                || $serviceUrl === ''
            ) {
                throw new RuntimeException(
                    'Python service URL is not configured.'
                );
            }

            if (
                ! is_string($apiKey)
                || $apiKey === ''
            ) {
                throw new RuntimeException(
                    'Python internal API key is not configured.'
                );
            }

            $client = Http::acceptJson()
                ->withHeaders([
                    'X-Internal-API-Key' => $apiKey,
                ])
                ->connectTimeout(5);

            $processResponse = $client
                ->timeout(120)
                ->post(
                    rtrim($serviceUrl, '/')
                    .'/internal/documents/process',
                    [
                        'document_id' => $this->document->id,
                        'file_path' => $this->document->file_path,
                        'mime_type' => $this->document->file_type,
                    ]
                );

            $processResponse->throw();

            if (
                $processResponse->json('status')
                !== 'processed'
            ) {
                throw new RuntimeException(
                    'Python service returned an '
                    .'unexpected processing response.'
                );
            }

            $chunks = $processResponse->json('chunks');

            if (
                ! is_array($chunks)
                || $chunks === []
            ) {
                throw new RuntimeException(
                    'Python service did not return '
                    .'any document chunks.'
                );
            }

            $embedResponse = $client
                ->timeout(240)
                ->post(
                    rtrim($serviceUrl, '/')
                    .'/internal/documents/embed',
                    [
                        'document_id' => $this->document->id,
                        'chunks' => $chunks,
                    ]
                );

            $embedResponse->throw();

            if (
                $embedResponse->json('status')
                !== 'embedded'
            ) {
                throw new RuntimeException(
                    'Python service returned an '
                    .'unexpected embedding response.'
                );
            }

            if (
                $embedResponse->json('chunk_count')
                !== count($chunks)
            ) {
                throw new RuntimeException(
                    'Saved chunk count does not match '
                    .'the processed chunk count.'
                );
            }

            if (
                $embedResponse->json(
                    'embedding_dimension'
                ) !== 384
            ) {
                throw new RuntimeException(
                    'Unexpected embedding dimension.'
                );
            }

            $pageCount = $processResponse->json(
                'page_count'
            );

            $this->document->update([
                'status' => Document::STATUS_PROCESSED,
                'page_count' => $pageCount,
                'processing_error' => null,
            ]);

            $this->writeActivityLog(
                'document.processing_completed',
                'success',
                200,
                [
                    'page_count' => $pageCount,
                    'chunk_count' => count($chunks),
                ]
            );
        } catch (\Throwable $exception) {
            $this->document->update([
                'status' => Document::STATUS_FAILED,
                'processing_error' => $exception->getMessage(),
            ]);

            $this->writeActivityLog(
                'document.processing_failed',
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
                'user_id' => $this->document->user_id,
                'event' => $event,
                'status' => $status,
                'method' => 'QUEUE',
                'path' => (
                    'documents/'
                    .$this->document->id
                    .'/process'
                ),
                'resource_type' => 'document',
                'resource_id' => $this->document->id,
                'ip_address' => null,
                'user_agent' => null,
                'response_status' => $responseStatus,
                'context' => $context,
            ]);
        } catch (\Throwable $loggingException) {
            Log::error(
                'document_activity_log_write_failed',
                [
                    'document_id' => $this->document->id,
                    'exception' => get_class(
                        $loggingException
                    ),
                ]
            );
        }
    }
}
