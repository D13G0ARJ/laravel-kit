import type { Method } from '@inertiajs/core';
import { ref } from 'vue';
import type { Fields } from '@/lib/drafts';
import { readStored, writeStored } from '@/lib/storage';

export type PendingSubmission = {
    /** Also the Idempotency-Key: the server runs it only once. */
    id: string;
    url: string;
    method: Method;
    data: Fields;
    label: string;
    draftKey: string;
    /** Set when the server rejected it; it is not retried by itself. */
    error?: string;
};

type Outcome =
    | { type: 'sent' }
    | { type: 'rejected'; message: string }
    | { type: 'signed-out' }
    | { type: 'retry' };

export type FlushResult = {
    sent: number;
    rejected: number;
    signedOut: boolean;
};

export const pendingSubmissions = ref<PendingSubmission[]>([]);

let storageKey: string | null = null;
let flushing = false;

/** Reads the storage again: another tab may have changed it. */
function refresh(): PendingSubmission[] {
    pendingSubmissions.value = storageKey
        ? (readStored<PendingSubmission[]>(storageKey) ?? [])
        : [];

    return pendingSubmissions.value;
}

function store(items: PendingSubmission[]): boolean {
    if (!storageKey || !writeStored(storageKey, items)) {
        return false;
    }

    pendingSubmissions.value = items;

    return true;
}

export function openQueue(userId: number): void {
    storageKey = `queue:${userId}`;
    refresh();
}

/** False when the device could not keep it: the form must stay open. */
export const enqueue = (submission: PendingSubmission): boolean =>
    store([
        ...refresh().filter((item) => item.id !== submission.id),
        submission,
    ]);

export const removePending = (id: string): boolean =>
    store(refresh().filter((item) => item.id !== id));

const markRejected = (id: string, error: string): boolean =>
    store(
        refresh().map((item) => (item.id === id ? { ...item, error } : item)),
    );

function csrfToken(): string {
    const match = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie);

    return match ? decodeURIComponent(match[1]) : '';
}

async function messageFrom(response: Response): Promise<string> {
    try {
        const body = (await response.json()) as { message?: string };

        return body.message || `Error ${response.status}`;
    } catch {
        return `Error ${response.status}`;
    }
}

async function send(item: PendingSubmission): Promise<Outcome> {
    let response: Response;

    try {
        response = await fetch(item.url, {
            method: item.method.toUpperCase(),
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'Idempotency-Key': item.id,
                'X-Offline-Sync': '1',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(item.data),
            redirect: 'manual',
        });
    } catch {
        return { type: 'retry' };
    }

    if (response.status === 204) {
        return { type: 'sent' };
    }

    // A redirect here is the login page, never a confirmation.
    if (
        response.type === 'opaqueredirect' ||
        [401, 419].includes(response.status)
    ) {
        return { type: 'signed-out' };
    }

    if ([403, 404, 409, 422].includes(response.status)) {
        return { type: 'rejected', message: await messageFrom(response) };
    }

    return { type: 'retry' };
}

/** Sends in order and stops at the first network or session failure. */
export async function flushQueue(): Promise<FlushResult> {
    const result: FlushResult = { sent: 0, rejected: 0, signedOut: false };

    if (flushing || !navigator.onLine) {
        return result;
    }

    flushing = true;

    try {
        for (const item of refresh().filter(({ error }) => !error)) {
            const outcome = await send(item);

            if (outcome.type === 'sent') {
                removePending(item.id);
                result.sent++;
            } else if (outcome.type === 'rejected') {
                markRejected(item.id, outcome.message);
                result.rejected++;
            } else {
                result.signedOut = outcome.type === 'signed-out';
                break;
            }
        }
    } finally {
        flushing = false;
    }

    return result;
}
