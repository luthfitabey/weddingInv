<?php

use App\Http\Controllers\MockupController;
use Illuminate\Support\Facades\Route;

if (app()->environment('local')) {
    Route::get('/', [MockupController::class, 'index'])->name('landing.mockups');
} else {
    Route::get('/', function () {
        return view('welcome');
    });
}
