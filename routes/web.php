<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() || Auth::guard('admin')->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

require __DIR__.'/auth.php';
require __DIR__.'/dashboard.php';
