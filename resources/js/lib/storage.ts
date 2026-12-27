/**
 * localStorage may be full, blocked or hold something unreadable. None of that
 * may break a form, but the caller has to know when nothing was saved.
 */
export function readStored<T>(key: string): T | null {
    try {
        const raw = localStorage.getItem(key);

        return raw === null ? null : (JSON.parse(raw) as T);
    } catch {
        return null;
    }
}

export function writeStored(key: string, value: unknown): boolean {
    try {
        localStorage.setItem(key, JSON.stringify(value));

        return true;
    } catch {
        return false;
    }
}

export function removeStored(key: string): void {
    try {
        localStorage.removeItem(key);
    } catch {
        // Nothing was stored if storage is blocked.
    }
}
