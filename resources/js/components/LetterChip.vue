<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
});

// Deterministic hue from the name, so each org/company/license
// keeps its own color — consistent in light and dark mode.
const hue = computed(() => {
    let h = 0;

    for (let i = 0; i < props.name.length; i++) {
        h = (h * 31 + props.name.charCodeAt(i)) % 360;
    }

    return h;
});

const background = computed(() => `oklch(0.62 0.14 ${hue.value})`);

const letter = computed(() => props.name.charAt(0).toUpperCase());
</script>

<template>
    <span
        class="flex size-[18px] shrink-0 items-center justify-center rounded-[5px] text-[10px] font-bold text-white"
        :style="{ background }"
        aria-hidden="true"
    >
        {{ letter }}
    </span>
</template>
