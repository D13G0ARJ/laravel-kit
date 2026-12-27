<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import DataTable from '@/components/data/DataTable.vue';
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import type { UserRow } from '@/modules/users/types';
import UserFormModal from '@/modules/users/UserFormModal.vue';
import { activate, deactivate, index } from '@/routes/users';
import type { Column, Option, TableFilter, TablePage } from '@/types';

const { roles } = defineProps<{ table: TablePage<UserRow>; roles: Option[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Usuarios', href: index() }] },
});

const columns: Column[] = [
    { key: 'name', label: 'Nombre', sortable: true },
    { key: 'email', label: 'Correo', sortable: true },
    { key: 'role_label', label: 'Rol' },
    { key: 'active', label: 'Estado' },
    { key: 'created_at', label: 'Creado', sortable: true },
];

const filters: TableFilter[] = [
    { name: 'role', label: 'Rol', options: roles },
    {
        name: 'status',
        label: 'Estado',
        options: [
            { value: 'active', label: 'Activo' },
            { value: 'inactive', label: 'Inactivo' },
        ],
    },
];

const editing = ref<UserRow | 'new' | null>(null);
const deactivating = ref<UserRow | null>(null);

function setActive(user: UserRow, active: boolean): void {
    router.visit(active ? activate(user.id) : deactivate(user.id), {
        preserveScroll: true,
        preserveState: true,
        onError: (errors) => toast.error(Object.values(errors)[0]),
        onFinish: () => (deactivating.value = null),
    });
}
</script>

<template>
    <div class="space-y-6 p-4">
        <PageHeader
            title="Usuarios"
            description="Quién puede entrar y con qué permisos."
        >
            <template #actions>
                <Button @click="editing = 'new'"><Plus /> Nuevo usuario</Button>
            </template>
        </PageHeader>

        <DataTable
            :table="table"
            :columns="columns"
            :filters="filters"
            search-label="Buscar por nombre o correo"
        >
            <template #cell-active="{ row }">
                <Badge :variant="row.active ? 'secondary' : 'outline'">
                    {{ row.active ? 'Activo' : 'Inactivo' }}
                </Badge>
            </template>
            <template #cell-created_at="{ row }">
                {{ formatDateTime(row.created_at) }}
            </template>
            <template #actions="{ row }">
                <Button size="sm" variant="ghost" @click="editing = row">
                    Editar
                </Button>
                <Button
                    size="sm"
                    variant="ghost"
                    @click="
                        row.active ? (deactivating = row) : setActive(row, true)
                    "
                >
                    {{ row.active ? 'Desactivar' : 'Activar' }}
                </Button>
            </template>
        </DataTable>

        <UserFormModal
            v-if="editing"
            :user="editing === 'new' ? null : editing"
            :roles="roles"
            @close="editing = null"
        />
        <ConfirmDialog
            v-if="deactivating"
            title="¿Desactivar este usuario?"
            :description="`${deactivating.name} no podrá entrar. Su historial se conserva y puedes activarlo de nuevo.`"
            confirm-label="Desactivar"
            @confirm="setActive(deactivating, false)"
            @cancel="deactivating = null"
        />
    </div>
</template>
