<script setup>
import { Rows3, Table } from '@lucide/vue';
import { useReportLayout } from '@/composables/useReportLayout';

// One setting for every report of the entry, so the shape only has to be
// picked once.
const { layout, updateLayout } = useReportLayout();

const layouts = [
    { value: 'stack', label: 'Stacked form', icon: Rows3 },
    { value: 'table', label: 'Table', icon: Table },
];
</script>

<template>
    <div class="flex items-center justify-end gap-2">
        <span class="text-xs text-muted-foreground">Layout</span>
        <div
            role="radiogroup"
            aria-label="Report layout, applies to every report of this entry"
            class="inline-flex items-center gap-1 rounded-lg border border-border bg-card p-1"
        >
            <button
                v-for="option in layouts"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="layout === option.value"
                :title="option.label"
                :aria-label="option.label"
                class="cursor-pointer rounded-md p-1.5 transition-colors"
                :class="
                    layout === option.value
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="updateLayout(option.value)"
            >
                <component :is="option.icon" class="size-4" />
            </button>
        </div>
    </div>
</template>
