<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitApiTest extends TestCase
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

    public function test_auth_endpoint_is_rate_limited(): void
    {
        for ($requestNumber = 1; $requestNumber <= 10; $requestNumber++) {
            $this->postJson('/api/login', [
                'email' => 'rate-limit-test@example.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'rate-limit-test@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertExactJson([
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Çok fazla istek gönderildi.',
            ]);
    }

    public function test_authenticated_api_is_rate_limited_per_user(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        for ($requestNumber = 1; $requestNumber <= 60; $requestNumber++) {
            $this->getJson('/api/user')
                ->assertOk();
        }

        $this->getJson('/api/user')
            ->assertStatus(429)
            ->assertExactJson([
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Çok fazla istek gönderildi.',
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
