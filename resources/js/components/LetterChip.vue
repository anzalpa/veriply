<script setup>
import { computed } from 'vue';
import { chipStyle } from '@/lib/chipColors';

// Chips scale with what they label: `sm` for dense lists, `md` for the
// header breadcrumb, `lg`/`xl` for tiles and detail headers. The letter sits
// at roughly a third of the box so every size keeps the same airy padding.
const sizes = {
    sm: 'size-6 text-[11px]',
    md: 'size-7 text-[13px]',
    lg: 'size-11 text-lg',
    xl: 'size-14 text-2xl',
};

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    // One of the App\Enums\ChipColor values; null falls back to a color
    // derived from the name.
    color: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'sm',
    },
});

const style = computed(() => chipStyle(props.name, props.color));

const letter = computed(() => props.name.charAt(0).toUpperCase());
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-sm border border-[var(--chip-border)] bg-[var(--chip-bg)] font-semibold text-[var(--chip-fg)] dark:border-[var(--chip-border-dark)] dark:bg-[var(--chip-bg-dark)] dark:text-[var(--chip-fg-dark)]"
        :class="sizes[size]"
        :style="style"
        aria-hidden="true"
    >
        {{ letter }}
    </span>
</template>
