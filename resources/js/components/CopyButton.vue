<script setup>
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps({
    value: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        default: 'Copy',
    },
});

const copied = ref(false);
let resetTimer = null;

const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.value);
        copied.value = true;
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => {
            copied.value = false;
        }, 1500);
    } catch {
        // Clipboard access can be blocked; fail silently.
    }
};
</script>

<template>
    <button
        type="button"
        class="inline-flex size-6 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        :aria-label="copied ? 'Copied' : `${label} ${value}`"
        @click="copy"
    >
        <Check v-if="copied" class="size-3.5 text-primary" />
        <Copy v-else class="size-3.5" />
    </button>
</template>
