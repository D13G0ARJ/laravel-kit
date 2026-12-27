<?php

declare(strict_types=1);

use App\Models\User;
use App\Shared\Modules\Role;
use App\Shared\Modules\SyncPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(fn () => app(SyncPermissions::class)->handle())
    ->in('Feature/Users', 'Feature/Audit', 'Feature/Shared', 'Browser', ...moduleTests());

/**
 * The folders of generated modules, so make:module needs no edits here.
 *
 * @return list<string>
 */
function moduleTests(): array
{
    $folders = array_map('basename', glob(__DIR__.'/Feature/*', GLOB_ONLYDIR) ?: []);

    return array_values(array_map(
        fn (string $folder): string => "Feature/{$folder}",
        // The starter kit's own tests are PHPUnit classes.
        array_diff($folders, ['Auth', 'Settings', 'Users', 'Audit', 'Shared']),
    ));
}

function admin(): User
{
    return User::factory()->create()->assignRole(Role::Admin->value);
}

function member(): User
{
    return User::factory()->create()->assignRole(Role::Member->value);
}
