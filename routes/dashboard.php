<?php

use App\Http\Controllers\Dashboard\AdminAttendanceController;
use App\Http\Controllers\Dashboard\AdminDocumentController;
use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web,admin', 'ensure.active'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if ($user instanceof Admin || $user->isAdmin()) {
            return redirect()->route('dashboard.admin');
        }

        if ($user->isTeacher()) {
            return redirect()->route('dashboard.teacher');
        }

        if ($user->isStudent()) {
            return redirect()->route('dashboard.student');
        }

        if ($user->isGuardian()) {
            return redirect()->route('dashboard.guardian');
        }

        Auth::guard($user instanceof Admin ? 'admin' : 'web')->logout();

        return redirect()->route('login');
    })->name('dashboard');
});

Route::prefix('dashboard')->middleware(['auth:web', 'ensure.active', 'ensure.2fa'])->group(function () {
    require __DIR__.'/teacher.php';
    require __DIR__.'/student.php';
    require __DIR__.'/guardian.php';
    require __DIR__.'/portal.php';
});

Route::prefix('dashboard')->middleware(['auth:admin', 'ensure.active', 'ensure.2fa'])->group(function () {
    require __DIR__.'/admin.php';
});

Route::prefix('dashboard')->middleware(['auth:web,admin', 'ensure.active', 'ensure.2fa'])->group(function () {
    Route::post('/attendance/students', [AdminAttendanceController::class, 'storeStudents'])
        ->middleware('can:attendance.students.record')
        ->name('dashboard.attendance.students.store');

    Route::get('/documents', [AdminDocumentController::class, 'index'])
        ->middleware('can:documents.view')
        ->name('dashboard.documents.index');
    Route::post('/documents', [AdminDocumentController::class, 'store'])
        ->middleware('can:documents.upload')
        ->name('dashboard.documents.store');
    Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])
        ->middleware('can:documents.view')
        ->name('dashboard.documents.download');
});
