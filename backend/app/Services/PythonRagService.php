<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PythonRagService
{
    /**
     * @param  array<int>  $documentIds
     * @return array{
     *     question: string,
     *     answer: string,
     *     status: string,
     *     sources: array<int, array<string, mixed>>
     * }
     */
    public function answer(
        string $question,
        array $documentIds
    ): array {
        if ($documentIds === []) {
            throw new RuntimeException(
                'At least one document ID is required.'
            );
        }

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
            ->timeout(90)
            ->post(
                rtrim($serviceUrl, '/')
                .'/internal/rag/answer',
                [
                    'question' => $question,
                    'top_k' => 5,
                    'document_ids' => array_values(
                        $documentIds
                    ),
                ]
            );

        $response->throw();

        $answer = $response->json('answer');
        $status = $response->json('status');
        $sources = $response->json('sources');

        if (
            ! is_string($answer)
            || ! is_string($status)
            || ! in_array(
                $status,
                ['answered', 'not_found'],
                true
            )
            || ! is_array($sources)
        ) {
            throw new RuntimeException(
                'Python service returned an invalid '
                .'RAG response.'
            );
        }

        return [
            'question' => (string) $response->json(
                'question',
                $question
            ),
            'answer' => $answer,
            'status' => $status,
            'sources' => $sources,
        ];
    }
}
