<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConversationRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Message;
use App\Services\PythonRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ConversationController extends Controller
{
    private const NOT_FOUND_ANSWER = (
        'Bu bilgi yüklenen dokümanlar '
        .'içerisinde bulunamadı.'
    );

    public function __construct(
        private readonly PythonRagService $ragService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->conversations()
            ->with([
                'messages' => function ($query) {
                    $query
                        ->with('sources')
                        ->orderBy('created_at')
                        ->orderBy('id');
                },
            ])
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'conversations' => $conversations->map(
                function (Conversation $conversation) {
                    return [
                        'id' => $conversation->id,
                        'title' => $conversation->title,
                        'created_at' => (
                            $conversation->created_at
                                ?->toISOString()
                        ),
                        'updated_at' => (
                            $conversation->updated_at
                                ?->toISOString()
                        ),
                        'messages' => (
                            $conversation->messages
                                ->map(
                                    fn (Message $message) => (
                                        $this->formatMessage(
                                            $message
                                        )
                                    )
                                )
                                ->values()
                        ),
                    ];
                }
            )->values(),
        ]);
    }

    public function store(
        StoreConversationRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $conversation = $request->user()
            ->conversations()
            ->create([
                'title' => $validated['title'] ?? null,
            ]);

        return response()->json([
            'message' => 'Sohbet başarıyla oluşturuldu.',
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'created_at' => (
                    $conversation->created_at
                        ?->toISOString()
                ),
                'updated_at' => (
                    $conversation->updated_at
                        ?->toISOString()
                ),
                'messages' => [],
            ],
        ], 201);
    }

    public function storeMessage(
        StoreMessageRequest $request,
        int $conversation
    ): JsonResponse {
        $conversationModel = $request->user()
            ->conversations()
            ->findOrFail($conversation);

        $question = $request->validated('message');

        $documents = $request->user()
            ->documents()
            ->where(
                'status',
                Document::STATUS_PROCESSED
            )
            ->get([
                'id',
                'title',
            ]);

        if ($documents->isEmpty()) {
            $ragResponse = [
                'answer' => self::NOT_FOUND_ANSWER,
                'status' => 'not_found',
                'sources' => [],
            ];
        } else {
            try {
                $ragResponse = $this->ragService->answer(
                    question: $question,
                    documentIds: (
                        $documents
                            ->pluck('id')
                            ->map(
                                fn ($id) => (int) $id
                            )
                            ->all()
                    ),
                );
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' => (
                        'AI servisine şu anda '
                        .'ulaşılamıyor.'
                    ),
                ], 502);
            }
        }

        $documentsById = $documents->keyBy('id');

        try {
            [
                $userMessage,
                $assistantMessage,
            ] = DB::transaction(
                function () use (
                    $conversationModel,
                    $question,
                    $ragResponse,
                    $documentsById
                ) {
                    $userMessage = (
                        $conversationModel
                            ->messages()
                            ->create([
                                'role' => Message::ROLE_USER,
                                'content' => $question,
                            ])
                    );

                    $assistantMessage = (
                        $conversationModel
                            ->messages()
                            ->create([
                                'role' => (
                                    Message::ROLE_ASSISTANT
                                ),
                                'content' => (
                                    $ragResponse['answer']
                                ),
                            ])
                    );

                    foreach (
                        $ragResponse['sources'] as $source
                    ) {
                        if (! is_array($source)) {
                            throw new RuntimeException(
                                'Invalid AI source data.'
                            );
                        }

                        $documentId = (int) (
                            $source['document_id'] ?? 0
                        );

                        $document = $documentsById->get(
                            $documentId
                        );

                        if (! $document instanceof Document) {
                            throw new RuntimeException(
                                'AI returned an unauthorized '
                                .'document source.'
                            );
                        }

                        $assistantMessage
                            ->sources()
                            ->create([
                                'document_id' => (
                                    $document->id
                                ),
                                'document_title' => (
                                    $document->title
                                ),
                                'chunk_index' => (
                                    $source['chunk_index']
                                ),
                                'page_number' => (
                                    $source['page_number']
                                    ?? null
                                ),
                                'source' => (
                                    $source['source']
                                ),
                                'similarity_score' => (
                                    $source[
                                    'similarity_score'
                                    ]
                                ),
                            ]);
                    }

                    if ($conversationModel->title === null) {
                        $conversationModel->update([
                            'title' => Str::limit(
                                $question,
                                80,
                                ''
                            ),
                        ]);
                    } else {
                        $conversationModel->touch();
                    }

                    return [
                        $userMessage,
                        $assistantMessage->load('sources'),
                    ];
                }
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => (
                    'Mesajlar kaydedilirken '
                    .'beklenmeyen bir hata oluştu.'
                ),
            ], 500);
        }

        return response()->json([
            'message' => 'AI cevabı başarıyla oluşturuldu.',
            'rag_status' => $ragResponse['status'],
            'conversation' => [
                'id' => $conversationModel->id,
                'title' => (
                    $conversationModel->fresh()?->title
                ),
            ],
            'user_message' => $this->formatMessage(
                $userMessage
            ),
            'assistant_message' => $this->formatMessage(
                $assistantMessage
            ),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMessage(
        Message $message
    ): array {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'created_at' => (
                $message->created_at?->toISOString()
            ),
            'sources' => (
                $message->relationLoaded('sources')
                    ? $message->sources->map(
                        function ($source) {
                            return [
                                'id' => $source->id,
                                'document_id' => (
                                    $source->document_id
                                ),
                                'document_title' => (
                                    $source->document_title
                                ),
                                'chunk_index' => (
                                    $source->chunk_index
                                ),
                                'page_number' => (
                                    $source->page_number
                                ),
                                'source' => $source->source,
                                'similarity_score' => (
                                    $source->similarity_score
                                ),
                            ];
                        }
                    )->values()
                    : []
            ),
        ];
    }
}
