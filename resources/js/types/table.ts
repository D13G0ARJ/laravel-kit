export type TableState = {
    search: string;
    filters: Record<string, string>;
    sort: string;
};

export type TableMeta = {
    page: number;
    lastPage: number;
    perPage: number;
    total: number;
    from: number | null;
    to: number | null;
};

/** What App\Shared\Listing\ListingQuery::present() returns. */
export type TablePage<TRow> = {
    rows: TRow[];
    meta: TableMeta;
    state: TableState;
};

export type Column = {
    key: string;
    label: string;
    sortable?: boolean;
};

export type Option = {
    value: string;
    label: string;
};

export type TableFilter = {
    name: string;
    label: string;
    /** Without options it is a date filter. */
    options?: Option[];
};
