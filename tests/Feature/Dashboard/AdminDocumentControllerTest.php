<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicDocument;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\DocumentCategory;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AdminDocumentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_upload_a_private_document(): void
    {
        Storage::fake('local');
        $category = DocumentCategory::where('slug', 'school-policies')->firstOrFail();

        $response = $this->post(route('dashboard.documents.store'), [
            'document_category_id' => $category->id,
            'title' => 'دليل المدرسة',
            'description' => 'نسخة للاستخدام الداخلي.',
            'file' => UploadedFile::fake()->create('guide.pdf', 12, 'application/pdf'),
            'visibility' => 'public',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('academic_documents', [
            'document_category_id' => $category->id,
            'title' => 'دليل المدرسة',
            'visibility' => 'public',
            'uploaded_by' => auth()->id(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_document_uploaded',
            'model_type' => 'App\\Models\\AcademicDocument',
        ]);
        $this->assertNotEmpty(Storage::disk('local')->allFiles('school-documents'));
    }

    public function test_uploaded_file_is_removed_when_document_database_transaction_fails(): void
    {
        Storage::fake('local');
        Event::listen('eloquent.creating: '.AuditLog::class, static function (): never {
            throw new RuntimeException('Simulated audit persistence failure.');
        });
        $category = DocumentCategory::where('slug', 'school-policies')->firstOrFail();

        $response = $this->post(route('dashboard.documents.store'), [
            'document_category_id' => $category->id,
            'title' => 'وثيقة غير محفوظة',
            'file' => UploadedFile::fake()->create('failed.pdf', 12, 'application/pdf'),
            'visibility' => 'public',
        ]);

        $response->assertServerError();
        $this->assertDatabaseMissing('academic_documents', ['title' => 'وثيقة غير محفوظة']);
        $this->assertSame([], Storage::disk('local')->allFiles('school-documents'));
    }

    public function test_seeded_document_can_be_downloaded_from_private_storage(): void
    {
        Storage::fake('local');
        $this->seed(DocumentSeeder::class);
        $document = AcademicDocument::where('title', 'لائحة السلوك والانضباط المدرسي 2026-2027')->firstOrFail();

        $this->get(route('dashboard.documents.download', $document))
            ->assertDownload();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_document_downloaded',
            'model_id' => $document->id,
        ]);
    }
}
