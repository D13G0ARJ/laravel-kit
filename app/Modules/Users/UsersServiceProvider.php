<?php

declare(strict_types=1);

namespace App\Modules\Users;

use App\Models\User;
use App\Modules\Users\Enums\UserPermission;
use App\Modules\Users\Policies\UserPolicy;
use App\Shared\Modules\ModuleServiceProvider;
use App\Shared\Modules\NavigationItem;
use App\Shared\Modules\PermissionDefinition;

final class UsersServiceProvider extends ModuleServiceProvider
{
    public function permissions(): array
    {
        return array_map(
            fn (UserPermission $permission): PermissionDefinition => new PermissionDefinition($permission->value),
            UserPermission::cases(),
        );
    }

    public function navigation(): array
    {
        return [new NavigationItem('Usuarios', 'users.index', UserPermission::View->value, 'users')];
    }

    protected function policies(): array
    {
        return [User::class => UserPolicy::class];
    }
}
