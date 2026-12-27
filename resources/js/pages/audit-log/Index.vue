<script setup lang="ts">
import DataTable from '@/components/data/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/audit-log';
import type { Column, TableFilter, TablePage } from '@/types';

type AuditRow = {
    id: number;
    action: string;
    author: string | null;
    subject: string;
    created_at: string;
};

defineProps<{ table: TablePage<AuditRow> }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Auditoría', href: index() }] },
});

const columns: Column[] = [
    { key: 'created_at', label: 'Fecha', sortable: true },
    { key: 'action', label: 'Acción', sortable: true },
    { key: 'subject', label: 'Registro' },
    { key: 'author', label: 'Quién' },
];

const filters: TableFilter[] = [
    { name: 'from', label: 'Desde' },
    { name: 'to', label: 'Hasta' },
];
</script>

<template>
    <div class="space-y-6 p-4">
        <PageHeader
            title="Auditoría"
            description="Qué cambió, cuándo y quién lo hizo."
        />
        <DataTable
            :table="table"
            :columns="columns"
            :filters="filters"
            search-label="Buscar por acción"
        >
            <template #cell-created_at="{ row }">
                {{ formatDateTime(row.created_at) }}
            </template>
        </DataTable>
    </div>
</template>
