import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import { withoutGuard } from '@/lib/unsavedChanges';
import type { TablePage, TableState } from '@/types';

type Request = TableState & { page?: number; per_page: number };

/** Every change goes to the server and stays in the URL, so it can be shared. */
export function useTable(table: () => TablePage<unknown>) {
    const search = ref(table().state.search);

    function load(changes: Partial<Request>): void {
        const { state, meta } = table();
        const next: Request = {
            search: search.value,
            filters: state.filters,
            sort: state.sort,
            per_page: meta.perPage,
            ...changes,
        };

        // Reloading the table keeps the page, so open forms are not at risk.
        withoutGuard(() =>
            router.get(window.location.pathname, next, {
                only: ['table'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }),
        );
    }

    const searchLater = useDebounceFn(() => load({}), 300);

    return {
        search,
        setSearch(value: string): void {
            search.value = value;
            void searchLater();
        },
        setFilter(name: string, value: string): void {
            const filters = { ...table().state.filters };

            if (value === '') {
                delete filters[name];
            } else {
                filters[name] = value;
            }

            load({ filters });
        },
        clear(): void {
            search.value = '';
            load({ filters: {} });
        },
        toggleSort(column: string): void {
            load({
                sort: table().state.sort === column ? `-${column}` : column,
            });
        },
        goTo: (page: number): void => load({ page }),
        setPerPage: (perPage: number): void => load({ per_page: perPage }),
    };
}
