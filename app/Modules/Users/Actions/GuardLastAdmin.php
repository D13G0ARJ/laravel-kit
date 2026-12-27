<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Models\User;
use App\Shared\Modules\Role;
use Illuminate\Validation\ValidationException;

/**
 * A system without an active administrator cannot be recovered from the UI.
 */
final readonly class GuardLastAdmin
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, string $field): void
    {
        if (! $user->isAdmin() || ! $user->isActive()) {
            return;
        }

        // Locked so two administrators cannot remove each other at once.
        $admins = User::query()
            ->role(Role::Admin->value)
            ->whereNull('deactivated_at')
            ->lockForUpdate()
            ->pluck('users.id');

        if ($admins->count() <= 1) {
            throw ValidationException::withMessages([
                $field => 'Debe quedar al menos un administrador activo.',
            ]);
        }
    }
}
