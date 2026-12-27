<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Shared\Modules\SyncPermissions;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(SyncPermissions $permissions): void
    {
        $permissions->handle();

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
