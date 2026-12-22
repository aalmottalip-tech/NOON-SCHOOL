<?php

use App\Http\Controllers\Dashboard\AdminAttendanceController;
use App\Http\Controllers\Dashboard\AdminExamController;
use App\Http\Controllers\Dashboard\AdminTimetableController;
use App\Http\Controllers\Dashboard\TeacherDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('ensure.role:teacher')->group(function () {
    Route::get('/teacher/attendance', [AdminAttendanceController::class, 'index'])
        ->middleware('can:attendance.students.view')
        ->name('dashboard.teacher.attendance');
    Route::get('/teacher/exams', [AdminExamController::class, 'index'])
        ->middleware('can:exams.view')
        ->name('dashboard.teacher.exams');
    Route::post('/teacher/exams', [AdminExamController::class, 'store'])
        ->middleware('can:exams.manage')
        ->name('dashboard.teacher.exams.store');
    Route::put('/teacher/exams/{exam}', [AdminExamController::class, 'update'])
        ->middleware('can:exams.manage')
        ->name('dashboard.teacher.exams.update');
    Route::delete('/teacher/exams/{exam}', [AdminExamController::class, 'destroy'])
        ->middleware('can:exams.manage')
        ->name('dashboard.teacher.exams.destroy');
    Route::post('/teacher/exams/{exam}/questions', [AdminExamController::class, 'storeQuestion'])
        ->middleware('can:exams.manage')
        ->name('dashboard.teacher.exams.questions.store');
    Route::post('/teacher/exams/{exam}/results', [AdminExamController::class, 'storeResults'])
        ->middleware('can:exams.grade')
        ->name('dashboard.teacher.exams.results.store');
    Route::put('/teacher/timetables/{timetable}/change-requests', [AdminTimetableController::class, 'requestChange'])
        ->middleware('can:timetable.propose_change')
        ->name('dashboard.teacher.timetable.change-requests.store');

    Route::get('/teacher', [TeacherDashboardController::class, 'index'])
        ->name('dashboard.teacher');
});
