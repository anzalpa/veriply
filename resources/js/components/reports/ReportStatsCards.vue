<script setup>
import { computed } from 'vue';

const props = defineProps({
    reports: {
        type: Array,
        default: () => [],
    },
});

const stats = computed(() => [
    {
        label: 'Total reports',
        value: props.reports.length,
        dot: null,
        delay: '0ms',
    },
    {
        label: 'Passed',
        value: props.reports.filter((r) => r.result === 'Passed').length,
        dot: 'bg-emerald-500',
        delay: '50ms',
    },
    {
        label: 'Failed',
        value: props.reports.filter((r) => r.result === 'Failed').length,
        dot: 'bg-red-500',
        delay: '100ms',
    },
    {
        label: 'Pending',
        value: props.reports.filter((r) => r.result === 'Pending').length,
        dot: 'bg-amber-500',
        delay: '150ms',
    },
]);
</script>

<template>
    <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <div
            v-for="stat in stats"
            :key="stat.label"
            class="animate-in rounded-xl border border-border bg-card px-[17px] py-[15px] shadow-sm transition-colors duration-500 fill-mode-both fade-in slide-in-from-bottom-2"
            :style="{ animationDelay: stat.delay }"
        >
            <div
                class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
            >
                <span
                    v-if="stat.dot"
                    class="size-[7px] rounded-full"
                    :class="stat.dot"
                />
                {{ stat.label }}
            </div>
            <div
                class="mt-1 text-[25px] font-bold tracking-tight text-foreground"
            >
                {{ stat.value }}
            </div>
        </div>
    </div>
</template>
