<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use App\Models\User;

final class ModuleRegistry
{
    /** @var array<class-string<ModuleServiceProvider>, ModuleServiceProvider> */
    private array $modules = [];

    public function add(ModuleServiceProvider $module): void
    {
        $this->modules[$module::class] = $module;
    }

    /**
     * @return list<PermissionDefinition>
     */
    public function permissions(): array
    {
        return array_merge(...array_values(array_map(
            fn (ModuleServiceProvider $module): array => $module->permissions(),
            $this->modules,
        )));
    }

    /**
     * Menu entries the user is allowed to open.
     *
     * @return list<array{title: string, href: string, icon: string}>
     */
    public function navigationFor(User $user): array
    {
        $items = [];

        foreach ($this->modules as $module) {
            foreach ($module->navigation() as $item) {
                if ($user->can($item->permission)) {
                    $items[] = [
                        'title' => $item->title,
                        'href' => route($item->route, absolute: false),
                        'icon' => $item->icon,
                    ];
                }
            }
        }

        return $items;
    }
}
