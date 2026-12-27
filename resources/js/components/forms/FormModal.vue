<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { ProtectedForm } from '@/composables/useProtectedForm';
import { formatDateTime } from '@/lib/format';
import { confirmLeave } from '@/lib/unsavedChanges';

const { protection } = defineProps<{
    title: string;
    description: string;
    /** What useProtectedForm returns. */
    protection: ProtectedForm;
}>();

const emit = defineEmits<{ close: [] }>();

/** Clicking outside, Escape, the X and «Cancelar» all end up here. */
async function requestClose(): Promise<void> {
    if (!protection.form.processing && (await confirmLeave())) {
        emit('close');
    }
}
</script>

<template>
    <Dialog :open="true" @update:open="requestClose">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <p
                v-if="protection.recoveredAt.value"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted px-3 py-2 text-sm"
            >
                Recuperamos tu borrador del
                {{ formatDateTime(protection.recoveredAt.value) }}.
                <Button size="sm" variant="outline" @click="protection.discard">
                    Empezar de cero
                </Button>
            </p>
            <form class="space-y-4" @submit.prevent="protection.submit">
                <slot />
                <DialogFooter class="items-center">
                    <span
                        v-if="protection.draftSaved.value"
                        class="text-xs text-muted-foreground sm:mr-auto"
                    >
                        Borrador guardado
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="protection.form.processing"
                        @click="requestClose"
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="submit"
                        :disabled="protection.form.processing"
                    >
                        Guardar
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
