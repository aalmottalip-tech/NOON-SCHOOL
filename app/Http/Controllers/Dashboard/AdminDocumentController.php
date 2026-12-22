<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicDocument;
use App\Models\AuditLog;
use App\Models\DocumentCategory;
use App\Models\DocumentShare;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AdminDocumentController extends Controller
{
    private const VISIBILITIES = [
        'public',
        'admin_only',
        'teachers_only',
        'students_only',
        'guardians_only',
        'specific_users',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $documentsQuery = AcademicDocument::query()
            ->with(['category', 'uploader', 'shares.user', 'studentDocuments.enrollment.user'])
            ->latest();

        if (! $user->isAdmin()) {
            $roleVisibility = match ($user->schoolRole()) {
                'teacher' => 'teachers_only',
                'student' => 'students_only',
                'guardian' => 'guardians_only',
                default => 'admin_only',
            };

            $documentsQuery->where('is_archived', false)
                ->where(function (Builder $query) use ($user, $roleVisibility): void {
                    $query->where('uploaded_by', $user->getSchoolActorId())
                        ->orWhereIn('visibility', ['public', $roleVisibility])
                        ->orWhereHas('studentDocuments.enrollment', function (Builder $enrollments) use ($user): void {
                            $enrollments->where('user_id', $user->id);

                            if ($user->isGuardian()) {
                                $enrollments->orWhereHas('user.guardians', fn (Builder $guardians) => $guardians->whereKey($user->id));
                            }
                        })
                        ->orWhereHas('shares', fn (Builder $shares) => $shares
                            ->where('user_id', $user->id)
                            ->where(fn (Builder $valid) => $valid->whereNull('expires_at')->orWhere('expires_at', '>', now())));
                });
        }

        $documents = $documentsQuery->paginate(20);

        return view('dashboard.documents.index', [
            'documents' => $documents,
            'categories' => DocumentCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'enrollments' => $user->isAdmin()
                ? StudentEnrollment::query()->with('user')->where('status', 'active')->latest()->get()
                : collect(),
            'users' => $user->isAdmin()
                ? User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email'])
                : collect(),
            'visibilities' => self::VISIBILITIES,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'exists:document_categories,id'],
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'category-'.Str::lower(Str::random(12));
        }

        $category = DocumentCategory::create([
            ...$validated,
            'slug' => $slug,
            'is_active' => true,
        ]);
        AuditLog::log('document_category_created', $category);

        return back()->with('success', 'تمت إضافة تصنيف الوثائق.');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', AcademicDocument::class);
        $validated = $request->validate([
            'document_category_id' => ['required', 'exists:document_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'visibility' => ['required', Rule::in(self::VISIBILITIES)],
            'student_enrollment_id' => ['nullable', 'exists:student_enrollments,id'],
            'document_type' => ['required_with:student_enrollment_id', 'nullable', Rule::in([
                'birth_certificate', 'passport', 'transfer_certificate', 'national_id',
            ])],
        ]);

        if (! $request->user()->isAdmin() && ! in_array($validated['visibility'], ['public', 'teachers_only'], true)) {
            return back()->withErrors(['visibility' => 'لا يملك المعلم صلاحية نشر الملفات لهذه الفئة.'])->withInput();
        }
        abort_if(! $request->user()->isAdmin() && ! empty($validated['student_enrollment_id']), 403);

        $category = DocumentCategory::where('is_active', true)->findOrFail($validated['document_category_id']);
        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('school-documents', 'local');
        if ($path === false) {
            throw new RuntimeException('تعذر حفظ الملف في وحدة التخزين الخاصة.');
        }

        try {
            DB::transaction(function () use ($validated, $request, $uploadedFile, $path, $category): void {
                $document = AcademicDocument::create([
                    'document_category_id' => $category->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'file_path' => $path,
                    'file_type' => $uploadedFile->extension(),
                    'file_size' => $uploadedFile->getSize(),
                    'visibility' => $validated['visibility'],
                    'uploaded_by' => $request->user()->getSchoolActorId(),
                ]);

                if (! empty($validated['student_enrollment_id'])) {
                    abort_unless($request->user()->isAdmin(), 403);
                    StudentDocument::create([
                        'student_enrollment_id' => $validated['student_enrollment_id'],
                        'document_type' => $validated['document_type'],
                        'academic_document_id' => $document->id,
                    ]);
                }

                AuditLog::log('academic_document_uploaded', $document, null, [
                    'document_category_id' => $category->id,
                    'visibility' => $document->visibility,
                    'file_size' => $document->file_size,
                ]);
            });
        } catch (Throwable $exception) {
            $disk = Storage::disk('local');
            $deleted = $disk->delete($path);
            if (! $deleted && $disk->exists($path)) {
                throw new RuntimeException('تعذر التراجع عن رفع الملف بعد فشل حفظ الوثيقة.', previous: $exception);
            }

            throw $exception;
        }

        return back()->with('success', 'تم رفع الوثيقة إلى التخزين الخاص.');
    }

    public function download(AcademicDocument $document)
    {
        $this->authorize('download', $document);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'الملف غير موجود في التخزين.');

        AuditLog::log('academic_document_downloaded', $document);

        return Storage::disk('local')->download(
            $document->file_path,
            Str::slug($document->title).'.'.$document->file_type
        );
    }

    public function share(Request $request, AcademicDocument $document): RedirectResponse
    {
        $this->authorize('update', $document);
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'can_download' => ['required', 'boolean'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        if (User::where('status', 'active')->whereKey($validated['user_id'])->doesntExist()) {
            return back()->withErrors(['user_id' => 'لا يمكن مشاركة الوثيقة مع حساب غير نشط.']);
        }

        DB::transaction(function () use ($validated, $request, $document): void {
            $document->update(['visibility' => 'specific_users']);
            DocumentShare::updateOrCreate(
                ['academic_document_id' => $document->id, 'user_id' => $validated['user_id']],
                [
                    'can_download' => $validated['can_download'],
                    'shared_by' => $request->user()->getSchoolActorId(),
                    'shared_at' => now(),
                    'expires_at' => $validated['expires_at'] ?? null,
                ]
            );
            AuditLog::log('academic_document_shared', $document, null, [
                'user_id' => $validated['user_id'],
                'can_download' => (bool) $validated['can_download'],
                'expires_at' => $validated['expires_at'] ?? null,
            ]);
        });

        return back()->with('success', 'تمت مشاركة الوثيقة بصلاحيات محددة.');
    }

    public function verifyStudentDocument(Request $request, StudentDocument $studentDocument): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $studentDocument->update([
            'is_verified' => $request->boolean('is_verified'),
            'verified_by' => $request->boolean('is_verified') ? $request->user()->getSchoolActorId() : null,
        ]);
        AuditLog::log(
            $request->boolean('is_verified') ? 'student_document_verified' : 'student_document_verification_revoked',
            $studentDocument
        );

        return back()->with('success', $request->boolean('is_verified') ? 'تم توثيق مستند الطالب.' : 'تم إلغاء توثيق المستند.');
    }

    public function archive(Request $request, AcademicDocument $document): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $document->update(['is_archived' => true]);
        AuditLog::log('academic_document_archived', $document);

        return back()->with('success', 'تمت أرشفة الوثيقة وإيقاف الوصول إليها.');
    }
}
