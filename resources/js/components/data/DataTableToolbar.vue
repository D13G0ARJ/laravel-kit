<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { TableFilter } from '@/types';

// Select does not accept an empty value.
const ALL = 'all';

const { search, values } = defineProps<{
    search: string;
    searchLabel: string;
    filters: TableFilter[];
    values: Record<string, string>;
}>();

const emit = defineEmits<{
    search: [value: string];
    filter: [name: string, value: string];
    clear: [];
}>();

const isFiltered = computed(
    () => search !== '' || Object.keys(values).length > 0,
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <Input
            type="search"
            class="w-full sm:w-72"
            :model-value="search"
            :placeholder="searchLabel"
            :aria-label="searchLabel"
            @update:model-value="emit('search', String($event))"
        />
        <template v-for="filter in filters" :key="filter.name">
            <Select
                v-if="filter.options"
                :model-value="values[filter.name] ?? ALL"
                @update:model-value="
                    emit(
                        'filter',
                        filter.name,
                        $event === ALL ? '' : String($event),
                    )
                "
            >
                <SelectTrigger class="w-44" :aria-label="filter.label">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">
                        {{ filter.label }}: todos
                    </SelectItem>
                    <SelectItem
                        v-for="option in filter.options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <label
                v-else
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                {{ filter.label }}
                <Input
                    type="date"
                    class="w-40"
                    :model-value="values[filter.name] ?? ''"
                    @update:model-value="
                        emit('filter', filter.name, String($event))
                    "
                />
            </label>
        </template>
        <Button v-if="isFiltered" variant="ghost" @click="emit('clear')">
            Limpiar filtros
        </Button>
    </div>
</template>
