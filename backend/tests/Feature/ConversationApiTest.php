<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConversationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set(
            'services.python.url',
            'http://python.test'
        );

        config()->set(
            'services.python.internal_api_key',
            'test-internal-key'
        );

        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_conversations(): void
    {
        $this->getJson('/api/conversations')
            ->assertUnauthorized();

        $this->postJson('/api/conversations')
            ->assertUnauthorized();
    }

    public function test_user_can_create_a_conversation(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/conversations', [
            'title' => 'AURA Test Sohbeti',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'conversation.title',
                'AURA Test Sohbeti'
            )
            ->assertJsonCount(
                0,
                'conversation.messages'
            );

        $this->assertDatabaseHas(
            'conversations',
            [
                'user_id' => $user->id,
                'title' => 'AURA Test Sohbeti',
            ]
        );
    }

    public function test_three_messages_are_stored_in_order_with_sources(): void
    {
        $user = User::factory()->create();

        $document = $this->createProcessedDocument(
            $user
        );

        $conversation = $user
            ->conversations()
            ->create([
                'title' => 'RAG Test',
            ]);

        Sanctum::actingAs($user);

        Http::fake(function (ClientRequest $request) use (
            $document
        ) {
            return Http::response([
                'question' => $request['question'],
                'answer' => (
                    'AURA belgeleri yapay zekâ '
                    .'ile analiz eder.'
                ),
                'status' => 'answered',
                'sources' => [
                    [
                        'document_id' => $document->id,
                        'chunk_index' => 10,
                        'page_number' => 2,
                        'source' => 'tests/aura.pdf',
                        'similarity_score' => 0.85,
                    ],
                ],
            ]);
        });

        $questions = [
            'AURA nedir?',
            'AURA belgelerle ne yapar?',
            'Belgeleri nasıl analiz eder?',
        ];

        foreach ($questions as $question) {
            $this->postJson(
                "/api/conversations/{$conversation->id}/messages",
                [
                    'message' => $question,
                ]
            )
                ->assertCreated()
                ->assertJsonPath(
                    'rag_status',
                    'answered'
                )
                ->assertJsonCount(
                    1,
                    'assistant_message.sources'
                );
        }

        $response = $this->getJson(
            '/api/conversations'
        )->assertOk();

        $messages = $response->json(
            'conversations.0.messages'
        );

        $this->assertCount(6, $messages);

        $this->assertSame(
            [
                'user',
                'assistant',
                'user',
                'assistant',
                'user',
                'assistant',
            ],
            array_column($messages, 'role')
        );

        foreach ($messages as $message) {
            if ($message['role'] === 'assistant') {
                $this->assertCount(
                    1,
                    $message['sources']
                );

                $this->assertSame(
                    'Test Document',
                    $message['sources'][0][
                    'document_title'
                    ]
                );
            }
        }

        $this->assertDatabaseCount('messages', 6);
        $this->assertDatabaseCount('ai_sources', 3);

        Http::assertSentCount(3);

        Http::assertSent(
            function (ClientRequest $request) use (
                $document
            ) {
                return
                    $request->url()
                    === 'http://python.test/internal/rag/answer'
                    && $request->hasHeader(
                        'X-Internal-API-Key',
                        'test-internal-key'
                    )
                    && $request['document_ids']
                    === [$document->id];
            }
        );
    }

    public function test_user_cannot_access_another_users_conversation(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $conversation = $owner
            ->conversations()
            ->create([
                'title' => 'Private Conversation',
            ]);

        Sanctum::actingAs($otherUser);

        $this->postJson(
            "/api/conversations/{$conversation->id}/messages",
            [
                'message' => 'AURA nedir?',
            ]
        )->assertNotFound();

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'conversations');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_user_without_documents_gets_not_found_answer(): void
    {
        $user = User::factory()->create();

        $conversation = $user
            ->conversations()
            ->create([
                'title' => null,
            ]);

        Sanctum::actingAs($user);
        Http::fake();

        $this->postJson(
            "/api/conversations/{$conversation->id}/messages",
            [
                'message' => 'AURA nedir?',
            ]
        )
            ->assertCreated()
            ->assertJsonPath(
                'rag_status',
                'not_found'
            )
            ->assertJsonPath(
                'assistant_message.content',
                (
                    'Bu bilgi yüklenen dokümanlar '
                    .'içerisinde bulunamadı.'
                )
            )
            ->assertJsonCount(
                0,
                'assistant_message.sources'
            );

        $this->assertDatabaseCount('messages', 2);
        $this->assertDatabaseCount('ai_sources', 0);

        Http::assertNothingSent();
    }

    private function createProcessedDocument(
        User $user
    ): Document {
        return $user->documents()->create([
            'title' => 'Test Document',
            'file_name' => 'aura.pdf',
            'file_path' => 'documents/aura.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => Document::STATUS_PROCESSED,
            'page_count' => 2,
            'processing_error' => null,
        ]);
    }

    private function createTestTables(): void
    {
        $this->dropTestTables();

        Schema::create(
            'users',
            function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp(
                    'email_verified_at'
                )->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            }
        );

        Schema::create(
            'documents',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id');
                $table->string('title');
                $table->string('file_name');
                $table->string('file_path');
                $table->string('file_type');
                $table->unsignedBigInteger('file_size');
                $table->string('status');
                $table->unsignedInteger(
                    'page_count'
                )->nullable();
                $table->text(
                    'processing_error'
                )->nullable();
                $table->timestamps();
            }
        );

        Schema::create(
            'conversations',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id');
                $table->string('title')->nullable();
                $table->timestamps();
            }
        );

        Schema::create(
            'messages',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId(
                    'conversation_id'
                );
                $table->string('role');
                $table->text('content');
                $table->timestamps();
            }
        );

        Schema::create(
            'ai_sources',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('message_id');
                $table->foreignId(
                    'document_id'
                )->nullable();
                $table->string('document_title');
                $table->unsignedInteger(
                    'chunk_index'
                );
                $table->unsignedInteger(
                    'page_number'
                )->nullable();
                $table->string('source');
                $table->decimal(
                    'similarity_score',
                    8,
                    6
                );
                $table->timestamps();
            }
        );
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('ai_sources');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('users');

        Schema::enableForeignKeyConstraints();
    }
}
