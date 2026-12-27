<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

defineProps<{ id: string; label: string; hint?: string; error?: string }>();
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">{{ label }}</Label>
        <slot />
        <p v-if="hint && !error" class="text-sm text-muted-foreground">
            {{ hint }}
        </p>
        <InputError :id="`${id}-error`" :message="error" />
    </div>
</template>
