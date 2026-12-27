<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { TableMeta } from '@/types';

const SIZES = [10, 25, 50, 100];

defineProps<{ meta: TableMeta }>();

const emit = defineEmits<{ page: [page: number]; perPage: [size: number] }>();
</script>

<template>
    <nav
        aria-label="Paginación"
        class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground"
    >
        <p>
            Mostrando {{ meta.from ?? 0 }} a {{ meta.to ?? 0 }} de
            {{ meta.total }} registros
        </p>
        <div class="flex items-center gap-2">
            <Select
                :model-value="String(meta.perPage)"
                @update:model-value="emit('perPage', Number($event))"
            >
                <SelectTrigger class="w-20" aria-label="Registros por página">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="size in SIZES"
                        :key="size"
                        :value="String(size)"
                    >
                        {{ size }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button
                size="icon"
                variant="outline"
                aria-label="Página anterior"
                :disabled="meta.page <= 1"
                @click="emit('page', meta.page - 1)"
            >
                <ChevronLeft />
            </Button>
            <span>Página {{ meta.page }} de {{ meta.lastPage }}</span>
            <Button
                size="icon"
                variant="outline"
                aria-label="Página siguiente"
                :disabled="meta.page >= meta.lastPage"
                @click="emit('page', meta.page + 1)"
            >
                <ChevronRight />
            </Button>
        </div>
    </nav>
</template>
