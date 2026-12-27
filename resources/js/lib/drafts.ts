import { readStored, removeStored, writeStored } from '@/lib/storage';

export type FieldValue = string | number | boolean | null;
export type Fields = Record<string, FieldValue>;

export type Draft = {
    /** Only the fields the user changed. */
    changes: Fields;
    /** Identifies the submission, so retrying it cannot duplicate it. */
    submissionId: string;
    savedAt: number;
};

const WEEK = 7 * 24 * 60 * 60 * 1000;

/** Drafts belong to one user: a shared computer must not mix them. */
export const draftKey = (userId: number, form: string): string =>
    `draft:${userId}:${form}`;

export function readDraft(key: string): Draft | null {
    const draft = readStored<Draft>(key);

    if (draft && Date.now() - draft.savedAt > WEEK) {
        removeStored(key);

        return null;
    }

    return draft;
}

export const writeDraft = (
    key: string,
    draft: Omit<Draft, 'savedAt'>,
): boolean => writeStored(key, { ...draft, savedAt: Date.now() });

export const removeDraft = (key: string): void => removeStored(key);

export function changedFields(
    current: Fields,
    original: Fields,
    excluded: readonly string[] = [],
): Fields {
    return Object.fromEntries(
        Object.entries(current).filter(
            ([name, value]) =>
                value !== original[name] && !excluded.includes(name),
        ),
    );
}
