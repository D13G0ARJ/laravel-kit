<?php

declare(strict_types=1);

namespace App\Shared\Listing;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Every table in the system extends this class, so none can be shipped
 * without server-side pagination, search, filters and ordering.
 *
 * @template TModel of Model
 */
abstract class ListingQuery
{
    /**
     * @return Builder<TModel>
     */
    abstract protected function query(): Builder;

    /**
     * Columns the search box looks into. Literal because they go into the SQL.
     *
     * @return non-empty-list<literal-string>
     */
    abstract protected function searchable(): array;

    /**
     * Columns the user may order by; the first one is the default.
     *
     * @return non-empty-list<string>
     */
    abstract protected function sortable(): array;

    /**
     * @return array<string, Closure(Builder<TModel>, string): mixed>
     */
    abstract protected function filters(): array;

    /**
     * Ready-made «from» and «to» filters over a date column.
     *
     * @return array<string, Closure(Builder<TModel>, string): mixed>
     */
    protected function dateRange(string $column = 'created_at'): array
    {
        $day = fn (string $value): ?Carbon => Carbon::hasFormat($value, 'Y-m-d')
            ? Carbon::createFromFormat('!Y-m-d', $value)
            : null;

        return [
            'from' => fn (Builder $query, string $value) => $query
                ->when($day($value), fn (Builder $dated, Carbon $from) => $dated->where($column, '>=', $from)),
            'to' => fn (Builder $query, string $value) => $query
                ->when($day($value), fn (Builder $dated, Carbon $to) => $dated->where($column, '<', $to->addDay())),
        ];
    }

    /**
     * One row, with only the fields the table shows.
     *
     * @param  TModel  $model
     * @return array<string, mixed>
     */
    abstract protected function row(Model $model): array;

    protected function defaultDescending(): bool
    {
        return false;
    }

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, int|null>, state: array<string, mixed>}
     */
    public function present(ListParams $params): array
    {
        $query = $this->query();
        $this->applySearch($query, $params->search);
        $filters = $this->applyFilters($query, $params->filters);
        [$sort, $descending] = $this->applyOrder($query, $params);

        $page = $query->paginate($params->perPage);

        return [
            'rows' => array_values(array_map($this->row(...), $page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
            'state' => [
                'search' => $params->search,
                'filters' => (object) $filters,
                'sort' => ($descending ? '-' : '').$sort,
            ],
        ];
    }

    /**
     * @param  Builder<TModel>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        // «%» and «_» typed by the user are text, not wildcards.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $query->where(function (Builder $nested) use ($pattern): void {
            foreach ($this->searchable() as $column) {
                $nested->orWhereRaw("{$column} like ? escape '!'", [$pattern]);
            }
        });
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  array<string, string>  $requested
     * @return array<string, string>
     */
    private function applyFilters(Builder $query, array $requested): array
    {
        $applied = array_intersect_key($requested, $this->filters());

        foreach ($applied as $name => $value) {
            ($this->filters()[$name])($query, $value);
        }

        return $applied;
    }

    /**
     * @param  Builder<TModel>  $query
     * @return array{string, bool}
     */
    private function applyOrder(Builder $query, ListParams $params): array
    {
        $known = $params->sort !== null && in_array($params->sort, $this->sortable(), true);
        $sort = $known ? $params->sort : $this->sortable()[0];
        $descending = $known ? $params->descending : $this->defaultDescending();
        $direction = $descending ? 'desc' : 'asc';

        // The key breaks ties: without it a row can repeat on two pages.
        $query->orderBy($sort, $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return [$sort, $descending];
    }
}
