<?php

declare(strict_types=1);

use App\Modules\Audit\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
