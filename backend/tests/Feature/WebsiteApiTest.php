<?php

namespace Tests\Feature;

use App\Jobs\WebsiteScanJob;
use App\Models\Department;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebsiteApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestTables();
        Queue::fake();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_website_endpoints(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $owner = User::factory()->create([
            'department_id' => $department->id,
        ]);

        $website = $this->createWebsite(
            $owner,
            $department
        );

        $this->getJson('/api/websites')
            ->assertUnauthorized();

        $this->postJson('/api/websites', [
            'name' => 'AURA',
            'base_url' => 'https://example.com',
        ])->assertUnauthorized();

        $this->postJson(
            "/api/websites/{$website->id}/scan"
        )->assertUnauthorized();

        $this->getJson(
            "/api/websites/{$website->id}/scans"
        )->assertUnauthorized();
    }

    public function test_user_can_create_and_list_department_website(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::factory()->create([
            'department_id' => $department->id,
        ]);

        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/websites', [
            'name' => 'AURA Website',
            'base_url' => 'https://example.com/',
            'max_pages' => 25,
            'request_delay_ms' => 750,
            'timeout_seconds' => 15,
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath(
                'website.name',
                'AURA Website'
            )
            ->assertJsonPath(
                'website.base_url',
                'https://example.com'
            )
            ->assertJsonPath(
                'website.department.id',
                $department->id
            )
            ->assertJsonPath(
                'website.created_by.id',
                $user->id
            );

        $websiteId = $createResponse->json('website.id');

        $this->getJson('/api/websites')
            ->assertOk()
            ->assertJsonCount(1, 'websites')
            ->assertJsonPath(
                'websites.0.id',
                $websiteId
            );
    }

    public function test_user_only_lists_own_departments_websites(): void
    {
        $ownDepartment = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $otherDepartment = Department::create([
            'name' => 'İnsan Kaynakları',
        ]);

        $user = User::factory()->create([
            'department_id' => $ownDepartment->id,
        ]);

        $otherUser = User::factory()->create([
            'department_id' => $otherDepartment->id,
        ]);

        $ownWebsite = $this->createWebsite(
            $user,
            $ownDepartment
        );

        $this->createWebsite(
            $otherUser,
            $otherDepartment,
            'https://other.example.com'
        );

        Sanctum::actingAs($user);

        $this->getJson('/api/websites')
            ->assertOk()
            ->assertJsonCount(1, 'websites')
            ->assertJsonPath(
                'websites.0.id',
                $ownWebsite->id
            );
    }

    public function test_user_can_start_and_list_a_scan(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::factory()->create([
            'department_id' => $department->id,
        ]);

        $website = $this->createWebsite(
            $user,
            $department
        );

        Sanctum::actingAs($user);

        $scanResponse = $this->postJson(
            "/api/websites/{$website->id}/scan",
            [
                'max_pages' => 10,
                'request_delay_ms' => 500,
                'timeout_seconds' => 10,
            ]
        )
            ->assertStatus(202)
            ->assertJsonPath(
                'scan.status',
                WebsiteScan::STATUS_PENDING
            )
            ->assertJsonPath(
                'scan.max_pages',
                10
            );

        $scanId = $scanResponse->json('scan.id');

        $this->getJson(
            "/api/websites/{$website->id}/scans"
        )
            ->assertOk()
            ->assertJsonCount(1, 'scans')
            ->assertJsonPath(
                'scans.0.id',
                $scanId
            );

        Queue::assertPushed(
            WebsiteScanJob::class,
            1
        );
    }

    public function test_user_cannot_access_another_departments_scans(): void
    {
        $ownDepartment = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $otherDepartment = Department::create([
            'name' => 'İnsan Kaynakları',
        ]);

        $user = User::factory()->create([
            'department_id' => $ownDepartment->id,
        ]);

        $otherUser = User::factory()->create([
            'department_id' => $otherDepartment->id,
        ]);

        $otherWebsite = $this->createWebsite(
            $otherUser,
            $otherDepartment
        );

        Sanctum::actingAs($user);

        $this->postJson(
            "/api/websites/{$otherWebsite->id}/scan"
        )->assertForbidden();

        $this->getJson(
            "/api/websites/{$otherWebsite->id}/scans"
        )->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_inactive_website_cannot_be_scanned(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::factory()->create([
            'department_id' => $department->id,
        ]);

        $website = $this->createWebsite(
            $user,
            $department,
            'https://example.com',
            false
        );

        Sanctum::actingAs($user);

        $this->postJson(
            "/api/websites/{$website->id}/scan"
        )->assertUnprocessable();

        Queue::assertNothingPushed();
    }

    public function test_duplicate_active_scan_returns_conflict(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::factory()->create([
            'department_id' => $department->id,
        ]);

        $website = $this->createWebsite(
            $user,
            $department
        );

        WebsiteScan::create([
            'website_id' => $website->id,
            'user_id' => $user->id,
            'status' => WebsiteScan::STATUS_CRAWLING,
            'max_pages' => 20,
            'request_delay_ms' => 500,
            'timeout_seconds' => 10,
        ]);

        Sanctum::actingAs($user);

        $this->postJson(
            "/api/websites/{$website->id}/scan"
        )->assertStatus(409);

        Queue::assertNothingPushed();
    }

    public function test_invalid_website_url_is_rejected(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::factory()->create([
            'department_id' => $department->id,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/websites', [
            'name' => 'Invalid Website',
            'base_url' => 'ftp://example.com',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('base_url');

        $this->assertDatabaseCount('websites', 0);
    }

    private function createWebsite(
        User $user,
        Department $department,
        string $url = 'https://example.com',
        bool $isActive = true
    ): Website {
        return Website::create([
            'department_id' => $department->id,
            'user_id' => $user->id,
            'name' => 'Test Website',
            'base_url' => $url,
            'max_pages' => 20,
            'request_delay_ms' => 500,
            'timeout_seconds' => 10,
            'is_active' => $isActive,
        ]);
    }

    private function createTestTables(): void
    {
        $this->dropTestTables();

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

        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id');
            $table->foreignId('user_id');
            $table->string('name');
            $table->string('base_url');
            $table->unsignedInteger('max_pages')->default(20);
            $table->unsignedInteger(
                'request_delay_ms'
            )->default(500);
            $table->unsignedInteger(
                'timeout_seconds'
            )->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create(
            'website_scans',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('website_id');
                $table->foreignId('user_id');
                $table->string('status');
                $table->unsignedInteger('max_pages');
                $table->unsignedInteger('request_delay_ms');
                $table->unsignedInteger('timeout_seconds');
                $table->unsignedInteger(
                    'pages_discovered'
                )->default(0);
                $table->text('crawl_result')->nullable();
                $table->text('analysis_result')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            }
        );
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('website_scans');
        Schema::dropIfExists('websites');
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');

        Schema::enableForeignKeyConstraints();
    }
}
