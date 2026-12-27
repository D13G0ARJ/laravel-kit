<script setup lang="ts">
import { ArrowDown, ArrowUp, ChevronsUpDown } from '@lucide/vue';
import { computed } from 'vue';
import type { Column } from '@/types';

const { column, sort } = defineProps<{ column: Column; sort: string }>();
const emit = defineEmits<{ sort: [] }>();

const direction = computed(() => {
    if (sort === column.key) {
        return 'ascending';
    }

    return sort === `-${column.key}` ? 'descending' : 'none';
});

const icon = computed(
    () =>
        ({ ascending: ArrowUp, descending: ArrowDown, none: ChevronsUpDown })[
            direction.value
        ],
);
</script>

<template>
    <th
        scope="col"
        class="px-4 py-3 text-left font-medium whitespace-nowrap"
        :aria-sort="column.sortable ? direction : undefined"
    >
        <button
            v-if="column.sortable"
            type="button"
            class="inline-flex items-center gap-1 rounded-sm hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('sort')"
        >
            {{ column.label }}
            <component :is="icon" class="size-3.5" />
        </button>
        <template v-else>{{ column.label }}</template>
    </th>
</template>
