<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Shared\Modules\Role;
use Illuminate\Database\Seeder;

/**
 * Invented people only. Never load real data here, not even your own.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()
            ->create(['name' => 'Admin Demo', 'email' => 'admin@example.com'])
            ->assignRole(Role::Admin->value);

        User::factory(60)
            ->create()
            ->each(fn (User $user) => $user->assignRole(Role::Member->value));
    }
}
