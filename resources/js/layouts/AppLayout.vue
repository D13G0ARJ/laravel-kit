<script setup lang="ts">
import OfflineStatus from '@/components/feedback/OfflineStatus.vue';
import UnsavedChangesDialog from '@/components/feedback/UnsavedChangesDialog.vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <OfflineStatus />
        <UnsavedChangesDialog />
    </AppLayout>
</template>
