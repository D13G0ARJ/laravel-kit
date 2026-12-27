<script setup lang="ts">
import { useId } from 'vue';
import FieldShell from '@/components/forms/FieldShell.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Option } from '@/types';

defineProps<{
    label: string;
    options: Option[];
    hint?: string;
    error?: string;
}>();

const value = defineModel<string>({ required: true });
const id = useId();
</script>

<template>
    <FieldShell :id="id" :label="label" :hint="hint" :error="error">
        <Select v-model="value">
            <SelectTrigger
                :id="id"
                class="w-full"
                :aria-invalid="Boolean(error)"
                :aria-describedby="error ? `${id}-error` : undefined"
            >
                <SelectValue placeholder="Elige una opción" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
    </FieldShell>
</template>
