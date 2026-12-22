<?php

namespace Database\Seeders;

use App\Models\AcademicDocument;
use App\Models\DocumentCategory;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@noon.test')->first();
        $documents = [];

        // 1. Categories
        $catPolicies = DocumentCategory::firstOrCreate(
            ['slug' => 'school-policies'],
            [
                'name' => 'اللوائح والتعاميم المدرسية',
                'description' => 'قواعد السلوك والمواظبة، والسياسات الأكاديمية والمالية للمدرسة',
                'is_active' => true,
            ]
        );

        $catCurriculum = DocumentCategory::firstOrCreate(
            ['slug' => 'curriculum-plans'],
            [
                'name' => 'المناهج والخطط الأسبوعية',
                'description' => 'الخطط الفصلية للمواد وتوزيع المناهج للعام الدراسي',
                'is_active' => true,
            ]
        );

        $catStudentDocs = DocumentCategory::firstOrCreate(
            ['slug' => 'student-records'],
            [
                'name' => 'الملفات الرسمية للطلاب',
                'description' => 'شهادات الميلاد، الهويات الوطنية، وسجلات التطعيم',
                'is_active' => true,
            ]
        );

        // 2. Documents
        $policyDoc = AcademicDocument::firstOrCreate(
            ['title' => 'لائحة السلوك والانضباط المدرسي 2026-2027'],
            [
                'document_category_id' => $catPolicies->id,
                'description' => 'الدليل الشامل لحقوق وواجبات الطالب وولي الأمر في مدرسة نون',
                'file_path' => 'documents/school_code_of_conduct_2026.pdf',
                'file_type' => 'pdf',
                'file_size' => 1048576, // 1 MB
                'visibility' => 'public',
                'uploaded_by' => $admin?->id,
                'version' => 1,
                'is_archived' => false,
            ]
        );
        $documents[] = $policyDoc;

        $curriculumDoc = AcademicDocument::firstOrCreate(
            ['title' => 'الخطة التدريسية لمقرر الرياضيات 1'],
            [
                'document_category_id' => $catCurriculum->id,
                'description' => 'توزيع الحصص والواجبات والمشاريع للفصل الدراسي الأول',
                'file_path' => 'documents/math101_syllabus.pdf',
                'file_type' => 'pdf',
                'file_size' => 524288, // 512 KB
                'visibility' => 'teachers_only',
                'uploaded_by' => $admin?->id,
                'version' => 1,
                'is_archived' => false,
            ]
        );
        $documents[] = $curriculumDoc;

        // Student Verified Document
        $yousef = User::where('email', 'student.yousef@noon.test')->first();
        $enrollmentYousef = $yousef ? StudentEnrollment::where('user_id', $yousef->id)->first() : null;

        if ($enrollmentYousef) {
            $studentDocFile = AcademicDocument::firstOrCreate(
                ['title' => 'شهادة ميلاد الطالب - يوسف عبدالله الشمري'],
                [
                    'document_category_id' => $catStudentDocs->id,
                    'description' => 'نسخة رسمية مصدقة من سجل الأحوال المدنية',
                    'file_path' => 'documents/students/yousef_birth_cert.pdf',
                    'file_type' => 'pdf',
                    'file_size' => 314572,
                    'visibility' => 'admin_only',
                    'related_model_type' => StudentEnrollment::class,
                    'related_model_id' => $enrollmentYousef->id,
                    'uploaded_by' => $admin?->id,
                    'version' => 1,
                    'is_archived' => false,
                ]
            );
            $documents[] = $studentDocFile;

            StudentDocument::firstOrCreate(
                [
                    'student_enrollment_id' => $enrollmentYousef->id,
                    'document_type' => 'birth_certificate',
                ],
                [
                    'academic_document_id' => $studentDocFile->id,
                    'is_verified' => true,
                    'verified_by' => $admin?->id,
                ]
            );
        }

        $disk = Storage::disk('local');
        $samplePdf = Pdf::loadHTML(
            '<html><body><h1>Sample document</h1><p>This file is generated for local development.</p></body></html>'
        )->output();

        foreach ($documents as $document) {
            if ($disk->exists($document->file_path)) {
                continue;
            }

            if (! $disk->put($document->file_path, $samplePdf)) {
                throw new RuntimeException("Unable to create seeded document file [{$document->file_path}].");
            }
        }
    }
}
