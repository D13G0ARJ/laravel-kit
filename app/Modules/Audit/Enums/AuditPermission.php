<?php

declare(strict_types=1);

namespace App\Modules\Audit\Enums;

enum AuditPermission: string
{
    case View = 'audit.view';
}
