<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_user_endpoints(): void
    {
        $targetUser = User::factory()->create();

        $requests = [
            ['getJson', '/api/users', []],
            ['postJson', '/api/users', [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'password123',
            ]],
            ['getJson', "/api/users/{$targetUser->id}", []],
            ['patchJson', "/api/users/{$targetUser->id}", [
                'name' => 'Updated User',
            ]],
            ['deleteJson', "/api/users/{$targetUser->id}", []],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $this->{$method}($uri, $data)
                ->assertUnauthorized();
        }
    }

    public function test_admin_can_use_all_user_endpoints(): void
    {
        $adminRole = Role::create([
            'name' => 'admin',
        ]);

        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/users')
            ->assertOk();

        $createResponse = $this->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role_id' => $employeeRole->id,
            'department_id' => $department->id,
        ])
            ->assertCreated()
            ->assertJsonPath('user.name', 'New User')
            ->assertJsonPath('user.role.name', 'calisan')
            ->assertJsonPath(
                'user.department.name',
                'Bilgi İşlem'
            );

        $userId = $createResponse->json('user.id');

        $this->getJson("/api/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('email', 'new@example.com');

        $this->patchJson("/api/users/{$userId}", [
            'name' => 'Updated User',
            'email' => 'updated@example.com',
        ])
            ->assertOk()
            ->assertJsonPath(
                'user.name',
                'Updated User'
            )
            ->assertJsonPath(
                'user.email',
                'updated@example.com'
            );

        $this->deleteJson("/api/users/{$userId}")
            ->assertOk();

        $this->assertDatabaseMissing('users', [
            'id' => $userId,
        ]);
    }

    public function test_manager_can_only_manage_users_in_own_department(): void
    {
        $managerRole = Role::create([
            'name' => 'kurum_yoneticisi',
        ]);

        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $ownDepartment = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $otherDepartment = Department::create([
            'name' => 'İnsan Kaynakları',
        ]);

        $manager = User::factory()->create([
            'role_id' => $managerRole->id,
            'department_id' => $ownDepartment->id,
        ]);

        $ownEmployee = User::factory()->create([
            'role_id' => $employeeRole->id,
            'department_id' => $ownDepartment->id,
        ]);

        $otherEmployee = User::factory()->create([
            'role_id' => $employeeRole->id,
            'department_id' => $otherDepartment->id,
        ]);

        Sanctum::actingAs($manager);

        $response = $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(2);

        $returnedIds = collect($response->json())
            ->pluck('id')
            ->all();

        $this->assertContains($manager->id, $returnedIds);
        $this->assertContains($ownEmployee->id, $returnedIds);
        $this->assertNotContains($otherEmployee->id, $returnedIds);

        $this->getJson("/api/users/{$ownEmployee->id}")
            ->assertOk();

        $this->patchJson(
            "/api/users/{$ownEmployee->id}",
            ['name' => 'Department User']
        )
            ->assertOk()
            ->assertJsonPath(
                'user.name',
                'Department User'
            );

        $this->getJson("/api/users/{$otherEmployee->id}")
            ->assertForbidden();

        $this->patchJson(
            "/api/users/{$otherEmployee->id}",
            ['name' => 'Forbidden Update']
        )->assertForbidden();

        $this->postJson('/api/users', [
            'name' => 'Forbidden User',
            'email' => 'forbidden@example.com',
            'password' => 'password123',
        ])->assertForbidden();

        $this->deleteJson("/api/users/{$ownEmployee->id}")
            ->assertForbidden();
    }

    public function test_manager_cannot_change_role_or_department(): void
    {
        $managerRole = Role::create([
            'name' => 'kurum_yoneticisi',
        ]);

        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $manager = User::factory()->create([
            'role_id' => $managerRole->id,
            'department_id' => $department->id,
        ]);

        $employee = User::factory()->create([
            'role_id' => $employeeRole->id,
            'department_id' => $department->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson("/api/users/{$employee->id}", [
            'role_id' => $managerRole->id,
            'department_id' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'role_id',
                'department_id',
            ]);
    }

    public function test_employee_cannot_access_user_management(): void
    {
        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $employee = User::factory()->create([
            'role_id' => $employeeRole->id,
            'department_id' => $department->id,
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/users')
            ->assertForbidden();

        $this->getJson("/api/users/{$employee->id}")
            ->assertForbidden();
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
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');

        Schema::enableForeignKeyConstraints();
    }
}
