import type { LucideIcon } from '@lucide/vue';
import { Box, History, Users } from '@lucide/vue';

/** Icons the modules may name in their NavigationItem. */
const icons: Record<string, LucideIcon> = {
    box: Box,
    history: History,
    users: Users,
};

export const iconFor = (name: string): LucideIcon => icons[name] ?? Box;
