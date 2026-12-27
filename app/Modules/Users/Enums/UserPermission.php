<?php

declare(strict_types=1);

namespace App\Modules\Users\Enums;

enum UserPermission: string
{
    case View = 'users.view';
    case Create = 'users.create';
    case Update = 'users.update';
    case Deactivate = 'users.deactivate';
}
