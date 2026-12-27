import type { FormDataErrors, FormDataType, Method } from '@inertiajs/core';
import { useForm, usePage } from '@inertiajs/vue3';
import { useDebounceFn, useEventListener } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    changedFields,
    draftKey,
    readDraft,
    removeDraft,
    writeDraft,
} from '@/lib/drafts';
import type { Fields } from '@/lib/drafts';
import { enqueue } from '@/lib/offlineQueue';
import { registerGuard, withoutGuard } from '@/lib/unsavedChanges';

type Options<T extends Fields> = {
    /** Unique per form and record: «users.create», «users.7». */
    name: string;
    /** How the user recognizes it in the pending list. */
    label: string;
    fields: T;
    target: { url: string; method: Method };
    /** Fields that must never be stored on the device. */
    sensitive?: readonly (keyof T & string)[];
    /**
     * Send it later when there is no connection. Only for new records: an old
     * edit sent hours later could overwrite someone else's newer one.
     */
    queueOffline?: boolean;
    onSaved: () => void;
};

/**
 * The only way to write a form that holds user data. It keeps a draft on the
 * device, asks before losing changes, survives a lost connection and cannot
 * create the same record twice.
 */
export function useProtectedForm<T extends Fields & FormDataType<T>>(
    options: Options<T>,
) {
    const key = draftKey(usePage().props.auth.user.id, options.name);
    // Moves forward on every save: what is stored is the new starting point.
    const original = ref({ ...options.fields }) as Ref<T>;
    const sensitive = options.sensitive ?? [];
    const draft = readDraft(key);

    const form = useForm<T>({ ...original.value, ...draft?.changes });
    const submissionId = ref(draft?.submissionId ?? crypto.randomUUID());
    const recoveredAt = ref(draft?.savedAt ?? null);
    const draftSaved = ref(draft !== null);

    const current = () => form.data() as T;
    const isDirty = computed(
        () => Object.keys(changedFields(current(), original.value)).length > 0,
    );

    function saveDraft(): void {
        const changes = changedFields(current(), original.value, sensitive);

        if (Object.keys(changes).length === 0) {
            removeDraft(key);
            draftSaved.value = false;

            return;
        }

        draftSaved.value = writeDraft(key, {
            changes,
            submissionId: submissionId.value,
        });
    }

    function forgetDraft(): void {
        removeDraft(key);
        draftSaved.value = false;
        recoveredAt.value = null;
        submissionId.value = crypto.randomUUID();
    }

    function finish(): void {
        original.value = { ...current() };
        forgetDraft();
        options.onSaved();
    }

    /** Back to the last saved values. */
    function discard(): void {
        Object.assign(form, original.value);
        form.clearErrors();
        forgetDraft();
    }

    function keepForLater(): boolean {
        saveDraft();

        const canQueue =
            options.queueOffline === true &&
            sensitive.every((name) => !form[name]);

        const queued =
            canQueue &&
            enqueue({
                id: submissionId.value,
                ...options.target,
                data: current(),
                label: options.label,
                draftKey: key,
            });

        if (queued) {
            toast.info('Sin conexión. Se enviará solo cuando vuelva.');
            finish();

            return true;
        }

        if (draftSaved.value) {
            toast.warning(
                'Sin conexión. Tu borrador está guardado en este equipo.',
            );
        } else {
            toast.error(
                'Sin conexión y no se pudo guardar el borrador. No cierres esta ventana.',
            );
        }

        return false;
    }

    function explainFailure(status: number): void {
        if (status === 409) {
            // Already saved with other content: a new attempt is a new record.
            submissionId.value = crypto.randomUUID();
            toast.error(
                'Un envío anterior de este formulario sí llegó a guardarse. Revisa la lista antes de guardar otra vez.',
            );
        } else if (status === 419 || status === 401) {
            toast.error(
                'Tu sesión venció. Vuelve a entrar: tu borrador sigue aquí.',
            );
        } else {
            toast.error('No se pudo guardar. Tu borrador sigue aquí.');
        }
    }

    function submit(): Promise<boolean> {
        if (form.processing) {
            return Promise.resolve(false);
        }

        saveDraft();

        if (!navigator.onLine) {
            return Promise.resolve(keepForLater());
        }

        return new Promise((resolve) => {
            withoutGuard(() =>
                form.submit(options.target.method, options.target.url, {
                    headers: { 'Idempotency-Key': submissionId.value },
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () => {
                        finish();
                        resolve(true);
                    },
                    onError: () => resolve(false),
                    onNetworkError: () => {
                        resolve(keepForLater());

                        return false;
                    },
                    onHttpException: (response) => {
                        explainFailure(response.status);
                        resolve(false);

                        return false;
                    },
                    onCancel: () => resolve(false),
                }),
            );
        });
    }

    watch(current, useDebounceFn(saveDraft, 400), { deep: true });
    // Closing the tab does not wait for the debounce.
    useEventListener(window, 'pagehide', saveDraft);

    onBeforeUnmount(
        registerGuard({
            isDirty: () => isDirty.value,
            save: submit,
            discard,
        }),
    );

    return {
        form,
        errors: computed(() => form.errors as FormDataErrors<T>),
        isDirty,
        draftSaved,
        recoveredAt,
        submit,
        discard,
    };
}

export type ProtectedForm = Pick<
    ReturnType<typeof useProtectedForm>,
    'isDirty' | 'draftSaved' | 'recoveredAt' | 'submit' | 'discard'
> & { form: { processing: boolean } };
