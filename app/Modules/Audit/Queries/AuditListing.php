<?php

declare(strict_types=1);

namespace App\Modules\Audit\Queries;

use App\Modules\Audit\Models\AuditEntry;
use App\Shared\Listing\ListingQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ListingQuery<AuditEntry>
 */
final class AuditListing extends ListingQuery
{
    protected function query(): Builder
    {
        return AuditEntry::query()->with('user');
    }

    protected function searchable(): array
    {
        return ['audit_entries.action'];
    }

    protected function sortable(): array
    {
        return ['created_at', 'action'];
    }

    protected function defaultDescending(): bool
    {
        return true;
    }

    protected function filters(): array
    {
        return $this->dateRange();
    }

    protected function row(Model $model): array
    {
        return [
            'id' => $model->id,
            'action' => $model->action,
            'author' => $model->user?->name,
            'subject' => class_basename($model->subject_type).' #'.$model->subject_id,
            'created_at' => $model->created_at?->toIso8601String(),
        ];
    }
}
