<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Dashboard\AdminAcademicController;
use App\Http\Controllers\Dashboard\AdminAnnouncementController;
use App\Http\Controllers\Dashboard\AdminAttendanceController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\AdminDocumentController;
use App\Http\Controllers\Dashboard\AdminExamController;
use App\Http\Controllers\Dashboard\AdminFinanceController;
use App\Http\Controllers\Dashboard\AdminHrController;
use App\Http\Controllers\Dashboard\AdminSecurityController;
use App\Http\Controllers\Dashboard\AdminStudentController;
use App\Http\Controllers\Dashboard\AdminStudentLifecycleController;
use App\Http\Controllers\Dashboard\AdminTimetableController;
use App\Http\Controllers\Dashboard\GuardianDashboardController;
use App\Http\Controllers\Dashboard\StudentDashboardController;
use App\Http\Controllers\Dashboard\TeacherDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Noon School Management System
|--------------------------------------------------------------------------
*/

// Welcome page
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

// ──────────────────────────────────────────────────────────────
// Authentication Routes (Guest only)
// ──────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // Password Reset
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

// Two Factor Challenge (semi-guest: session exists but not fully authed)
Route::get('/two-factor-challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.login');
Route::post('/two-factor-challenge', [TwoFactorController::class, 'verify'])->name('two-factor.login.store');

