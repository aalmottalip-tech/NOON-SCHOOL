<?php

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
use Illuminate\Support\Facades\Route;

Route::middleware('ensure.role:admin')->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])
        ->name('dashboard.admin');

    Route::get('/admin/students', [AdminStudentController::class, 'index'])
        ->middleware('can:enrollments.manage')
        ->name('dashboard.admin.students.index');
    Route::get('/admin/students/create', [AdminStudentController::class, 'create'])
        ->middleware('can:enrollments.manage')
        ->name('dashboard.admin.students.create');
    Route::post('/admin/students', [AdminStudentController::class, 'store'])
        ->middleware('can:enrollments.manage')
        ->name('dashboard.admin.students.store');
    Route::get('/admin/students/{student}/edit', [AdminStudentController::class, 'edit'])
        ->middleware('can:enrollments.manage')
        ->name('dashboard.admin.students.edit');
    Route::put('/admin/students/{student}', [AdminStudentController::class, 'update'])
        ->middleware('can:enrollments.manage')
        ->name('dashboard.admin.students.update');

    Route::get('/admin/academic', [AdminAcademicController::class, 'index'])
        ->middleware('can:academic.view')
        ->name('dashboard.admin.academic.index');
    Route::post('/admin/academic/grades', [AdminAcademicController::class, 'storeGrade'])
        ->middleware('can:grades.manage')
        ->name('dashboard.admin.academic.grades.store');
    Route::put('/admin/academic/grades/{grade}', [AdminAcademicController::class, 'updateGrade'])
        ->middleware('can:grades.manage')
        ->name('dashboard.admin.academic.grades.update');
    Route::post('/admin/academic/sections', [AdminAcademicController::class, 'storeSection'])
        ->middleware('can:sections.manage')
        ->name('dashboard.admin.academic.sections.store');
    Route::put('/admin/academic/sections/{section}', [AdminAcademicController::class, 'updateSection'])
        ->middleware('can:sections.manage')
        ->name('dashboard.admin.academic.sections.update');
    Route::post('/admin/academic/subjects', [AdminAcademicController::class, 'storeSubject'])
        ->middleware('can:subjects.manage')
        ->name('dashboard.admin.academic.subjects.store');
    Route::put('/admin/academic/subjects/{subject}', [AdminAcademicController::class, 'updateSubject'])
        ->middleware('can:subjects.manage')
        ->name('dashboard.admin.academic.subjects.update');
    Route::post('/admin/academic/assignments', [AdminAcademicController::class, 'assignSubject'])
        ->middleware('can:subjects.manage')
        ->name('dashboard.admin.academic.assignments.store');

    Route::get('/admin/finance', [AdminFinanceController::class, 'index'])
        ->middleware('can:finance.invoices.view')
        ->name('dashboard.admin.finance.index');
    Route::post('/admin/finance/invoices', [AdminFinanceController::class, 'storeInvoice'])
        ->middleware('can:finance.invoices.manage')
        ->name('dashboard.admin.finance.invoices.store');
    Route::post('/admin/finance/invoices/{invoice}/payments', [AdminFinanceController::class, 'storePayment'])
        ->middleware('can:finance.payments.manage')
        ->name('dashboard.admin.finance.payments.store');

    Route::get('/admin/hr', [AdminHrController::class, 'index'])
        ->middleware('can:hr.employees.view')
        ->name('dashboard.admin.hr.index');
    Route::post('/admin/hr/employees', [AdminHrController::class, 'storeEmployee'])
        ->middleware(['can:hr.employees.manage', 'can:hr.payroll.manage'])
        ->name('dashboard.admin.hr.employees.store');
    Route::put('/admin/hr/employees/{employee}', [AdminHrController::class, 'updateEmployee'])
        ->middleware('can:hr.employees.manage')
        ->name('dashboard.admin.hr.employees.update');
    Route::post('/admin/hr/departments', [AdminHrController::class, 'storeDepartment'])
        ->middleware('can:hr.employees.manage')
        ->name('dashboard.admin.hr.departments.store');
    Route::post('/admin/hr/adjustments', [AdminHrController::class, 'storeAdjustment'])
        ->middleware('can:hr.payroll.manage')
        ->name('dashboard.admin.hr.adjustments.store');
    Route::post('/admin/hr/payrolls', [AdminHrController::class, 'generatePayroll'])
        ->middleware('can:hr.payroll.manage')
        ->name('dashboard.admin.hr.payrolls.store');
    Route::put('/admin/hr/payrolls/{payroll}/status', [AdminHrController::class, 'updatePayrollStatus'])
        ->middleware('can:hr.payroll.manage')
        ->name('dashboard.admin.hr.payrolls.status');

    Route::get('/admin/attendance', [AdminAttendanceController::class, 'index'])
        ->middleware('can:hr.attendance.view')
        ->name('dashboard.admin.attendance.index');
    Route::post('/admin/attendance/employees', [AdminAttendanceController::class, 'storeEmployees'])
        ->middleware('can:hr.attendance.manage')
        ->name('dashboard.admin.attendance.employees.store');

    Route::get('/admin/timetables', [AdminTimetableController::class, 'index'])
        ->middleware('can:timetable.view')
        ->name('dashboard.admin.timetable.index');
    Route::post('/admin/timetables', [AdminTimetableController::class, 'store'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.store');
    Route::post('/admin/timetables/availability', [AdminTimetableController::class, 'storeAvailability'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.availability.store');
    Route::post('/admin/timetables/{timetable}/slots', [AdminTimetableController::class, 'storeSlot'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.slots.store');
    Route::delete('/admin/timetables/{timetable}/slots/{slot}', [AdminTimetableController::class, 'destroySlot'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.slots.destroy');
    Route::put('/admin/timetables/{timetable}/activate', [AdminTimetableController::class, 'activate'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.activate');
    Route::put('/admin/timetable-change-requests/{changeRequest}', [AdminTimetableController::class, 'reviewChangeRequest'])
        ->middleware('can:timetable.manage')
        ->name('dashboard.admin.timetable.change-requests.review');

    Route::get('/admin/exams', [AdminExamController::class, 'index'])
        ->middleware('can:exams.view')
        ->name('dashboard.admin.exams.index');
    Route::post('/admin/exams', [AdminExamController::class, 'store'])
        ->middleware('can:exams.manage')
        ->name('dashboard.admin.exams.store');
    Route::post('/admin/exams/{exam}/questions', [AdminExamController::class, 'storeQuestion'])
        ->middleware('can:exams.manage')
        ->name('dashboard.admin.exams.questions.store');
    Route::post('/admin/exams/{exam}/results', [AdminExamController::class, 'storeResults'])
        ->middleware('can:exams.grade')
        ->name('dashboard.admin.exams.results.store');
    Route::put('/admin/exams/{exam}/publish', [AdminExamController::class, 'publish'])
        ->middleware('can:exams.publish')
        ->name('dashboard.admin.exams.publish');
    Route::post('/admin/exams/grade-scales', [AdminExamController::class, 'storeGradeScale'])
        ->middleware('can:exams.manage')
        ->name('dashboard.admin.exams.grade-scales.store');
    Route::post('/admin/exams/term-results', [AdminExamController::class, 'computeTermResults'])
        ->middleware('can:exams.manage')
        ->name('dashboard.admin.exams.term-results.compute');

    Route::get('/admin/lifecycle', [AdminStudentLifecycleController::class, 'index'])
        ->middleware('can:promotion.manage')
        ->name('dashboard.admin.lifecycle.index');
    Route::post('/admin/lifecycle/promotions', [AdminStudentLifecycleController::class, 'storePromotion'])
        ->middleware('can:promotion.manage')
        ->name('dashboard.admin.lifecycle.promotions.store');
    Route::put('/admin/lifecycle/promotions/{promotion}', [AdminStudentLifecycleController::class, 'reviewPromotion'])
        ->middleware('can:promotion.manage')
        ->name('dashboard.admin.lifecycle.promotions.review');
    Route::put('/admin/lifecycle/transfers/{transfer}', [AdminStudentLifecycleController::class, 'reviewTransfer'])
        ->middleware('can:promotion.manage')
        ->name('dashboard.admin.lifecycle.transfers.review');

    Route::get('/admin/announcements', [AdminAnnouncementController::class, 'index'])
        ->middleware('can:announcements.view')
        ->name('dashboard.admin.announcements.index');
    Route::post('/admin/announcements', [AdminAnnouncementController::class, 'store'])
        ->middleware('can:announcements.publish')
        ->name('dashboard.admin.announcements.store');
    Route::put('/admin/announcements/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])
        ->middleware('can:announcements.publish')
        ->name('dashboard.admin.announcements.publish');

    Route::get('/admin/security', [AdminSecurityController::class, 'index'])
        ->middleware('can:security.view')
        ->name('dashboard.admin.security.index');
    Route::put('/admin/security/users/{user}', [AdminSecurityController::class, 'updateUser'])
        ->middleware('can:security.users.manage')
        ->name('dashboard.admin.security.users.update');
    Route::get('/admin/security/permissions', [AdminSecurityController::class, 'permissions'])
        ->middleware('can:security.permissions.manage')
        ->name('dashboard.admin.security.permissions');
    Route::post('/admin/security/permissions', [AdminSecurityController::class, 'storePermission'])
        ->middleware('can:security.permissions.manage')
        ->name('dashboard.admin.security.permissions.store');
    Route::put('/admin/security/roles/{role}/permissions', [AdminSecurityController::class, 'syncRolePermissions'])
        ->middleware('can:security.permissions.manage')
        ->name('dashboard.admin.security.roles.permissions.update');
    Route::put('/admin/security/users/{user}/permissions', [AdminSecurityController::class, 'syncUserPermissions'])
        ->middleware('can:security.permissions.manage')
        ->name('dashboard.admin.security.users.permissions.update');
    Route::post('/admin/security/admins', [AdminSecurityController::class, 'storeAdmin'])
        ->name('dashboard.admin.security.admins.store');
    Route::put('/admin/security/admins/{admin}', [AdminSecurityController::class, 'updateAdmin'])
        ->name('dashboard.admin.security.admins.update');
    Route::put('/admin/security/admins/{admin}/permissions', [AdminSecurityController::class, 'syncAdminPermissions'])
        ->middleware('can:security.permissions.manage')
        ->name('dashboard.admin.security.admins.permissions.update');

    Route::post('/admin/documents/categories', [AdminDocumentController::class, 'storeCategory'])
        ->middleware('can:documents.upload')
        ->name('dashboard.admin.documents.categories.store');
    Route::post('/admin/documents/{document}/shares', [AdminDocumentController::class, 'share'])
        ->middleware('can:documents.upload')
        ->name('dashboard.admin.documents.share');
    Route::put('/admin/documents/{document}/archive', [AdminDocumentController::class, 'archive'])
        ->middleware('can:documents.upload')
        ->name('dashboard.admin.documents.archive');
    Route::put('/admin/student-documents/{studentDocument}/verify', [AdminDocumentController::class, 'verifyStudentDocument'])
        ->middleware('can:documents.verify')
        ->name('dashboard.admin.documents.student-documents.verify');
});
