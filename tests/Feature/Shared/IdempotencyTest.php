<?php

declare(strict_types=1);

use App\Models\User;
use App\Shared\Idempotency\ProcessedRequest;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;

const PAYLOAD = ['name' => 'Persona Inventada', 'email' => 'una@example.com', 'role' => 'member'];

beforeEach(function (): void {
    $this->key = (string) Str::uuid();
    $this->actingAs(admin());
    $this->send = fn (array $data = PAYLOAD) => $this
        ->post(route('users.store'), $data, ['Idempotency-Key' => $this->key]);
    $this->sync = fn (array $data = PAYLOAD) => $this
        ->postJson(route('users.store'), $data, ['Idempotency-Key' => $this->key, 'X-Offline-Sync' => '1']);
    $this->created = fn (): int => User::query()->where('email', 'like', '%@example.com')->where('name', PAYLOAD['name'])->count();
});

it('runs a retried submission only once', function (): void {
    ($this->send)()->assertRedirect()->assertSessionHasNoErrors();
    ($this->send)()->assertRedirect()->assertSessionHasNoErrors();
    ($this->sync)()->assertNoContent();

    expect(($this->created)())->toBe(1);
});

it('leaves the key free after a validation error', function (): void {
    ($this->send)([...PAYLOAD, 'email' => 'no'])->assertSessionHasErrors('email');
    expect(ProcessedRequest::query()->count())->toBe(0);

    ($this->send)()->assertSessionHasNoErrors();
    expect(($this->created)())->toBe(1);
});

it('does not pretend to save other content under the same key', function (): void {
    ($this->send)();
    ($this->sync)([...PAYLOAD, 'email' => 'otra@example.com'])->assertStatus(409);
});

it('answers the offline queue with a status and not with a page', function (): void {
    ($this->sync)()->assertNoContent();

    $this->key = (string) Str::uuid();
    ($this->sync)([])->assertStatus(422)->assertJsonValidationErrors('name');

    auth()->logout();
    ($this->sync)()->assertUnauthorized();
});

it('undoes everything when the submission fails halfway', function (): void {
    Exceptions::fake();
    User::created(fn () => throw new RuntimeException('Halfway'));

    ($this->sync)()->assertServerError();

    expect(($this->created)())->toBe(0)->and(ProcessedRequest::query()->count())->toBe(0);
});

it('rejects a malformed key', function (): void {
    $this->key = 'x';
    ($this->sync)()->assertStatus(400);
});
