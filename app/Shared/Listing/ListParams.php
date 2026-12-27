<?php

declare(strict_types=1);

namespace App\Shared\Listing;

use Illuminate\Http\Request;

/**
 * What the user asked of a table: search, filters, order and page size.
 * Nothing here is trusted yet; ListingQuery only applies what it declares.
 */
final readonly class ListParams
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    /**
     * @param  array<string, string>  $filters
     */
    public function __construct(
        public string $search = '',
        public array $filters = [],
        public ?string $sort = null,
        public bool $descending = false,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $sort = self::text($request->query('sort'));

        return new self(
            search: self::text($request->query('search')),
            filters: self::filters($request->query('filters')),
            sort: $sort === '' ? null : ltrim($sort, '-'),
            descending: str_starts_with($sort, '-'),
            perPage: self::perPage($request->query('per_page')),
        );
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    private static function perPage(mixed $value): int
    {
        return is_numeric($value)
            ? max(1, min((int) $value, self::MAX_PER_PAGE))
            : self::DEFAULT_PER_PAGE;
    }

    /**
     * @return array<string, string>
     */
    private static function filters(mixed $values): array
    {
        $filters = [];

        foreach (is_array($values) ? $values : [] as $name => $value) {
            if (self::text($value) !== '') {
                $filters[(string) $name] = self::text($value);
            }
        }

        return $filters;
    }
}
