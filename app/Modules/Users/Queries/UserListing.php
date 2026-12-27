<?php

declare(strict_types=1);

namespace App\Modules\Users\Queries;

use App\Models\User;
use App\Shared\Listing\ListingQuery;
use App\Shared\Modules\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ListingQuery<User>
 */
final class UserListing extends ListingQuery
{
    protected function query(): Builder
    {
        return User::query()->with('roles');
    }

    protected function searchable(): array
    {
        return ['users.name', 'users.email'];
    }

    protected function sortable(): array
    {
        return ['name', 'email', 'created_at'];
    }

    protected function filters(): array
    {
        return [
            'role' => fn (Builder $query, string $role) => $query->whereHas(
                'roles',
                fn (Builder $roles) => $roles->where('name', $role),
            ),
            'status' => fn (Builder $query, string $status) => $status === 'active'
                ? $query->whereNull('deactivated_at')
                : $query->whereNotNull('deactivated_at'),
        ];
    }

    protected function row(Model $model): array
    {
        $role = Role::tryFrom((string) $model->getRoleNames()->first());

        return [
            'id' => $model->id,
            'name' => $model->name,
            'email' => $model->email,
            'role' => $role?->value,
            'role_label' => $role?->label(),
            'active' => $model->isActive(),
            'created_at' => $model->created_at?->toIso8601String(),
        ];
    }
}
