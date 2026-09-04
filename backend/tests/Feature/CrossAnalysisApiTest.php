<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\Document;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrossAnalysisApiTest extends TestCase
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

    public function test_unauthenticated_user_cannot_start_cross_analysis(): void
    {
        $this->postJson(
            '/api/websites/1/cross-analysis'
        )->assertUnauthorized();
    }

    public function test_missing_contact_address_rule_is_reported_as_non_compliant(): void
    {
        [$user, $website] = $this->createUserAndWebsite();

        $document = $this->createDocument(
            $user,
            Document::CATEGORY_WEB_STANDARDS,
            'Web Standartları'
        );

        $this->createDocument(
            $user,
            Document::CATEGORY_GENERAL,
            'Genel Doküman'
        );

        $scan = $this->createCompletedAudit(
            $website,
            $user
        );

        $scan->issues()->create([
            'category' => 'accessibility',
            'code' => 'missing_contact_address',
            'severity' => 'high',
            'message' => (
            'İletişim sayfasında açık adres bulunamadı.'
            ),
            'recommendation' => (
            'İletişim sayfasına açık adres ekleyin.'
            ),
            'page_url' => (
            'https://example.com/contact'
            ),
        ]);

        Http::fake(function (
            ClientRequest $request
        ) use ($document) {
            return Http::response([
                'question' => $request['question'],
                'answer' => implode(PHP_EOL, [
                    'Kural: İletişim sayfasında açık adres bulunmalıdır.',
                    'Durum: UYUMSUZ',
                    'Doküman kanıtı: Web standartları dokümanı.',
                    'Denetim kanıtı: Açık adres bulunamadı.',
                    'Öneri: İletişim sayfasına açık adres ekleyin.',
                ]),
                'status' => 'answered',
                'sources' => [
                    [
                        'document_id' => $document->id,
                        'chunk_index' => 0,
                        'page_number' => 1,
                        'source' => 'documents/web-standards.txt',
                        'similarity_score' => 0.91,
                    ],
                ],
            ]);
        });

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/websites/{$website->id}/cross-analysis"
        )
            ->assertOk()
            ->assertJsonPath(
                'website.id',
                $website->id
            )
            ->assertJsonPath(
                'scan.id',
                $scan->id
            )
            ->assertJsonPath(
                'document_category',
                Document::CATEGORY_WEB_STANDARDS
            )
            ->assertJsonCount(1, 'documents')
            ->assertJsonPath(
                'documents.0.id',
                $document->id
            )
            ->assertJsonPath(
                'cross_analysis.status',
                'answered'
            )
            ->assertJsonCount(
                1,
                'cross_analysis.sources'
            )
            ->assertJsonPath(
                'cross_analysis.sources.0.document_id',
                $document->id
            );

        $this->assertStringContainsString(
            'İletişim sayfasında açık adres',
            $response->json('cross_analysis.report')
        );

        $this->assertStringContainsString(
            'UYUMSUZ',
            $response->json('cross_analysis.report')
        );

        Http::assertSentCount(1);

        Http::assertSent(
            function (
                ClientRequest $request
            ) use ($document): bool {
                return
                    $request->url()
                    === 'http://python.test/internal/rag/answer'
                    && $request->hasHeader(
                        'X-Internal-API-Key',
                        'test-internal-key'
                    )
                    && $request['document_ids']
                    === [$document->id]
                    && str_contains(
                        $request['question'],
                        'missing_contact_address'
                    )
                    && str_contains(
                        $request['question'],
                        'UYUMSUZ'
                    );
            }
        );
    }

    public function test_analysis_fails_when_category_has_no_processed_documents(): void
    {
        [$user, $website] = $this->createUserAndWebsite();

        $this->createCompletedAudit(
            $website,
            $user
        );

        Http::fake();



        Sanctum::actingAs($user);

        $this->postJson(
            "/api/websites/{$website->id}/cross-analysis"
        )
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                (
                    'Seçilen kategoride işlenmiş ve '
                    .'erişilebilir bir doküman bulunamadı.'
                )
            );

        Http::assertNothingSent();
    }

    public function test_user_cannot_analyze_another_departments_website(): void
    {
        [$owner, $website] = $this->createUserAndWebsite();

        $this->createDocument(
            $owner,
            Document::CATEGORY_WEB_STANDARDS,
            'Web Standartları'
        );

        $this->createCompletedAudit(
            $website,
            $owner
        );

        $otherDepartmentId = DB::table('departments')
            ->insertGetId([
                'name' => 'İnsan Kaynakları',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $otherUser = User::factory()->create([
            'department_id' => $otherDepartmentId,
        ]);

        Sanctum::actingAs($otherUser);

        $this->postJson(
            "/api/websites/{$website->id}/cross-analysis"
        )->assertForbidden();
    }

    private function createUserAndWebsite(): array
    {
        $departmentId = DB::table('departments')
            ->insertGetId([
                'name' => 'Bilgi İşlem',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $user = User::factory()->create([
            'department_id' => $departmentId,
        ]);

        $website = Website::query()->create([
            'department_id' => $departmentId,
            'user_id' => $user->id,
            'name' => 'Test Sitesi',
            'base_url' => 'https://example.com',
            'max_pages' => 10,
            'request_delay_ms' => 300,
            'timeout_seconds' => 10,
            'is_active' => true,
        ]);

        return [
            $user,
            $website,
        ];
    }

    private function createDocument(
        User $user,
        string $category,
        string $title
    ): Document {
        return $user->documents()->create([
            'title' => $title,
            'category' => $category,
            'file_name' => 'web-standards.txt',
            'file_path' => 'documents/web-standards.txt',
            'file_type' => 'text/plain',
            'file_size' => 1024,
            'status' => Document::STATUS_PROCESSED,
            'page_count' => 1,
            'processing_error' => null,
        ]);
    }

    private function createCompletedAudit(
        Website $website,
        User $user
    ): WebsiteScan {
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
                'source' => 'cross-analysis-test',
            ],
            'error_message' => null,
            'started_at' => now()->subMinutes(2),
            'completed_at' => now(),
        ]);

        AuditReport::query()->create([
            'website_scan_id' => $scan->id,
            'overall_score' => 75,
            'seo_score' => 80,
            'security_score' => 70,
            'performance_score' => 72,
            'accessibility_score' => 78,
            'weights' => [
                'seo' => 0.25,
                'security' => 0.30,
                'performance' => 0.25,
                'accessibility' => 0.20,
            ],
            'weighted_scores' => [
                'seo' => 20,
                'security' => 21,
                'performance' => 18,
                'accessibility' => 15.6,
            ],
            'general_assessment' => (
            'Test denetim değerlendirmesi.'
            ),
            'priority_recommendations' => [],
        ]);

        return $scan;
    }

    private function createTestTables(): void
    {
        $this->dropTestTables();

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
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

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->string('category')->default('general');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->unsignedBigInteger('file_size');
            $table->string('status');
            $table->unsignedInteger('page_count')->nullable();
            $table->text('processing_error')->nullable();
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

        Schema::create('website_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_scan_id');
            $table->string('category');
            $table->string('metric_key');
            $table->json('metric_value');
            $table->string('unit')->nullable();
            $table->text('page_url')->nullable();
            $table->timestamps();
        });
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('website_metrics');
        Schema::dropIfExists('website_issues');
        Schema::dropIfExists('audit_reports');
        Schema::dropIfExists('website_scans');
        Schema::dropIfExists('websites');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('departments');

        Schema::enableForeignKeyConstraints();
    }
}
