<?php

namespace App\Jobs;

use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DocumentProcessingJob implements ShouldQueue // Laravel’e bu sınıfın hemen çalıştırılmayacağını, queue’ya gönderileceğini söyler.
{
    use Queueable;

    public int $tries = 1; // Job başarısız olursa bu görev kapsamında yalnızca bir kez çalıştırılmasını sağlar. Böylece Python kapalıyken sürekli tekrar denenmez.

    public function __construct(
        public Document $document // Job oluşturulurken hangi belgenin işleneceğini saklar. Laravel Redis’e bütün model verisini doldurmak yerine çoğunlukla model kimliğini kaydeder; worker çalışırken modeli veritabanından yeniden getirir.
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
                ->timeout(10)
                ->post(
                    rtrim($serviceUrl, '/')
                    . '/internal/documents/process',
                    [
                        'document_id' => $this->document->id,
                        'file_path' => $this->document->file_path,
                        'mime_type' => $this->document->file_type,
                    ]
                );

            $response->throw(); // FastAPI 400, 401, 422 veya 500 gibi başarısız bir cevap verirse exception oluşturur.

            if ($response->json('status') !== 'processed') {
                throw new RuntimeException(
                    'Python service returned an unexpected response.'
                );
            }

            $this->document->update([
                'status' => Document::STATUS_PROCESSED,
                'processing_error' => null,
            ]);
        } catch (Throwable $exception) { // FastAPI kapalı olması, yanlış anahtar, zaman aşımı veya beklenmeyen cevap gibi hataları yakalar.
            $this->document->update([
                'status' => Document::STATUS_FAILED,
                'processing_error' => $exception->getMessage(),
            ]);

            throw $exception; // hatanın Laravel queue sistemi tarafından da başarısız job olarak görülmesini sağlar.
        }
    }
}
