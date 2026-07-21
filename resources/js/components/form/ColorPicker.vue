<script setup lang="ts">
import { Check } from '@lucide/vue';

type ColorOption = {
    value: string;
    label: string;
    color: string;
};

type Props = {
    modelValue?: string;
    colors: ColorOption[];
};

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const selectColor = (value: string) => {
    emit('update:modelValue', value);
};
</script>

<template>
    <div
        class="flex flex-wrap gap-2"
        role="radiogroup"
        aria-label="Environment color"
    >
        <button
            v-for="color in colors"
            :key="color.value"
            type="button"
            :class="[
                'relative size-8 rounded-md border-2 transition-all focus:ring-[3px] focus:ring-ring/50 focus:outline-none',
                modelValue === color.value
                    ? 'border-ring ring-2 ring-ring/20'
                    : 'border-border hover:border-ring',
            ]"
            :style="{ backgroundColor: color.color }"
            :aria-label="`Select ${color.label} color`"
            :aria-checked="modelValue === color.value"
            role="radio"
            @click="selectColor(color.value)"
        >
            <Check
                v-if="modelValue === color.value"
                class="absolute inset-0 m-auto size-4 text-white drop-shadow-sm"
                stroke-width="3"
            />
        </button>
    </div>
</template>
