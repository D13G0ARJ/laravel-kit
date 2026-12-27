<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\RecordAudit;
use Illuminate\Support\Facades\DB;

/**
 * Users are never deleted: their history must keep pointing to someone.
 */
final readonly class SetUserActive
{
    public function __construct(
        private RecordAudit $audit,
        private GuardLastAdmin $guard,
    ) {}

    public function handle(User $user, bool $active): void
    {
        if ($user->isActive() === $active) {
            return;
        }

        DB::transaction(function () use ($user, $active): void {
            if (! $active) {
                $this->guard->handle($user, 'status');
            }

            $user->forceFill(['deactivated_at' => $active ? null : now()])->save();

            $this->audit->handle($active ? 'user.activated' : 'user.deactivated', $user);
        });
    }
}
