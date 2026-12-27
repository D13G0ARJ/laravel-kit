<?php

declare(strict_types=1);

namespace App\Modules\Users\Policies;

use App\Models\User;
use App\Modules\Users\Enums\UserPermission;

final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(UserPermission::View->value);
    }

    public function create(User $user): bool
    {
        return $user->can(UserPermission::Create->value);
    }

    public function update(User $user, User $target): bool
    {
        return $user->can(UserPermission::Update->value) && $this->outranks($user, $target);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->can(UserPermission::Deactivate->value)
            && $this->outranks($user, $target)
            && ! $user->is($target);
    }

    /**
     * Changing an administrator's email would be enough to take over the account.
     */
    private function outranks(User $user, User $target): bool
    {
        return $user->isAdmin() || ! $target->isAdmin();
    }
}
