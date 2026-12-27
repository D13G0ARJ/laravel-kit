<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Writes to the database the permissions declared in code. Code is the source
 * of truth, so it is safe to run on every deploy.
 */
final readonly class SyncPermissions
{
    public function __construct(
        private ModuleRegistry $modules,
        private PermissionRegistrar $registrar,
    ) {}

    public function handle(): int
    {
        $definitions = $this->modules->permissions();

        $this->registrar->forgetCachedPermissions();

        DB::transaction(function () use ($definitions): void {
            foreach ($definitions as $definition) {
                Permission::findOrCreate($definition->name);
            }

            $this->registrar->forgetCachedPermissions();

            foreach (Role::cases() as $role) {
                RoleModel::findOrCreate($role->value)
                    ->syncPermissions($this->namesFor($role, $definitions));
            }
        });

        $this->registrar->forgetCachedPermissions();

        return count($definitions);
    }

    /**
     * @param  list<PermissionDefinition>  $definitions
     * @return list<string>
     */
    private function namesFor(Role $role, array $definitions): array
    {
        $granted = array_filter(
            $definitions,
            fn (PermissionDefinition $definition): bool => $role === Role::Admin
                || in_array($role, $definition->roles, true),
        );

        return array_values(array_map(
            fn (PermissionDefinition $definition): string => $definition->name,
            $granted,
        ));
    }
}
