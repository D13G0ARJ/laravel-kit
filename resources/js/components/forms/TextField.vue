<script setup lang="ts">
import { useId } from 'vue';
import FieldShell from '@/components/forms/FieldShell.vue';
import { Input } from '@/components/ui/input';

defineOptions({ inheritAttrs: false });
defineProps<{ label: string; hint?: string; error?: string }>();

const value = defineModel<string>({ required: true });
const id = useId();
</script>

<template>
    <FieldShell :id="id" :label="label" :hint="hint" :error="error">
        <Input
            v-bind="$attrs"
            :id="id"
            v-model="value"
            :aria-invalid="Boolean(error)"
            :aria-describedby="error ? `${id}-error` : undefined"
        />
    </FieldShell>
</template>
