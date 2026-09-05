<?php

namespace Tests\Feature;

use App\Jobs\DocumentProcessingJob;
use App\Models\Department;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestTables();

        Storage::fake('local');
        Queue::fake();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_document_endpoints(): void
    {
        $owner = User::factory()->create();
        $document = $this->createDocument($owner);

        $this->getJson('/api/documents')
            ->assertUnauthorized();

        $this->getJson("/api/documents/{$document->id}")
            ->assertUnauthorized();

        $this->postJson('/api/documents')
            ->assertUnauthorized();
    }

    public function test_user_can_upload_a_valid_document(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->post('/api/documents', [
            'title' => 'Security Policy',
            'category' => Document::CATEGORY_WEB_STANDARDS,
            'file' => UploadedFile::fake()->create(
                'security-policy.pdf',
                100,
                'application/pdf'
            ),
        ], [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath(
                'document.title',
                'Security Policy'
            )
            ->assertJsonPath(
                'document.category',
                Document::CATEGORY_WEB_STANDARDS
            )
            ->assertJsonPath(
                'document.status',
                Document::STATUS_UPLOADED
            );

        $document = Document::firstOrFail();

        Storage::disk('local')
            ->assertExists($document->file_path);

        Queue::assertPushed(
            DocumentProcessingJob::class,
            1
        );
    }

    public function test_user_can_list_and_view_own_documents(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $document = $this->createDocument($user);
        $this->createDocument($otherUser);

        $document->chunks()->create([
            'chunk_index' => 0,
            'page_number' => 1,
            'source' => 'security-policy.pdf',
            'content' => 'Test document content.',
            'embedding' => null,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(1, 'documents')
            ->assertJsonPath(
                'documents.0.id',
                $document->id
            );

        $this->getJson("/api/documents/{$document->id}")
            ->assertOk()
            ->assertJsonPath(
                'document.id',
                $document->id
            )
            ->assertJsonPath(
                'document.chunk_count',
                1
            )
            ->assertJsonPath(
                'document.chunks.0.content',
                'Test document content.'
            );
    }

    public function test_user_cannot_view_another_users_document(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $document = $this->createDocument($owner);

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/documents/{$document->id}")
            ->assertForbidden();
    }

    public function test_manager_can_only_view_own_departments_documents(): void
    {
        $managerRole = Role::create([
            'name' => 'kurum_yoneticisi',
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
            'department_id' => $ownDepartment->id,
        ]);

        $otherEmployee = User::factory()->create([
            'department_id' => $otherDepartment->id,
        ]);

        $ownDocument = $this->createDocument($ownEmployee);
        $otherDocument = $this->createDocument($otherEmployee);

        Sanctum::actingAs($manager);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(1, 'documents')
            ->assertJsonPath(
                'documents.0.id',
                $ownDocument->id
            );

        $this->getJson("/api/documents/{$ownDocument->id}")
            ->assertOk();

        $this->getJson("/api/documents/{$otherDocument->id}")
            ->assertForbidden();
    }

    public function test_unsupported_file_type_is_rejected(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->post('/api/documents', [
            'file' => UploadedFile::fake()->create(
                'malware.exe',
                100,
                'application/x-msdownload'
            ),
        ], [
            'Accept' => 'application/json',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('documents', 0);
        Queue::assertNothingPushed();
    }

    public function test_oversized_file_is_rejected(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->post('/api/documents', [
            'file' => UploadedFile::fake()->create(
                'large.pdf',
                10241,
                'application/pdf'
            ),
        ], [
            'Accept' => 'application/json',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('documents', 0);
        Queue::assertNothingPushed();
    }

    private function createDocument(User $user): Document
    {
        return Document::create([
            'user_id' => $user->id,
            'title' => 'Test Document',
            'category' => Document::CATEGORY_GENERAL,
            'file_name' => 'test.pdf',
            'file_path' => "documents/{$user->id}/test.pdf",
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => Document::STATUS_PROCESSED,
            'page_count' => 1,
            'processing_error' => null,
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
            'document_chunks',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id');
                $table->unsignedInteger('chunk_index');
                $table->unsignedInteger('page_number')->nullable();
                $table->string('source')->nullable();
                $table->text('content');
                $table->text('embedding')->nullable();
                $table->timestamps();
            }
        );
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('document_chunks');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');

        Schema::enableForeignKeyConstraints();
    }
}
