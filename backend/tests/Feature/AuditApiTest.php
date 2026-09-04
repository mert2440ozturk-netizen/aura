<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditApiTest extends TestCase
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
                'AuditApiTest must use SQLite.'
            );
        }

        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_audit_endpoints(): void
    {
        $this->getJson('/api/scans/1')
            ->assertUnauthorized();

        $this->getJson('/api/websites/1/audit-history')
            ->assertUnauthorized();
    }

    public function test_scan_detail_returns_scores_report_metrics_and_filtered_issues(): void
    {
        [$user, $website] = $this->createUserAndWebsite();

        $scan = $this->createAuditScan(
            $website,
            $user,
            '2026-09-04 10:00:00',
            [
                'overall' => 84,
                'seo' => 85,
                'security' => 78,
                'performance' => 86,
                'accessibility' => 90,
            ]
        );

        $scan->issues()->create([
            'category' => 'security',
            'code' => 'missing_csp',
            'severity' => 'high',
            'message' => 'CSP başlığı bulunamadı.',
            'recommendation' => (
            'Content-Security-Policy başlığı ekleyin.'
            ),
            'page_url' => 'https://example.com',
        ]);

        $scan->issues()->create([
            'category' => 'seo',
            'code' => 'short_description',
            'severity' => 'low',
            'message' => 'Meta açıklaması kısa.',
            'recommendation' => 'Meta açıklamasını geliştirin.',
            'page_url' => 'https://example.com',
        ]);

        $scan->metrics()->create([
            'category' => 'performance',
            'metric_key' => 'response_time_ms',
            'metric_value' => [
                'value' => 2400,
            ],
            'unit' => 'ms',
            'page_url' => 'https://example.com',
        ]);

        Sanctum::actingAs($user);

        $this->getJson(
            "/api/scans/{$scan->id}"
            .'?severity=high&category=security'
        )
            ->assertOk()
            ->assertJsonPath('scan.id', $scan->id)
            ->assertJsonPath('website.id', $website->id)
            ->assertJsonPath('scores.overall', 84)
            ->assertJsonPath('scores.seo', 85)
            ->assertJsonPath('scores.security', 78)
            ->assertJsonPath('scores.performance', 86)
            ->assertJsonPath('scores.accessibility', 90)
            ->assertJsonPath(
                'ai_report.general_assessment',
                'Denetim sonucu iyileşme göstermektedir.'
            )
            ->assertJsonPath('filters.severity', 'high')
            ->assertJsonPath('filters.category', 'security')
            ->assertJsonCount(1, 'issues')
            ->assertJsonPath(
                'issues.0.code',
                'missing_csp'
            )
            ->assertJsonPath(
                'issues.0.severity',
                'high'
            )
            ->assertJsonCount(1, 'metrics')
            ->assertJsonPath(
                'metrics.0.key',
                'response_time_ms'
            )
            ->assertJsonPath(
                'metrics.0.value.value',
                2400
            );
    }

    public function test_audit_history_is_chronological_and_does_not_use_n_plus_one_queries(): void
    {
        [$user, $website] = $this->createUserAndWebsite();

        $this->createAuditScan(
            $website,
            $user,
            '2026-09-04 10:00:00',
            [
                'overall' => 84,
                'seo' => 85,
                'security' => 78,
                'performance' => 86,
                'accessibility' => 90,
            ]
        );

        $this->createAuditScan(
            $website,
            $user,
            '2026-09-01 10:00:00',
            [
                'overall' => 58,
                'seo' => 55,
                'security' => 50,
                'performance' => 62,
                'accessibility' => 70,
            ]
        );

        $this->createAuditScan(
            $website,
            $user,
            '2026-09-02 10:00:00',
            [
                'overall' => 72,
                'seo' => 70,
                'security' => 65,
                'performance' => 75,
                'accessibility' => 82,
            ]
        );

        Sanctum::actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson(
            "/api/websites/{$website->id}/audit-history"
        )
            ->assertOk()
            ->assertJsonPath('website.id', $website->id)
            ->assertJsonCount(3, 'history');

        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $scores = array_map(
            static fn (array $audit): float => (
            (float) $audit['overall_score']
            ),
            $response->json('history')
        );

        $this->assertSame(
            [
                58.0,
                72.0,
                84.0,
            ],
            $scores
        );

        $this->assertLessThanOrEqual(
            4,
            $queryCount,
            'Audit history endpoint may contain an N+1 query.'
        );
    }

    public function test_user_cannot_access_another_departments_audit(): void
    {
        [$owner, $website] = $this->createUserAndWebsite();

        $scan = $this->createAuditScan(
            $website,
            $owner,
            '2026-09-04 10:00:00',
            [
                'overall' => 84,
                'seo' => 85,
                'security' => 78,
                'performance' => 86,
                'accessibility' => 90,
            ]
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

        $this->getJson("/api/scans/{$scan->id}")
            ->assertForbidden();

        $this->getJson(
            "/api/websites/{$website->id}/audit-history"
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

    private function createAuditScan(
        Website $website,
        User $user,
        string $completedAt,
        array $scores
    ): WebsiteScan {
        $completed = Carbon::parse($completedAt);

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
                'source' => 'feature-test',
            ],
            'error_message' => null,
            'started_at' => $completed->copy()->subMinutes(2),
            'completed_at' => $completed,
        ]);

        AuditReport::query()->create([
            'website_scan_id' => $scan->id,
            'overall_score' => $scores['overall'],
            'seo_score' => $scores['seo'],
            'security_score' => $scores['security'],
            'performance_score' => $scores['performance'],
            'accessibility_score' => $scores['accessibility'],
            'weights' => [
                'seo' => 0.25,
                'security' => 0.30,
                'performance' => 0.25,
                'accessibility' => 0.20,
            ],
            'weighted_scores' => [
                'seo' => $scores['seo'] * 0.25,
                'security' => $scores['security'] * 0.30,
                'performance' => (
                    $scores['performance'] * 0.25
                ),
                'accessibility' => (
                    $scores['accessibility'] * 0.20
                ),
            ],
            'general_assessment' => (
            'Denetim sonucu iyileşme göstermektedir.'
            ),
            'priority_recommendations' => [
                [
                    'issue_code' => 'missing_csp',
                    'recommendation' => (
                    'CSP başlığı eklenmelidir.'
                    ),
                ],
            ],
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
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('departments');

        Schema::enableForeignKeyConstraints();
    }
}
