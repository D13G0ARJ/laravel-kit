<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->actingAs(admin());
    $this->table = fn (array $query): array => $this
        ->get(route('users.index', $query))
        ->assertOk()
        ->inertiaProps('table');
});

it('never returns more than one page, whatever is asked', function (): void {
    User::factory(120)->create();

    expect(($this->table)([])['rows'])->toHaveCount(25)
        ->and(($this->table)(['per_page' => 5000])['rows'])->toHaveCount(100)
        ->and(($this->table)(['per_page' => -3])['rows'])->toHaveCount(1);
});

it('does not repeat or lose rows between pages when values are equal', function (): void {
    User::factory(40)->create(['name' => 'Igual']);

    $ids = collect([1, 2, 3, 4, 5])->flatMap(
        fn (int $page) => array_column(($this->table)(['page' => $page, 'per_page' => 10, 'sort' => 'name'])['rows'], 'id'),
    );

    expect($ids->unique()->count())->toBe(41);
});

it('treats wildcards as text', function (): void {
    User::factory()->create(['name' => '100% real']);
    User::factory()->create(['name' => '100 veces']);

    expect(($this->table)(['search' => '100%'])['meta']['total'])->toBe(1);
});

it('ignores unknown columns and malformed input', function (): void {
    expect(($this->table)(['sort' => 'password'])['state']['sort'])->toBe('name')
        ->and(($this->table)(['filters' => ['password' => 'x']])['meta']['total'])->toBe(1);

    ($this->table)(['sort' => ['x'], 'search' => ['y'], 'filters' => 'z', 'per_page' => 'w']);
});
