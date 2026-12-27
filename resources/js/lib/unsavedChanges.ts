import { router } from '@inertiajs/vue3';
import { shallowRef } from 'vue';

export type LeaveChoice = 'save' | 'discard' | 'stay';

export type LeaveGuard = {
    isDirty: () => boolean;
    /** Resolves to false when it could not be saved. */
    save: () => Promise<boolean>;
    discard: () => void;
};

const guards = new Set<LeaveGuard>();
let bypassed = false;

/** The open question, answered by UnsavedChangesDialog. */
export const leaveQuestion = shallowRef<((choice: LeaveChoice) => void) | null>(
    null,
);

export function registerGuard(guard: LeaveGuard): () => void {
    guards.add(guard);

    return () => guards.delete(guard);
}

const dirtyGuards = (): LeaveGuard[] =>
    [...guards].filter((guard) => guard.isDirty());

function askChoice(): Promise<LeaveChoice> {
    return new Promise((resolve) => {
        leaveQuestion.value = (choice) => {
            leaveQuestion.value = null;
            resolve(choice);
        };
    });
}

/** Asks about every form with changes. False means the user stays. */
export async function confirmLeave(): Promise<boolean> {
    if (leaveQuestion.value) {
        return false;
    }

    for (const guard of dirtyGuards()) {
        const choice = await askChoice();

        if (choice === 'stay') {
            return false;
        }

        if (choice === 'discard') {
            guard.discard();
        } else if (!(await guard.save())) {
            return false;
        }
    }

    return true;
}

/** For the app's own requests, which do not leave the form. */
export function withoutGuard(visit: () => void): void {
    bypassed = true;

    try {
        visit();
    } finally {
        bypassed = false;
    }
}

export function initializeUnsavedChanges(): void {
    router.on('before', (event) => {
        const { visit } = event.detail;

        if (bypassed || visit.prefetch || dirtyGuards().length === 0) {
            return;
        }

        event.preventDefault();

        void confirmLeave().then((leaves) => {
            if (leaves) {
                router.visit(visit.url, {
                    method: visit.method,
                    data: visit.data,
                    replace: visit.replace,
                });
            }
        });
    });

    window.addEventListener('beforeunload', (event) => {
        if (dirtyGuards().length > 0) {
            event.preventDefault();
        }
    });
}
