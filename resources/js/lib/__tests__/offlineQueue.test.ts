import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    enqueue,
    flushQueue,
    openQueue,
    pendingSubmissions,
} from '@/lib/offlineQueue';
import type { PendingSubmission } from '@/lib/offlineQueue';

const item = (id: string): PendingSubmission => ({
    id,
    url: '/users',
    method: 'post',
    data: { name: id },
    label: id,
    draftKey: `draft:${id}`,
});

const reply = (status: number, body?: object) =>
    new Response(body ? JSON.stringify(body) : null, { status });

const fetchMock = vi.fn<typeof fetch>();

beforeEach(() => {
    vi.unstubAllGlobals();
    localStorage.clear();
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
    openQueue(1);
});

describe('offline queue', () => {
    it('sends in order, with the id that prevents duplicates', async () => {
        enqueue(item('a'));
        enqueue(item('b'));
        fetchMock.mockImplementation(async () => reply(204));

        expect(await flushQueue()).toMatchObject({ sent: 2 });
        expect(
            fetchMock.mock.calls.map(([, init]) =>
                new Headers(init?.headers).get('Idempotency-Key'),
            ),
        ).toEqual(['a', 'b']);
        expect(pendingSubmissions.value).toEqual([]);
    });

    it('keeps everything when the network or the server fails', async () => {
        enqueue(item('a'));
        enqueue(item('b'));
        fetchMock.mockRejectedValueOnce(new TypeError('offline'));
        await flushQueue();
        fetchMock.mockResolvedValueOnce(reply(500));
        await flushQueue();

        expect(pendingSubmissions.value).toHaveLength(2);
    });

    it('does not retry forever what the server rejects', async () => {
        enqueue(item('a'));
        fetchMock.mockResolvedValue(reply(422, { message: 'Correo repetido' }));

        await flushQueue();
        await flushQueue();

        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(pendingSubmissions.value[0].error).toBe('Correo repetido');
    });

    it('waits for the user to sign in again', async () => {
        enqueue(item('a'));
        fetchMock.mockResolvedValue(reply(419));

        expect(await flushQueue()).toMatchObject({ signedOut: true, sent: 0 });
        expect(pendingSubmissions.value).toHaveLength(1);
    });

    it('does not mix the users of a shared computer', () => {
        enqueue(item('a'));
        openQueue(2);

        expect(pendingSubmissions.value).toEqual([]);
    });

    it('says so when the device cannot store it', () => {
        vi.stubGlobal('localStorage', {
            getItem: () => null,
            setItem: () => {
                throw new DOMException('full', 'QuotaExceededError');
            },
        });

        expect(enqueue(item('a'))).toBe(false);
        expect(pendingSubmissions.value).toEqual([]);
    });
});
