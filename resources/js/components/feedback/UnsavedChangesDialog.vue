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
import { leaveQuestion } from '@/lib/unsavedChanges';
</script>

<template>
    <!-- Mounted when asking, so it lands on top of the form it asks about. -->
    <Dialog
        v-if="leaveQuestion"
        :open="true"
        @update:open="leaveQuestion?.('stay')"
    >
        <DialogContent role="alertdialog" :show-close-button="false">
            <DialogHeader>
                <DialogTitle>Tienes cambios sin guardar</DialogTitle>
                <DialogDescription>
                    ¿Qué quieres hacer con lo que escribiste?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button
                    variant="ghost"
                    class="text-destructive sm:mr-auto"
                    @click="leaveQuestion?.('discard')"
                >
                    Descartar
                </Button>
                <Button variant="outline" @click="leaveQuestion?.('stay')">
                    Seguir editando
                </Button>
                <Button @click="leaveQuestion?.('save')">Guardar</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
