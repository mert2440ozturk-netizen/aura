<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AiUsageLog;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ObservabilityApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set([
            'observability.activity_logging_enabled' => true,
            'observability.ai_usage_tracking_enabled' => true,
            'observability.default_ai_model' => 'local-rag',
            'observability.input_cost_per_million' => 0,
            'observability.output_cost_per_million' => 0,
            'services.python.url' => 'http://python.test',
            'services.python.internal_api_key' => (
            'test-internal-key'
            ),
        ]);

        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_login_events_are_logged_without_password(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'secret-password',
        ])->assertOk();

        $successfulLog = ActivityLog::query()
            ->where('event', 'auth.login')
            ->firstOrFail();

        $this->assertSame(
            $user->id,
            $successfulLog->user_id
        );

        $this->assertSame(
            200,
            $successfulLog->response_status
        );

        $this->assertNotNull(
            $successfulLog->created_at
        );

        $this->assertStringNotContainsString(
            'secret-password',
            json_encode(
                $successfulLog->toArray()
            ) ?: ''
        );

        $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'auth.login_failed',
            'status' => 'failure',
            'path' => 'api/login',
            'response_status' => 422,
        ]);
    }

    public function test_denied_permission_is_logged_with_user_and_resource(): void
    {
        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $employee = User::factory()->create([
            'role_id' => $employeeRole->id,
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/admin/test')
            ->assertForbidden();

        $log = ActivityLog::query()
            ->where('event', 'authorization.denied')
            ->firstOrFail();

        $this->assertSame(
            $employee->id,
            $log->user_id
        );

        $this->assertSame(
            'api/admin/test',
            $log->path
        );

        $this->assertSame(
            403,
            $log->response_status
        );

        $this->assertSame(
            'failure',
            $log->status
        );

        $this->assertNotNull($log->created_at);
        $this->assertNotEmpty(
            $log->context['request_id'] ?? null
        );
    }

    public function test_ai_request_records_tokens_model_and_cost(): void
    {
        $user = User::factory()->create();

        $document = Document::create([
            'user_id' => $user->id,
            'title' => 'Security Policy',
            'category' => Document::CATEGORY_WEB_STANDARDS,
            'file_name' => 'security.pdf',
            'file_path' => 'documents/security.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => Document::STATUS_PROCESSED,
            'page_count' => 1,
            'processing_error' => null,
        ]);

        $conversation = $user
            ->conversations()
            ->create([
                'title' => 'Security',
            ]);

        Http::fake([
            'http://python.test/internal/rag/answer' => (
            Http::response([
                'question' => 'What is the security policy?',
                'answer' => 'Use strong authentication.',
                'status' => 'answered',
                'sources' => [],
            ])
            ),
        ]);

        Sanctum::actingAs($user);

        $this->postJson(
            "/api/conversations/{$conversation->id}/messages",
            [
                'message' => 'What is the security policy?',
            ]
        )->assertCreated();

        $usage = AiUsageLog::query()
            ->where('feature', 'rag_answer')
            ->firstOrFail();

        $this->assertSame($user->id, $usage->user_id);
        $this->assertSame('local-rag', $usage->model);
        $this->assertGreaterThan(0, $usage->input_tokens);
        $this->assertGreaterThan(0, $usage->output_tokens);
        $this->assertSame(
            '0.00000000',
            $usage->estimated_cost
        );

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'event' => 'ai.rag_request',
            'status' => 'success',
            'response_status' => 201,
        ]);

        Http::assertSentCount(1);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
        ]);
    }

    private function createTestTables(): void
    {
        $this->dropTestTables();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->foreignId('department_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create(
            'personal_access_tokens',
            function (Blueprint $table) {
                $table->id();
                $table->string('tokenable_type');
                $table->unsignedBigInteger('tokenable_id');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            }
        );

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->string('category');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->unsignedBigInteger('file_size');
            $table->string('status');
            $table->unsignedInteger('page_count')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
        });

        Schema::create(
            'conversations',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id');
                $table->string('title')->nullable();
                $table->timestamps();
            }
        );

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id');
            $table->string('role');
            $table->text('content');
            $table->timestamps();
        });

        Schema::create('ai_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id');
            $table->foreignId('document_id')->nullable();
            $table->string('document_title');
            $table->unsignedInteger('chunk_index');
            $table->unsignedInteger('page_number')->nullable();
            $table->string('source');
            $table->decimal(
                'similarity_score',
                8,
                6
            );
            $table->timestamps();
        });

        Schema::create(
            'activity_logs',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable();
                $table->string('event', 100);
                $table->string('status', 20);
                $table->string('method', 10);
                $table->string('path', 2048);
                $table->string(
                    'resource_type',
                    100
                )->nullable();
                $table->unsignedBigInteger(
                    'resource_id'
                )->nullable();
                $table->string(
                    'ip_address',
                    45
                )->nullable();
                $table->text('user_agent')->nullable();
                $table->unsignedSmallInteger(
                    'response_status'
                );
                $table->json('context')->nullable();
                $table->timestamps();
            }
        );

        Schema::create(
            'ai_usage_logs',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable();
                $table->string('feature', 100);
                $table->string('model', 150);
                $table->unsignedInteger(
                    'input_tokens'
                )->default(0);
                $table->unsignedInteger(
                    'output_tokens'
                )->default(0);
                $table->decimal(
                    'estimated_cost',
                    14,
                    8
                )->default(0);
                $table->json('context')->nullable();
                $table->timestamps();
            }
        );
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('ai_sources');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');

        Schema::enableForeignKeyConstraints();
    }
}
