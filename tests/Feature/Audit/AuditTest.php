<?php

declare(strict_types=1);

use App\Modules\Audit\Actions\RecordAudit;

it('shows the newest entries first and only to who may see them', function (): void {
    $admin = admin();
    $this->travel(-1)->days();
    app(RecordAudit::class)->handle('old.action', $admin);
    $this->travelBack();
    app(RecordAudit::class)->handle('new.action', $admin);

    $this->actingAs($admin)->get(route('audit-log.index'))
        ->assertInertia(fn ($page) => $page->where('table.rows.0.action', 'new.action'));
    $this->get(route('audit-log.index', ['filters' => ['from' => now()->toDateString()]]))
        ->assertInertia(fn ($page) => $page->where('table.meta.total', 1));

    $this->actingAs(member())->get(route('audit-log.index'))->assertForbidden();
});

it('cannot be altered', function (): void {
    $entry = app(RecordAudit::class)->handle('some.action', admin());

    expect(fn () => $entry->update(['action' => 'other']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);
});
