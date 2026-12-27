<script setup lang="ts">
import FormModal from '@/components/forms/FormModal.vue';
import SelectField from '@/components/forms/SelectField.vue';
import TextField from '@/components/forms/TextField.vue';
import { useProtectedForm } from '@/composables/useProtectedForm';
import type { UserRow } from '@/modules/users/types';
import { store, update } from '@/routes/users';
import type { Option } from '@/types';

const { user } = defineProps<{
    /** Null to create a new one. */
    user: UserRow | null;
    roles: Option[];
}>();

const emit = defineEmits<{ close: [] }>();

const protection = useProtectedForm({
    name: user ? `users.${user.id}` : 'users.create',
    label: user ? `Usuario ${user.name}` : 'Nuevo usuario',
    fields: {
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? 'member',
    },
    target: user ? update(user.id) : store(),
    queueOffline: user === null,
    onSaved: () => emit('close'),
});

const { form, errors } = protection;
</script>

<template>
    <FormModal
        :title="user ? 'Editar usuario' : 'Nuevo usuario'"
        :description="
            user
                ? 'Los cambios se aplican al guardar.'
                : 'Recibirá un correo para elegir su contraseña.'
        "
        :protection="protection"
        @close="emit('close')"
    >
        <TextField
            v-model="form.name"
            label="Nombre"
            autocomplete="off"
            :error="errors.name"
        />
        <TextField
            v-model="form.email"
            label="Correo"
            type="email"
            autocomplete="off"
            :error="errors.email"
        />
        <SelectField
            v-model="form.role"
            label="Rol"
            :options="roles"
            :error="errors.role"
        />
    </FormModal>
</template>
