<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\RecordAudit;
use App\Modules\Users\Data\UserData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Nobody types someone else's password: the account is created with a random
 * one and its owner receives the link to choose it.
 */
final readonly class CreateUser
{
    public function __construct(private RecordAudit $audit) {}

    public function handle(UserData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data->name,
                'email' => $data->email,
                'password' => Str::password(40),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($data->role->value);

            $this->audit->handle('user.created', $user, ['role' => $data->role->value]);

            DB::afterCommit(fn () => Password::sendResetLink(['email' => $user->email]));

            return $user;
        });
    }
}
