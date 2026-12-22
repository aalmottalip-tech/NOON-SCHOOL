<?php

use App\Http\Controllers\Dashboard\AdminStudentLifecycleController;
use App\Http\Controllers\Dashboard\StudentDashboardController;
use Illuminate\Support\Facades\Route;

Route::post('/student/transfer-requests', [AdminStudentLifecycleController::class, 'storeTransferRequest'])
    ->middleware(['ensure.role:student,guardian', 'can:promotion.request'])
    ->name('student.transfer-requests.store');

Route::get('/student', [StudentDashboardController::class, 'index'])
    ->middleware('ensure.role:student')
    ->name('dashboard.student');
