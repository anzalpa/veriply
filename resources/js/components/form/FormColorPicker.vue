<script setup>
import { computed, ref, watch } from 'vue';
import { chipColors, chipStyle } from '@/lib/chipColors';

const props = defineProps({
    // The form field name, so the picker also works inside a plain <Form>.
    name: {
        type: String,
        default: 'color',
    },
    modelValue: {
        type: String,
        default: undefined,
    },
    // Used when the picker is uncontrolled (no v-model).
    defaultValue: {
        type: String,
        default: null,
    },
    // The name the swatches preview, so the picker shows the very chip the
    // header will render.
    previewName: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

const selected = ref(props.modelValue ?? props.defaultValue ?? '');

watch(
    () => props.modelValue,
    (value) => {
        if (value !== undefined) {
            selected.value = value ?? '';
        }
    },
);

const select = (value) => {
    selected.value = value;
    emit('update:modelValue', value);
};

const letter = computed(() =>
    props.previewName ? props.previewName.charAt(0).toUpperCase() : 'A',
);

// The empty value keeps the color unset, which paints the chip with a tint
// derived from the name.
const options = computed(() => [
    { value: '', label: 'Automatic' },
    ...chipColors.map((color) => ({ value: color.value, label: color.label })),
]);
</script>

<template>
    <div class="flex flex-wrap gap-2" role="radiogroup">
        <label
            v-for="option in options"
            :key="option.value"
            :title="option.label"
            class="cursor-pointer"
        >
            <input
                type="radio"
                :name="name"
                :value="option.value"
                :checked="selected === option.value"
                class="peer sr-only"
                @change="select(option.value)"
            />
            <span
                class="flex size-9 items-center justify-center rounded-sm border border-[var(--chip-border)] bg-[var(--chip-bg)] text-xs font-bold text-[var(--chip-fg)] ring-offset-2 ring-offset-card transition-shadow peer-checked:ring-2 peer-checked:ring-[var(--chip-fg)] peer-focus-visible:ring-2 peer-focus-visible:ring-ring dark:border-[var(--chip-border-dark)] dark:bg-[var(--chip-bg-dark)] dark:text-[var(--chip-fg-dark)] dark:peer-checked:ring-[var(--chip-fg-dark)]"
                :style="chipStyle(previewName, option.value || null)"
            >
                {{ letter }}
            </span>
            <span class="sr-only">{{ option.label }}</span>
        </label>
    </div>
</template>
