<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Users\Enums\UserPermission;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

const NEW_USER = ['name' => 'Persona Inventada', 'email' => 'inventada@example.com', 'role' => 'member'];

it('creates the user, sends the link to choose a password and audits it', function (): void {
    Notification::fake();

    $this->actingAs($admin = admin())->post(route('users.store'), NEW_USER)->assertSessionHasNoErrors();

    $user = User::query()->where('email', NEW_USER['email'])->firstOrFail();

    expect($user->hasRole('member'))->toBeTrue()
        ->and(AuditEntry::query()->sole())
        ->action->toBe('user.created')
        ->user_id->toBe($admin->id);
    Notification::assertSentTo($user, ResetPassword::class);
});

it('filters by role and status', function (): void {
    $admin = admin();
    member()->forceFill(['deactivated_at' => now()])->save();
    member();

    $this->actingAs($admin);
    $total = fn (array $filters, int $expected) => $this
        ->get(route('users.index', ['filters' => $filters]))
        ->assertInertia(fn ($page) => $page->where('table.meta.total', $expected));

    $total(['role' => 'member'], 2);
    $total(['role' => 'member', 'status' => 'inactive'], 1);
    $total([], 3);
});

it('forbids everything to a member', function (): void {
    $target = member();

    $this->actingAs(member());
    $this->get(route('users.index'))->assertForbidden();
    $this->post(route('users.store'), NEW_USER)->assertForbidden();
    $this->put(route('users.update', $target), NEW_USER)->assertForbidden();
    $this->delete(route('users.deactivate', $target))->assertForbidden();
});

it('does not let a manager become or touch an administrator', function (): void {
    $manager = member()->givePermissionTo(array_column(UserPermission::cases(), 'value'));
    $admin = admin();

    $this->actingAs($manager);
    $this->post(route('users.store'), [...NEW_USER, 'role' => 'admin'])->assertSessionHasErrors('role');
    $this->put(route('users.update', $admin), NEW_USER)->assertForbidden();
    $this->delete(route('users.deactivate', $admin))->assertForbidden();
});

it('keeps at least one active administrator', function (): void {
    $admin = admin();

    $this->actingAs($admin)
        ->put(route('users.update', $admin), ['name' => 'A', 'email' => $admin->email, 'role' => 'member'])
        ->assertSessionHasErrors('role');

    expect($admin->refresh()->isAdmin())->toBeTrue();
});

it('closes the session of a user who is deactivated', function (): void {
    $user = member();

    $this->actingAs(admin())->delete(route('users.deactivate', $user))->assertRedirect();

    $this->actingAs($user->refresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});
