<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; description?: string }>();
</script>

<template>
    <Head :title="title" />
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">{{ title }}</h1>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <slot name="actions" />
    </header>
</template>
