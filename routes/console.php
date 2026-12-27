<?php

declare(strict_types=1);

use App\Shared\Idempotency\ProcessedRequest;
use App\Shared\Modules\SyncPermissions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('permissions:sync', function (SyncPermissions $sync): void {
    $this->info($sync->handle().' permissions synchronized.');
})->purpose('Write to the database the permissions declared by the modules');

Schedule::command('model:prune', ['--model' => [ProcessedRequest::class]])->daily();
