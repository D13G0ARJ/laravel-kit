<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Requests;

use App\Models\User;
use App\Modules\Users\Data\UserData;
use App\Shared\Modules\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            ? $this->user()?->can('update', $target) === true
            : $this->user()?->can('create', User::class) === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($this->route('user')),
            ],
            'role' => ['required', Rule::in(array_column($this->assignableRoles(), 'value'))],
        ];
    }

    public function toData(): UserData
    {
        return new UserData(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
            role: Role::from($this->string('role')->toString()),
        );
    }

    /**
     * Only an administrator can make another one.
     *
     * @return list<Role>
     */
    private function assignableRoles(): array
    {
        return $this->user()?->isAdmin() === true ? Role::cases() : [Role::Member];
    }
}
