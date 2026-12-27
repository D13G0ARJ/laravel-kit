<?php

declare(strict_types=1);

namespace App\Modules\Audit\Policies;

use App\Models\User;
use App\Modules\Audit\Enums\AuditPermission;

final class AuditEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(AuditPermission::View->value);
    }
}
