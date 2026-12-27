<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\RecordAudit;
use App\Modules\Users\Data\UserData;
use App\Shared\Modules\Role;
use Illuminate\Support\Facades\DB;

final readonly class UpdateUser
{
    public function __construct(
        private RecordAudit $audit,
        private GuardLastAdmin $guard,
    ) {}

    public function handle(User $user, UserData $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            if ($data->role !== Role::Admin) {
                $this->guard->handle($user, 'role');
            }

            $user->fill(['name' => $data->name, 'email' => $data->email])->save();
            $changed = array_keys($user->getChanges());
            $user->syncRoles([$data->role->value]);

            $this->audit->handle('user.updated', $user, [
                'fields' => array_values(array_diff($changed, ['updated_at'])),
                'role' => $data->role->value,
            ]);

            return $user;
        });
    }
}
