<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ErrorResponseApiTest extends TestCase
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

    public function test_unauthenticated_error_has_consistent_json_format(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson([
                'code' => 'AUTHENTICATION_REQUIRED',
                'message' => 'Kimlik doğrulaması gereklidir.',
            ]);
    }

    public function test_forbidden_error_has_consistent_json_format(): void
    {
        $employeeRole = Role::create([
            'name' => 'calisan',
        ]);

        $employee = User::factory()->create([
            'role_id' => $employeeRole->id,
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/admin/test')
            ->assertForbidden()
            ->assertExactJson([
                'code' => 'FORBIDDEN',
                'message' => 'Bu işlem için yetkiniz bulunmuyor.',
            ]);
    }

    public function test_validation_error_has_consistent_json_format(): void
    {
        $this->postJson('/api/login', [
            'email' => 'invalid-email',
            'password' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'code',
                'VALIDATION_FAILED'
            )
            ->assertJsonPath(
                'message',
                'Gönderilen veriler geçersiz.'
            )
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);
    }

    public function test_not_found_error_has_consistent_json_format(): void
    {
        $this->getJson('/api/route-that-does-not-exist')
            ->assertNotFound()
            ->assertExactJson([
                'code' => 'RESOURCE_NOT_FOUND',
                'message' => 'İstenen kaynak bulunamadı.',
            ]);
    }

    public function test_method_not_allowed_has_consistent_json_format(): void
    {
        $this->putJson('/api/login')
            ->assertStatus(405)
            ->assertExactJson([
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Bu HTTP metoduna izin verilmiyor.',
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
        Schema::dropIfExists('roles');

        Schema::enableForeignKeyConstraints();
    }
}
