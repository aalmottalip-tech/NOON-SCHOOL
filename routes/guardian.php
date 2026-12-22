<?php

use App\Http\Controllers\Dashboard\GuardianDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/guardian', [GuardianDashboardController::class, 'index'])
    ->middleware('ensure.role:guardian')
    ->name('dashboard.guardian');
