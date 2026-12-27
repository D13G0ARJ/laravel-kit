<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Inicio', href: dashboard() }] },
});
</script>

<template>
    <div class="space-y-6 p-4">
        <PageHeader
            :title="`Hola, ${$page.props.auth.user.name}`"
            description="Elige un módulo del menú para empezar."
        />
    </div>
</template>
