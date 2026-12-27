<?php

declare(strict_types=1);

namespace App\Modules\Audit;

use App\Modules\Audit\Enums\AuditPermission;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Audit\Policies\AuditEntryPolicy;
use App\Shared\Modules\ModuleServiceProvider;
use App\Shared\Modules\NavigationItem;
use App\Shared\Modules\PermissionDefinition;

final class AuditServiceProvider extends ModuleServiceProvider
{
    public function permissions(): array
    {
        return [new PermissionDefinition(AuditPermission::View->value)];
    }

    public function navigation(): array
    {
        return [new NavigationItem('Auditoría', 'audit-log.index', AuditPermission::View->value, 'history')];
    }

    protected function policies(): array
    {
        return [AuditEntry::class => AuditEntryPolicy::class];
    }
}
