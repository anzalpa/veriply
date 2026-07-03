<script setup>
import { ArrowDown, ArrowUp, ArrowUpDown } from '@lucide/vue';
import { TableHead } from '@/components/ui/table';

defineProps({
    label: {
        type: String,
        required: true,
    },
    sortKey: {
        type: String,
        required: true,
    },
    activeKey: {
        type: String,
        required: true,
    },
    direction: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['sort']);
</script>

<template>
    <TableHead>
        <button
            class="inline-flex items-center gap-1.5 text-left text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            type="button"
            @click="emit('sort', sortKey)"
        >
            <span>{{ label }}</span>
            <ArrowUpDown v-if="activeKey !== sortKey" class="size-4" />
            <ArrowUp v-else-if="direction === 'asc'" class="size-4" />
            <ArrowDown v-else class="size-4" />
        </button>
    </TableHead>
</template>
