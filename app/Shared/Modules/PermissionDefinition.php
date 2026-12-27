<?php

declare(strict_types=1);

namespace App\Shared\Modules;

final readonly class PermissionDefinition
{
    /**
     * @param  list<Role>  $roles  Admin always has every permission and need not be listed.
     */
    public function __construct(
        public string $name,
        public array $roles = [],
    ) {}
}
