<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Users\Actions\CreateUser;
use App\Modules\Users\Actions\UpdateUser;
use App\Modules\Users\Http\Requests\SaveUserRequest;
use App\Modules\Users\Queries\UserListing;
use App\Shared\Listing\ListParams;
use App\Shared\Modules\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(Request $request, UserListing $listing): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('users/Index', [
            'table' => $listing->present(ListParams::fromRequest($request)),
            'roles' => array_map(
                fn (Role $role): array => ['value' => $role->value, 'label' => $role->label()],
                Role::cases(),
            ),
        ]);
    }

    public function store(SaveUserRequest $request, CreateUser $create): RedirectResponse
    {
        $create->handle($request->toData());

        return $this->saved('Usuario creado. Le enviamos un correo para elegir su contraseña.');
    }

    public function update(SaveUserRequest $request, User $user, UpdateUser $update): RedirectResponse
    {
        $update->handle($user, $request->toData());

        return $this->saved('Usuario actualizado.');
    }
}
