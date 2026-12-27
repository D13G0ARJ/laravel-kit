<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->withVite();
    User::factory(30)->create();
    User::factory()->create(['name' => 'Zafiro Inventado']);
    $this->actingAs(admin());
});

it('pages, searches and clears', function (): void {
    visit('/users')
        ->assertSee('Mostrando 1 a 25 de 32')
        ->click('[aria-label="Página siguiente"]')
        ->assertSee('Mostrando 26 a 32 de 32')
        ->fill('[type="search"]', 'Zafiro')
        ->assertSee('Mostrando 1 a 1 de 1')
        ->assertQueryStringHas('search', 'Zafiro')
        ->click('Limpiar filtros')
        ->assertSee('Mostrando 1 a 25 de 32');
});

it('has no script errors on the main screens, on desktop or phone', function (): void {
    foreach (['/dashboard', '/users', '/audit-log', '/settings/profile'] as $path) {
        visit($path)->assertNoJavaScriptErrors();
        visit($path)->on()->mobile()->assertNoJavaScriptErrors();
    }
});
