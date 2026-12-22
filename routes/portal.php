<?php

use App\Http\Controllers\Dashboard\AdminAnnouncementController;
use App\Http\Controllers\Dashboard\AdminAttendanceController;
use App\Http\Controllers\Dashboard\AdminExamController;
use App\Http\Controllers\Dashboard\AdminTimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/timetables/mine', [AdminTimetableController::class, 'mine'])
    ->middleware('can:timetable.view')
    ->name('dashboard.timetable.mine');
Route::get('/exams/mine', [AdminExamController::class, 'mine'])
    ->middleware('can:exams.view')
    ->name('dashboard.exams.mine');
Route::get('/attendance/mine', [AdminAttendanceController::class, 'mine'])
    ->name('dashboard.attendance.mine');
Route::get('/announcements', [AdminAnnouncementController::class, 'mine'])
    ->middleware('can:announcements.view')
    ->name('announcements.mine');
Route::put('/notifications/{notification}/read', [AdminAnnouncementController::class, 'markRead'])
    ->middleware('can:announcements.view')
    ->name('notifications.read');
Route::get('/notifications/preferences', [AdminAnnouncementController::class, 'preferences'])
    ->name('notifications.preferences');
Route::put('/notifications/preferences', [AdminAnnouncementController::class, 'updatePreferences'])
    ->name('notifications.preferences.update');
