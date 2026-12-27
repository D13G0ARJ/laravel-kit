<?php

declare(strict_types=1);

use App\Models\User;

/**
 * What people actually do to a form: click outside, change screen, reload,
 * lose the connection. None of it may lose what they typed.
 */
const NAME = '[role="dialog"] input >> nth=0';
const EMAIL = '[role="dialog"] input >> nth=1';
const TYPED = 'Persona Inventada';

beforeEach(function (): void {
    // These tests need the real frontend: run «npm run build» first.
    $this->withVite();
    $this->actingAs(admin());
    $this->openForm = fn () => visit('/users')
        ->click('Nuevo usuario')
        ->assertSee('Recibirá un correo');
});

/** A click on the dark area around the modal. */
function clickOutside(mixed $page): mixed
{
    $page->page()->locator('[data-slot="dialog-overlay"]')->click(['position' => ['x' => 5, 'y' => 5]]);

    return $page;
}

it('closes without asking when nothing was typed', function (): void {
    clickOutside(($this->openForm)())
        ->assertDontSee('Recibirá un correo')
        ->assertDontSee('Tienes cambios sin guardar');
});

it('asks on a click outside and keeps the text when the user stays', function (): void {
    clickOutside(($this->openForm)()->fill(NAME, TYPED))
        ->assertSee('Tienes cambios sin guardar')
        ->click('Seguir editando')
        ->assertDontSee('Tienes cambios sin guardar')
        ->assertValue(NAME, TYPED);
});

it('throws the text away only when told to', function (): void {
    clickOutside(($this->openForm)()->fill(NAME, TYPED))
        ->click('Descartar')
        ->assertDontSee('Recibirá un correo')
        ->click('Nuevo usuario')
        ->assertValue(NAME, '');
});

it('saves from the question', function (): void {
    clickOutside(($this->openForm)()->fill(NAME, TYPED)->fill(EMAIL, 'inventada@example.com'))
        ->click('[role="alertdialog"] >> text="Guardar"')
        ->assertSee('Usuario creado');

    expect(User::query()->where('name', TYPED)->count())->toBe(1);
});

it('stays on the form when saving from the question fails', function (): void {
    clickOutside(($this->openForm)()->fill(NAME, TYPED))
        ->click('[role="alertdialog"] >> text="Guardar"')
        ->assertDontSee('Tienes cambios sin guardar')
        ->assertValue(NAME, TYPED)
        ->assertPresent('[aria-invalid="true"]');
});

it('asks before going to another module', function (): void {
    $page = ($this->openForm)()->fill(NAME, TYPED);
    $page->script("document.querySelector('a[href=\"/audit-log\"]').click()");

    $page->assertSee('Tienes cambios sin guardar')
        ->assertPathIs('/users')
        ->click('Descartar')
        ->assertPathIs('/audit-log');
});

it('recovers the draft after a reload', function (): void {
    ($this->openForm)()->fill(NAME, TYPED)
        ->assertSee('Borrador guardado')
        ->refresh()
        ->click('Nuevo usuario')
        ->assertSee('Recuperamos tu borrador')
        ->assertValue(NAME, TYPED)
        ->click('Empezar de cero')
        ->assertValue(NAME, '');
});

it('sends the record once when the connection returns', function (): void {
    $page = ($this->openForm)()->fill(NAME, TYPED)->fill(EMAIL, 'inventada@example.com');
    $page->script("Object.defineProperty(navigator, 'onLine', { value: false, configurable: true }); window.dispatchEvent(new Event('offline'))");

    $page->click('[role="dialog"] >> text="Guardar"')
        ->assertSee('Sin conexión')
        ->assertSee('1 por enviar');
    expect(User::query()->where('name', TYPED)->exists())->toBeFalse();

    $page->script("Object.defineProperty(navigator, 'onLine', { value: true, configurable: true }); window.dispatchEvent(new Event('online')); window.dispatchEvent(new Event('online'))");

    $page->assertSee('Se envió 1 registro pendiente')->assertSee(TYPED)->assertDontSee('por enviar');
    expect(User::query()->where('name', TYPED)->count())->toBe(1);
});
