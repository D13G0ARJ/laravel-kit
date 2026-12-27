import { router, usePage } from '@inertiajs/vue3';
import { useEventListener, useIntervalFn, useOnline } from '@vueuse/core';
import { onMounted } from 'vue';
import { toast } from 'vue-sonner';
import { readDraft, writeDraft } from '@/lib/drafts';
import {
    flushQueue,
    openQueue,
    pendingSubmissions,
    removePending,
} from '@/lib/offlineQueue';
import type { PendingSubmission } from '@/lib/offlineQueue';
import { withoutGuard } from '@/lib/unsavedChanges';

const RETRY_EVERY = 60_000;

/** Sends what was left pending when the connection returns. */
export function useOfflineSync() {
    const online = useOnline();
    const userId = usePage().props.auth.user.id;

    async function sync(): Promise<void> {
        if (pendingSubmissions.value.length === 0) {
            return;
        }

        const { sent, rejected, signedOut } = await flushQueue();

        if (sent > 0) {
            toast.success(
                sent === 1
                    ? 'Se envió 1 registro pendiente.'
                    : `Se enviaron ${sent} registros pendientes.`,
            );
            withoutGuard(() => router.reload());
        }

        if (rejected > 0) {
            toast.error('Hay registros pendientes que debes corregir.');
        }

        if (signedOut) {
            toast.warning(
                'Vuelve a iniciar sesión para enviar lo que quedó pendiente.',
            );
        }
    }

    /** Hands the data back to its form, where the user can fix it. */
    function returnToForm(item: PendingSubmission): void {
        if (readDraft(item.draftKey)) {
            toast.warning(
                'Ese formulario ya tiene otro borrador. Termínalo o descártalo primero.',
            );

            return;
        }

        const kept = writeDraft(item.draftKey, {
            changes: item.data,
            submissionId: crypto.randomUUID(),
        });

        if (kept) {
            removePending(item.id);
            toast.info('Abre el formulario: tus datos están ahí.');
        }
    }

    onMounted(() => {
        openQueue(userId);
        void sync();
    });
    useEventListener(window, 'online', () => void sync());
    useIntervalFn(() => void sync(), RETRY_EVERY);

    return { online, pending: pendingSubmissions, returnToForm, removePending };
}
