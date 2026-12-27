<?php

declare(strict_types=1);

namespace App\Modules\Users\Data;

use App\Shared\Modules\Role;

final readonly class UserData
{
    public function __construct(
        public string $name,
        public string $email,
        public Role $role,
    ) {}
}
