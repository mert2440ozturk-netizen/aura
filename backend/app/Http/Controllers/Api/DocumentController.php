<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Jobs\DocumentProcessingJob;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Document::class);

        $user = $request->user();

        $query = Document::query()
            ->with('user:id,name,email,department_id')
            ->latest();

        if ($user->role?->name === 'admin') {
            // Admin bütün dokümanları görebilir.
        } elseif (
            $user->role?->name === 'kurum_yoneticisi'
            && $user->department_id !== null
        ) {
            $query->whereHas(
                'user',
                function ($userQuery) use ($user) {
                    $userQuery->where(
                        'department_id',
                        $user->department_id
                    );
                }
            );
        } else {
            $query->where('user_id', $user->id);
        }

        $documents = $query->get()->map(
            function (Document $document) {
                return [
                    'id' => $document->id,
                    'title' => $document->title,
                    'category' => $document->category,
                    'file_name' => $document->file_name,
                    'file_type' => $document->file_type,
                    'file_size' => $document->file_size,
                    'status' => $document->status,
                    'page_count' => $document->page_count,
                    'processing_error' => (
                    $document->processing_error
                    ),
                    'uploaded_at' => (
                    $document->created_at?->toISOString()
                    ),
                    'owner' => [
                        'id' => $document->user?->id,
                        'name' => $document->user?->name,
                        'email' => $document->user?->email,
                    ],
                ];
            }
        );

        return response()->json([
            'documents' => $documents,
        ]);
    }

    public function show(Document $document): JsonResponse
    {
        $document->load(
            'user:id,name,email,department_id'
        );

        Gate::authorize('view', $document);

        $chunks = $document->chunks()
            ->orderByRaw('page_number IS NULL')
            ->orderBy('page_number')
            ->orderBy('chunk_index')
            ->get([
                'id',
                'document_id',
                'chunk_index',
                'page_number',
                'content',
            ]);

        return response()->json([
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'category' => $document->category,
                'file_name' => $document->file_name,
                'file_type' => $document->file_type,
                'file_size' => $document->file_size,
                'status' => $document->status,
                'page_count' => $document->page_count,
                'processing_error' => (
                $document->processing_error
                ),
                'uploaded_at' => (
                $document->created_at?->toISOString()
                ),
                'chunk_count' => $chunks->count(),
                'owner' => [
                    'id' => $document->user?->id,
                    'name' => $document->user?->name,
                    'email' => $document->user?->email,
                ],
                'chunks' => $chunks->map(
                    function ($chunk) {
                        return [
                            'id' => $chunk->id,
                            'chunk_index' => (
                            $chunk->chunk_index
                            ),
                            'page_number' => (
                            $chunk->page_number
                            ),
                            'content' => $chunk->content,
                        ];
                    }
                )->values(),
            ],
        ]);
    }

    public function store(
        StoreDocumentRequest $request
    ): JsonResponse {
        $file = $request->file('file');

        $originalName =
            $file->getClientOriginalName();

        $title = $request->filled('title')
            ? $request
                ->string('title')
                ->trim()
                ->toString()
            : pathinfo(
                $originalName,
                PATHINFO_FILENAME
            );

        $category = $request->filled('category')
            ? $request
                ->string('category')
                ->trim()
                ->toString()
            : Document::CATEGORY_GENERAL;

        $path = null;

        try {
            $path = $file->store(
                'documents/'.$request->user()->id,
                'local'
            );

            if ($path === false) {
                throw new RuntimeException(
                    'Dosya storage alanına kaydedilemedi.'
                );
            }

            $document = $request
                ->user()
                ->documents()
                ->create([
                    'title' => $title,
                    'category' => $category,
                    'file_name' => $originalName,
                    'file_path' => $path,
                    'file_type' => $file->getMimeType(),
                    'file_size' => (
                    (int) $file->getSize()
                    ),
                    'status' => (
                    Document::STATUS_UPLOADED
                    ),
                ]);
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return response()->json([
                'message' => (
                    'Doküman yüklenirken beklenmeyen '
                    .'bir hata oluştu.'
                ),
            ], 500);
        }

        DocumentProcessingJob::dispatch($document);

        return response()->json([
            'message' => (
            'Doküman başarıyla yüklendi.'
            ),
            'document' => $document,
        ], 201);
    }
}