// ──────────────────────────────────────────────────────────────
// Authenticated Routes
// ──────────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Two Factor Setup (for authenticated users)
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // Dashboard redirect helper
    Route::get('/dashboard', function () {
        $user = auth()->user();

        return match ($user->role) {
            'admin' => redirect()->route('dashboard.admin'),
            'teacher' => redirect()->route('dashboard.teacher'),
            'student' => redirect()->route('dashboard.student'),
            'guardian' => redirect()->route('dashboard.guardian'),
            default => redirect()->route('login'),
        };
    })->name('dashboard');

    // ──────────────────────────────────────────────────────
    // Dashboards (protected by role + 2FA enforcement)
    // ──────────────────────────────────────────────────────
    Route::prefix('dashboard')->middleware('ensure.2fa')->group(function () {

        Route::middleware('ensure.role:admin')->group(function () {
            Route::get('/admin', [AdminDashboardController::class, 'index'])
                ->name('dashboard.admin');

            Route::get('/admin/students', [AdminStudentController::class, 'index'])
                ->name('dashboard.admin.students.index');
            Route::get('/admin/students/create', [AdminStudentController::class, 'create'])
                ->name('dashboard.admin.students.create');
            Route::post('/admin/students', [AdminStudentController::class, 'store'])
                ->name('dashboard.admin.students.store');
            Route::get('/admin/students/{student}/edit', [AdminStudentController::class, 'edit'])
                ->name('dashboard.admin.students.edit');
            Route::put('/admin/students/{student}', [AdminStudentController::class, 'update'])
                ->name('dashboard.admin.students.update');

            Route::get('/admin/academic', [AdminAcademicController::class, 'index'])
                ->name('dashboard.admin.academic.index');
            Route::post('/admin/academic/grades', [AdminAcademicController::class, 'storeGrade'])
                ->name('dashboard.admin.academic.grades.store');
            Route::put('/admin/academic/grades/{grade}', [AdminAcademicController::class, 'updateGrade'])
                ->name('dashboard.admin.academic.grades.update');
            Route::post('/admin/academic/sections', [AdminAcademicController::class, 'storeSection'])
                ->name('dashboard.admin.academic.sections.store');
            Route::put('/admin/academic/sections/{section}', [AdminAcademicController::class, 'updateSection'])
                ->name('dashboard.admin.academic.sections.update');
            Route::post('/admin/academic/subjects', [AdminAcademicController::class, 'storeSubject'])
                ->name('dashboard.admin.academic.subjects.store');
            Route::put('/admin/academic/subjects/{subject}', [AdminAcademicController::class, 'updateSubject'])
                ->name('dashboard.admin.academic.subjects.update');
            Route::post('/admin/academic/assignments', [AdminAcademicController::class, 'assignSubject'])
                ->name('dashboard.admin.academic.assignments.store');

            Route::get('/admin/finance', [AdminFinanceController::class, 'index'])
                ->name('dashboard.admin.finance.index');
            Route::post('/admin/finance/invoices', [AdminFinanceController::class, 'storeInvoice'])
                ->name('dashboard.admin.finance.invoices.store');
            Route::post('/admin/finance/invoices/{invoice}/payments', [AdminFinanceController::class, 'storePayment'])
                ->name('dashboard.admin.finance.payments.store');

            Route::get('/admin/hr', [AdminHrController::class, 'index'])
                ->name('dashboard.admin.hr.index');
            Route::post('/admin/hr/employees', [AdminHrController::class, 'storeEmployee'])
                ->name('dashboard.admin.hr.employees.store');
            Route::put('/admin/hr/employees/{employee}', [AdminHrController::class, 'updateEmployee'])
                ->name('dashboard.admin.hr.employees.update');
            Route::post('/admin/hr/departments', [AdminHrController::class, 'storeDepartment'])
                ->name('dashboard.admin.hr.departments.store');
            Route::post('/admin/hr/adjustments', [AdminHrController::class, 'storeAdjustment'])
                ->name('dashboard.admin.hr.adjustments.store');
            Route::post('/admin/hr/payrolls', [AdminHrController::class, 'generatePayroll'])
                ->name('dashboard.admin.hr.payrolls.store');
            Route::put('/admin/hr/payrolls/{payroll}/status', [AdminHrController::class, 'updatePayrollStatus'])
                ->name('dashboard.admin.hr.payrolls.status');

            Route::get('/admin/attendance', [AdminAttendanceController::class, 'index'])
                ->name('dashboard.admin.attendance.index');
            Route::post('/admin/attendance/employees', [AdminAttendanceController::class, 'storeEmployees'])
                ->name('dashboard.admin.attendance.employees.store');

            Route::get('/admin/timetables', [AdminTimetableController::class, 'index'])
                ->name('dashboard.admin.timetable.index');
            Route::post('/admin/timetables', [AdminTimetableController::class, 'store'])
                ->name('dashboard.admin.timetable.store');
            Route::post('/admin/timetables/availability', [AdminTimetableController::class, 'storeAvailability'])
                ->name('dashboard.admin.timetable.availability.store');
            Route::post('/admin/timetables/{timetable}/slots', [AdminTimetableController::class, 'storeSlot'])
                ->name('dashboard.admin.timetable.slots.store');
            Route::delete('/admin/timetables/{timetable}/slots/{slot}', [AdminTimetableController::class, 'destroySlot'])
                ->name('dashboard.admin.timetable.slots.destroy');
            Route::put('/admin/timetables/{timetable}/activate', [AdminTimetableController::class, 'activate'])
                ->name('dashboard.admin.timetable.activate');
            Route::put('/admin/timetable-change-requests/{changeRequest}', [AdminTimetableController::class, 'reviewChangeRequest'])
                ->name('dashboard.admin.timetable.change-requests.review');

            Route::get('/admin/exams', [AdminExamController::class, 'index'])
                ->name('dashboard.admin.exams.index');
            Route::post('/admin/exams', [AdminExamController::class, 'store'])
                ->name('dashboard.admin.exams.store');
            Route::post('/admin/exams/{exam}/questions', [AdminExamController::class, 'storeQuestion'])
                ->name('dashboard.admin.exams.questions.store');
            Route::post('/admin/exams/{exam}/results', [AdminExamController::class, 'storeResults'])
                ->name('dashboard.admin.exams.results.store');
            Route::put('/admin/exams/{exam}/publish', [AdminExamController::class, 'publish'])
                ->name('dashboard.admin.exams.publish');
            Route::post('/admin/exams/grade-scales', [AdminExamController::class, 'storeGradeScale'])
                ->name('dashboard.admin.exams.grade-scales.store');
            Route::post('/admin/exams/term-results', [AdminExamController::class, 'computeTermResults'])
                ->name('dashboard.admin.exams.term-results.compute');

            Route::get('/admin/lifecycle', [AdminStudentLifecycleController::class, 'index'])
                ->name('dashboard.admin.lifecycle.index');
            Route::post('/admin/lifecycle/promotions', [AdminStudentLifecycleController::class, 'storePromotion'])
                ->name('dashboard.admin.lifecycle.promotions.store');
            Route::put('/admin/lifecycle/promotions/{promotion}', [AdminStudentLifecycleController::class, 'reviewPromotion'])
                ->name('dashboard.admin.lifecycle.promotions.review');
            Route::put('/admin/lifecycle/transfers/{transfer}', [AdminStudentLifecycleController::class, 'reviewTransfer'])
                ->name('dashboard.admin.lifecycle.transfers.review');

            Route::get('/admin/announcements', [AdminAnnouncementController::class, 'index'])
                ->name('dashboard.admin.announcements.index');
            Route::post('/admin/announcements', [AdminAnnouncementController::class, 'store'])
                ->name('dashboard.admin.announcements.store');
            Route::put('/admin/announcements/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])
                ->name('dashboard.admin.announcements.publish');

            Route::get('/admin/security', [AdminSecurityController::class, 'index'])
                ->name('dashboard.admin.security.index');
            Route::put('/admin/security/users/{user}', [AdminSecurityController::class, 'updateUser'])
                ->name('dashboard.admin.security.users.update');
        });

        Route::get('/teacher/attendance', [AdminAttendanceController::class, 'index'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.attendance');
        Route::post('/attendance/students', [AdminAttendanceController::class, 'storeStudents'])
            ->name('dashboard.attendance.students.store');
        Route::get('/teacher/exams', [AdminExamController::class, 'index'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.exams');
        Route::post('/teacher/exams', [AdminExamController::class, 'store'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.exams.store');
        Route::post('/teacher/exams/{exam}/questions', [AdminExamController::class, 'storeQuestion'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.exams.questions.store');
        Route::post('/teacher/exams/{exam}/results', [AdminExamController::class, 'storeResults'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.exams.results.store');
        Route::put('/teacher/timetables/{timetable}/change-requests', [AdminTimetableController::class, 'requestChange'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher.timetable.change-requests.store');

        Route::get('/timetables/mine', [AdminTimetableController::class, 'mine'])
            ->name('dashboard.timetable.mine');
        Route::get('/exams/mine', [AdminExamController::class, 'mine'])
            ->name('dashboard.exams.mine');
        Route::get('/attendance/mine', [AdminAttendanceController::class, 'mine'])
            ->name('dashboard.attendance.mine');
        Route::post('/student/transfer-requests', [AdminStudentLifecycleController::class, 'storeTransferRequest'])
            ->name('student.transfer-requests.store');
        Route::get('/announcements', [AdminAnnouncementController::class, 'mine'])
            ->name('announcements.mine');
        Route::put('/notifications/{notification}/read', [AdminAnnouncementController::class, 'markRead'])
            ->name('notifications.read');
        Route::get('/notifications/preferences', [AdminAnnouncementController::class, 'preferences'])
            ->name('notifications.preferences');
        Route::put('/notifications/preferences', [AdminAnnouncementController::class, 'updatePreferences'])
            ->name('notifications.preferences.update');
        Route::get('/documents', [AdminDocumentController::class, 'index'])
            ->name('dashboard.documents.index');
        Route::post('/documents', [AdminDocumentController::class, 'store'])
            ->name('dashboard.documents.store');
        Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])
            ->name('dashboard.documents.download');

        Route::middleware('ensure.role:admin')->group(function () {
            Route::post('/admin/documents/categories', [AdminDocumentController::class, 'storeCategory'])
                ->name('dashboard.admin.documents.categories.store');
            Route::post('/admin/documents/{document}/shares', [AdminDocumentController::class, 'share'])
                ->name('dashboard.admin.documents.share');
            Route::put('/admin/documents/{document}/archive', [AdminDocumentController::class, 'archive'])
                ->name('dashboard.admin.documents.archive');
            Route::put('/admin/student-documents/{studentDocument}/verify', [AdminDocumentController::class, 'verifyStudentDocument'])
                ->name('dashboard.admin.documents.student-documents.verify');
        });

        Route::get('/teacher', [TeacherDashboardController::class, 'index'])
            ->middleware('ensure.role:teacher')
            ->name('dashboard.teacher');

        Route::get('/student', [StudentDashboardController::class, 'index'])
            ->middleware('ensure.role:student')
            ->name('dashboard.student');

        Route::get('/guardian', [GuardianDashboardController::class, 'index'])
            ->middleware('ensure.role:guardian')
            ->name('dashboard.guardian');
    });
});
