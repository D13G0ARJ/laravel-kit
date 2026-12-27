<script
    setup
    lang="ts"
    generic="TRow extends { id: number; [key: string]: unknown }"
>
import DataTableHead from '@/components/data/DataTableHead.vue';
import DataTablePagination from '@/components/data/DataTablePagination.vue';
import DataTableToolbar from '@/components/data/DataTableToolbar.vue';
import { useTable } from '@/composables/useTable';
import type { Column, TableFilter, TablePage } from '@/types';

/**
 * The only table of the system. The page passes what ListingQuery::present()
 * returned and, when a cell needs more than text, a «cell-<key>» slot.
 */
const {
    table,
    columns,
    filters = [],
} = defineProps<{
    table: TablePage<TRow>;
    columns: Column[];
    searchLabel: string;
    filters?: TableFilter[];
}>();

defineSlots<{
    [cell: `cell-${string}`]: (props: { row: TRow }) => unknown;
    actions?: (props: { row: TRow }) => unknown;
}>();

const { search, setSearch, setFilter, clear, toggleSort, goTo, setPerPage } =
    useTable(() => table);
</script>

<template>
    <section class="space-y-4">
        <DataTableToolbar
            :search="search"
            :search-label="searchLabel"
            :filters="filters"
            :values="table.state.filters"
            @search="setSearch"
            @filter="setFilter"
            @clear="clear"
        />
        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        <DataTableHead
                            v-for="column in columns"
                            :key="column.key"
                            :column="column"
                            :sort="table.state.sort"
                            @sort="toggleSort(column.key)"
                        />
                        <th v-if="$slots.actions" scope="col">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in table.rows"
                        :key="row.id"
                        class="border-b last:border-0 hover:bg-muted/30"
                    >
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="px-4 py-3"
                        >
                            <slot :name="`cell-${column.key}`" :row="row">
                                {{ row[column.key] ?? '—' }}
                            </slot>
                        </td>
                        <td
                            v-if="$slots.actions"
                            class="px-4 py-2 text-right whitespace-nowrap"
                        >
                            <slot name="actions" :row="row" />
                        </td>
                    </tr>
                    <tr v-if="table.rows.length === 0">
                        <td
                            :colspan="columns.length + 1"
                            class="px-4 py-12 text-center text-muted-foreground"
                        >
                            No hay registros que coincidan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <DataTablePagination
            :meta="table.meta"
            @page="goTo"
            @per-page="setPerPage"
        />
    </section>
</template>
