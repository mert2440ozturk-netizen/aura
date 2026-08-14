<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Jobs\DocumentProcessingJob;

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
            $query->whereHas('user', function ($userQuery) use ($user) {
                $userQuery->where(
                    'department_id',
                    $user->department_id
                );
            });
        } else {
            $query->where('user_id', $user->id);
        }

        $documents = $query->get()->map(function (Document $document) {
            return [
                'id' => $document->id,
                'title' => $document->title,
                'file_name' => $document->file_name,
                'file_type' => $document->file_type,
                'file_size' => $document->file_size,
                'status' => $document->status,
                'page_count' => $document->page_count,
                'processing_error' => $document->processing_error,
                'uploaded_at' => $document->created_at?->toISOString(),

                'owner' => [
                    'id' => $document->user?->id,
                    'name' => $document->user?->name,
                    'email' => $document->user?->email,
                ],
            ];
        });

        return response()->json([
            'documents' => $documents,
        ]);
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $file = $request->file('file'); // istekteki file alanını alır
        $originalName = $file->getClientOriginalName(); //  kullanıcının dosyasının orijinal adını alır

        //Kullanıcı başlık gönderdiyse başlığı kullan. Göndermediyse dosya adından başlık oluştur
        $title = $request->filled('title')
            ? $request->string('title')->trim()->toString()
            : pathinfo($originalName, PATHINFO_FILENAME);

        $path = null;

        try {
            $path = $file->store(
                'documents/' . $request->user()->id,
                'local'
            );

            if ($path === false) {
                throw new RuntimeException('Dosya storage alanına kaydedilemedi.');
            }

            // Veritabanına kayıt oluşturma
            $document = $request->user()->documents()->create([
                'title' => $title,
                'file_name' => $originalName,
                'file_path' => $path,
                'file_type' => $file->getMimeType(),
                'file_size' => (int) $file->getSize(),
                'status' => Document::STATUS_UPLOADED,
            ]);
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return response()->json([
                'message' => 'Doküman yüklenirken beklenmeyen bir hata oluştu.',
            ], 500);
        }

        DocumentProcessingJob::dispatch($document); // Bu satır job’ın handle() metodunu doğrudan çalıştırmaz. QUEUE_CONNECTION=redis olduğu için job bilgilerini Redis kuyruğuna ekler.

        return response()->json([
            'message' => 'Doküman başarıyla yüklendi.',
            'document' => $document,
        ], 201);
    }
}
