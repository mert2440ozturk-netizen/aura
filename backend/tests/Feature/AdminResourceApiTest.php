<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminResourceApiTest extends TestCase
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

    public function test_unauthenticated_user_cannot_access_admin_resources(): void
    {
        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $role = Role::create([
            'name' => 'editor',
        ]);

        $requests = [
            ['getJson', '/api/departments', []],
            ['postJson', '/api/departments', ['name' => 'Yeni Departman']],
            ['getJson', "/api/departments/{$department->id}", []],
            ['patchJson', "/api/departments/{$department->id}", ['name' => 'Güncel']],
            ['deleteJson', "/api/departments/{$department->id}", []],
            ['getJson', '/api/roles', []],
            ['postJson', '/api/roles', ['name' => 'new_role']],
            ['getJson', "/api/roles/{$role->id}", []],
            ['patchJson', "/api/roles/{$role->id}", ['name' => 'updated_role']],
            ['deleteJson', "/api/roles/{$role->id}", []],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $this->{$method}($uri, $data)
                ->assertUnauthorized();
        }
    }

    public function test_employee_cannot_access_admin_resources(): void
    {
        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $targetRole = Role::create([
            'name' => 'editor',
        ]);

        $department = Department::create([
            'name' => 'Bilgi İşlem',
        ]);

        $employee = User::factory()->create([
            'role_id' => $employeeRole->id,
            'department_id' => $department->id,
        ]);

        Sanctum::actingAs($employee);

        $requests = [
            ['getJson', '/api/departments', []],
            ['postJson', '/api/departments', ['name' => 'Yeni Departman']],
            ['getJson', "/api/departments/{$department->id}", []],
            ['patchJson', "/api/departments/{$department->id}", ['name' => 'Güncel']],
            ['deleteJson', "/api/departments/{$department->id}", []],
            ['getJson', '/api/roles', []],
            ['postJson', '/api/roles', ['name' => 'new_role']],
            ['getJson', "/api/roles/{$targetRole->id}", []],
            ['patchJson', "/api/roles/{$targetRole->id}", ['name' => 'updated_role']],
            ['deleteJson', "/api/roles/{$targetRole->id}", []],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $this->{$method}($uri, $data)
                ->assertForbidden();
        }
    }

    public function test_admin_can_use_all_department_endpoints(): void
    {
        $admin = $this->createAdmin();

        Sanctum::actingAs($admin);

        $this->getJson('/api/departments')
            ->assertOk();

        $createResponse = $this->postJson('/api/departments', [
            'name' => 'Bilgi İşlem',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'department.name',
                'Bilgi İşlem'
            );

        $departmentId = $createResponse->json('department.id');

        $this->getJson("/api/departments/{$departmentId}")
            ->assertOk()
            ->assertJsonPath('name', 'Bilgi İşlem');

        $this->patchJson(
            "/api/departments/{$departmentId}",
            ['name' => 'Yazılım']
        )
            ->assertOk()
            ->assertJsonPath(
                'department.name',
                'Yazılım'
            );

        $this->deleteJson("/api/departments/{$departmentId}")
            ->assertOk();

        $this->assertDatabaseMissing('departments', [
            'id' => $departmentId,
        ]);
    }

    public function test_admin_can_use_all_role_endpoints(): void
    {
        $admin = $this->createAdmin();

        Sanctum::actingAs($admin);

        $this->getJson('/api/roles')
            ->assertOk();

        $createResponse = $this->postJson('/api/roles', [
            'name' => 'editor',
        ])
            ->assertCreated()
            ->assertJsonPath('role.name', 'editor');

        $roleId = $createResponse->json('role.id');

        $this->getJson("/api/roles/{$roleId}")
            ->assertOk()
            ->assertJsonPath('name', 'editor');

        $this->patchJson(
            "/api/roles/{$roleId}",
            ['name' => 'auditor']
        )
            ->assertOk()
            ->assertJsonPath('role.name', 'auditor');

        $this->deleteJson("/api/roles/{$roleId}")
            ->assertOk();

        $this->assertDatabaseMissing('roles', [
            'id' => $roleId,
        ]);
    }

    private function createAdmin(): User
    {
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
        ]);

        return User::factory()->create([
            'role_id' => $adminRole->id,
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
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');

        Schema::enableForeignKeyConstraints();
    }
}
