export type UserRow = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
    active: boolean;
    created_at: string;
};
