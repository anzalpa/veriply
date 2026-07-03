<script setup lang="ts">
import { computed } from 'vue';
import { ChevronDown } from '@lucide/vue';

type Option = {
    value: string | number;
    label: string;
};

type Props = {
    modelValue?: string | number;
    options: Option[];
    placeholder?: string;
    disabled?: boolean;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number): void;
}>();

const selectedLabel = computed(() => {
    const selected = props.options.find((opt) => opt.value === props.modelValue);
    return selected ? selected.label : props.placeholder || 'Select...';
});

const handleChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    emit('update:modelValue', target.value);
};
</script>

<template>
    <div class="relative">
        <select
            :value="modelValue"
            :disabled="disabled"
            class="h-9 w-full appearance-none rounded-md border border-input bg-background px-3 py-2 pr-10 text-sm shadow-xs transition-colors hover:border-ring focus:border-ring focus:outline-none focus:ring-[3px] focus:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
            @change="handleChange"
        >
            <option
                v-if="placeholder"
                value=""
                disabled
                selected
            >
                {{ placeholder }}
            </option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
        />
    </div>
</template>
