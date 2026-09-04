<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\Document;
use App\Models\Message;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardSummaryApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new \RuntimeException(
                'DashboardSummaryApiTest must use SQLite.'
            );
        }

        Carbon::setTestNow(
            Carbon::parse('2026-09-04 12:00:00')
        );

        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_dashboard_summary(): void
    {
        $this->getJson('/api/dashboard/summary')
            ->assertUnauthorized();
    }

    public function test_dashboard_summary_returns_real_aggregated_data(): void
    {
        $user = User::factory()->create();

        $firstDocument = $this->createDocument(
            $user,
            'En Çok Kullanılan Doküman'
        );

        $this->createDocument(
            $user,
            'İkinci Doküman'
        );

        $conversationId = DB::table('conversations')
            ->insertGetId([
                'user_id' => $user->id,
                'title' => 'Dashboard Testi',
                'created_at' => now()->subDay(),
                'updated_at' => now(),
            ]);

        $firstUserMessageId = $this->createMessage(
            $conversationId,
            Message::ROLE_USER,
            'İlk soru',
            now()->subDay()
        );

        $firstAssistantMessageId = $this->createMessage(
            $conversationId,
            Message::ROLE_ASSISTANT,
            'İlk cevap',
            now()->subDay()
        );

        $this->createMessage(
            $conversationId,
            Message::ROLE_USER,
            'İkinci soru',
            now()
        );

        $secondAssistantMessageId = $this->createMessage(
            $conversationId,
            Message::ROLE_ASSISTANT,
            'İkinci cevap',
            now()
        );

        $this->createAiSource(
            $firstAssistantMessageId,
            $firstDocument,
            0
        );

        $this->createAiSource(
            $secondAssistantMessageId,
            $firstDocument,
            1
        );

        $website = Website::query()->create([
            'department_id' => 1,
            'user_id' => $user->id,
            'name' => 'Dashboard Test Sitesi',
            'base_url' => 'https://example.com',
            'max_pages' => 10,
            'request_delay_ms' => 300,
            'timeout_seconds' => 10,
            'is_active' => true,
        ]);

        $scan = $website->scans()->create([
            'user_id' => $user->id,
            'status' => WebsiteScan::STATUS_COMPLETED,
            'max_pages' => 10,
            'request_delay_ms' => 300,
            'timeout_seconds' => 10,
            'pages_discovered' => 3,
            'crawl_result' => [
                'page_count' => 3,
            ],
            'analysis_result' => [
                'source' => 'dashboard-test',
            ],
            'started_at' => now()->subMinutes(2),
            'completed_at' => now(),
        ]);

        AuditReport::query()->create([
            'website_scan_id' => $scan->id,
            'overall_score' => 84,
            'seo_score' => 85,
            'security_score' => 78,
            'performance_score' => 86,
            'accessibility_score' => 90,
            'weights' => [
                'seo' => 0.25,
                'security' => 0.30,
                'performance' => 0.25,
                'accessibility' => 0.20,
            ],
            'weighted_scores' => [
                'seo' => 21.25,
                'security' => 23.40,
                'performance' => 21.50,
                'accessibility' => 18.00,
            ],
            'general_assessment' => (
            'Denetim sonucu başarılıdır.'
            ),
            'priority_recommendations' => [],
        ]);

        $scan->issues()->create([
            'category' => 'security',
            'code' => 'missing_csp',
            'severity' => 'high',
            'message' => 'CSP başlığı bulunamadı.',
            'recommendation' => 'CSP başlığı ekleyin.',
            'page_url' => 'https://example.com',
        ]);

        $scan->issues()->create([
            'category' => 'seo',
            'code' => 'short_description',
            'severity' => 'low',
            'message' => 'Meta açıklaması kısa.',
            'recommendation' => 'Açıklamayı geliştirin.',
            'page_url' => 'https://example.com',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson(
            '/api/dashboard/summary'
        )
            ->assertOk()
            ->assertJsonPath('documents', 2)
            ->assertJsonPath('ai_questions', 2)
            ->assertJsonPath('websites', 1)
            ->assertJsonPath('audits', 1)
            ->assertJsonCount(7, 'daily_ai_usage')
            ->assertJsonCount(1, 'most_used_documents')
            ->assertJsonCount(4, 'issues_by_category')
            ->assertJsonCount(4, 'issues_by_severity')
            ->assertJsonPath(
                'most_used_documents.0.document_id',
                $firstDocument->id
            )
            ->assertJsonPath(
                'most_used_documents.0.title',
                'En Çok Kullanılan Doküman'
            )
            ->assertJsonPath(
                'most_used_documents.0.usage_count',
                2
            );

        $dailyUsage = collect(
            $response->json('daily_ai_usage')
        )->keyBy('date');

        $this->assertSame(
            1,
            (int) $dailyUsage->get('2026-09-03')['count']
        );

        $this->assertSame(
            1,
            (int) $dailyUsage->get('2026-09-04')['count']
        );

        $categoryCounts = collect(
            $response->json('issues_by_category')
        )->pluck('count', 'category');

        $this->assertSame(
            1,
            (int) $categoryCounts->get('seo')
        );

        $this->assertSame(
            1,
            (int) $categoryCounts->get('security')
        );

        $this->assertSame(
            0,
            (int) $categoryCounts->get('performance')
        );

        $this->assertSame(
            0,
            (int) $categoryCounts->get('accessibility')
        );

        $severityCounts = collect(
            $response->json('issues_by_severity')
        )->pluck('count', 'severity');

        $this->assertSame(
            0,
            (int) $severityCounts->get('critical')
        );

        $this->assertSame(
            1,
            (int) $severityCounts->get('high')
        );

        $this->assertSame(
            0,
            (int) $severityCounts->get('medium')
        );

        $this->assertSame(
            1,
            (int) $severityCounts->get('low')
        );

        $this->assertNotSame(
            $firstUserMessageId,
            $firstAssistantMessageId
        );
    }

    private function createDocument(
        User $user,
        string $title
    ): Document {
        return $user->documents()->create([
            'title' => $title,
            'file_name' => 'test.pdf',
            'file_path' => 'documents/test.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => Document::STATUS_PROCESSED,
            'page_count' => 1,
            'processing_error' => null,
        ]);
    }

    private function createMessage(
        int $conversationId,
        string $role,
        string $content,
        Carbon $createdAt
    ): int {
        return DB::table('messages')->insertGetId([
            'conversation_id' => $conversationId,
            'role' => $role,
            'content' => $content,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function createAiSource(
        int $messageId,
        Document $document,
        int $chunkIndex
    ): void {
        DB::table('ai_sources')->insert([
            'message_id' => $messageId,
            'document_id' => $document->id,
            'document_title' => $document->title,
            'chunk_index' => $chunkIndex,
            'page_number' => 1,
            'source' => 'tests/test.pdf',
            'similarity_score' => 0.85,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTestTables(): void
    {
        $this->dropTestTables();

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

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->unsignedBigInteger('file_size');
            $table->string('status');
            $table->unsignedInteger('page_count')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title')->nullable();
            $table->timestamps();
        });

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
            $table->decimal('similarity_score', 8, 6);
            $table->timestamps();
        });

        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id');
            $table->foreignId('user_id')->nullable();
            $table->string('name');
            $table->text('base_url');
            $table->unsignedSmallInteger('max_pages');
            $table->unsignedInteger('request_delay_ms');
            $table->unsignedSmallInteger('timeout_seconds');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('website_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id');
            $table->foreignId('user_id')->nullable();
            $table->string('status');
            $table->unsignedSmallInteger('max_pages');
            $table->unsignedInteger('request_delay_ms');
            $table->unsignedSmallInteger('timeout_seconds');
            $table->unsignedInteger('pages_discovered')->default(0);
            $table->json('crawl_result')->nullable();
            $table->json('analysis_result')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_scan_id')->unique();
            $table->decimal('overall_score', 5, 2);
            $table->decimal('seo_score', 5, 2);
            $table->decimal('security_score', 5, 2);
            $table->decimal('performance_score', 5, 2);
            $table->decimal('accessibility_score', 5, 2);
            $table->json('weights');
            $table->json('weighted_scores');
            $table->text('general_assessment');
            $table->json('priority_recommendations');
            $table->timestamps();
        });

        Schema::create('website_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_scan_id');
            $table->string('category');
            $table->string('code');
            $table->string('severity');
            $table->text('message');
            $table->text('recommendation')->nullable();
            $table->text('page_url')->nullable();
            $table->timestamps();
        });
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('website_issues');
        Schema::dropIfExists('audit_reports');
        Schema::dropIfExists('website_scans');
        Schema::dropIfExists('websites');
        Schema::dropIfExists('ai_sources');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('users');

        Schema::enableForeignKeyConstraints();
    }
}
