<script setup lang="ts">
import { CloudOff, CloudUpload } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import { useOfflineSync } from '@/composables/useOfflineSync';

const { online, pending, returnToForm, removePending } = useOfflineSync();

const rejected = computed(() => pending.value.filter(({ error }) => error));
const discarding = ref<string | null>(null);

function discard(): void {
    if (discarding.value) {
        removePending(discarding.value);
    }

    discarding.value = null;
}
</script>

<template>
    <div
        v-if="!online || pending.length > 0"
        role="status"
        class="fixed right-4 bottom-4 z-40 w-80 max-w-[calc(100%-2rem)] space-y-3 rounded-lg border bg-background p-4 text-sm shadow-lg"
    >
        <p class="flex items-center gap-2 font-medium">
            <component
                :is="online ? CloudUpload : CloudOff"
                class="size-4 shrink-0"
            />
            <span v-if="!online">Sin conexión</span>
            <span v-if="pending.length > 0">
                {{ pending.length }} por enviar
            </span>
        </p>
        <div
            v-for="item in rejected"
            :key="item.id"
            class="space-y-2 border-t pt-3"
        >
            <p class="font-medium">{{ item.label }}</p>
            <p class="text-destructive">{{ item.error }}</p>
            <div class="flex gap-2">
                <Button size="sm" variant="outline" @click="returnToForm(item)">
                    Corregir
                </Button>
                <Button size="sm" variant="ghost" @click="discarding = item.id">
                    Descartar
                </Button>
            </div>
        </div>
    </div>
    <ConfirmDialog
        v-if="discarding"
        title="¿Descartar este registro?"
        description="Lo que escribiste se borrará de este equipo y no se enviará."
        confirm-label="Descartar"
        @confirm="discard"
        @cancel="discarding = null"
    />
</template>
