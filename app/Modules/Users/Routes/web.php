<?php

declare(strict_types=1);

use App\Modules\Users\Http\Controllers\UserController;
use App\Modules\Users\Http\Controllers\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
Route::post('users/{user}/status', [UserStatusController::class, 'store'])->name('users.activate');
Route::delete('users/{user}/status', [UserStatusController::class, 'destroy'])->name('users.deactivate');
