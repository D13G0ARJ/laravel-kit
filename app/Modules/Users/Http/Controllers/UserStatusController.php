<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Users\Actions\SetUserActive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class UserStatusController extends Controller
{
    public function store(User $user, SetUserActive $setActive): RedirectResponse
    {
        Gate::authorize('deactivate', $user);
        $setActive->handle($user, active: true);

        return $this->saved('Usuario activado.');
    }

    public function destroy(User $user, SetUserActive $setActive): RedirectResponse
    {
        Gate::authorize('deactivate', $user);
        $setActive->handle($user, active: false);

        return $this->saved('Usuario desactivado.');
    }
}
