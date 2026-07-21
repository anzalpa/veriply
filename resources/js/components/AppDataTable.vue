<script setup>
import { computed, ref, useSlots } from 'vue';
import SortableTableHead from '@/components/reports/SortableTableHead.vue';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
    countLabel: {
        type: String,
        default: 'records',
    },
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    rowKey: {
        type: String,
        default: 'id',
    },
    emptyMessage: {
        type: String,
        default: 'No records found.',
    },
    initialSortKey: {
        type: String,
        default: null,
    },
    initialSortDirection: {
        type: String,
        default: 'asc',
    },
});

const slots = useSlots();

const sortKey = ref(props.initialSortKey);
const sortDirection = ref(props.initialSortDirection);

const hasActions = computed(() => Boolean(slots.actions));
const columnCount = computed(
    () => props.columns.length + (hasActions.value ? 1 : 0),
);

const sortBy = (key) => {
    if (sortKey.value === key) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';

        return;
    }

    sortKey.value = key;
    sortDirection.value = 'asc';
};

const sortedRows = computed(() => {
    if (!sortKey.value) {
        return props.rows;
    }

    const key = sortKey.value;

    return [...props.rows].sort((left, right) => {
        const leftValue = left[key];
        const rightValue = right[key];

        if (leftValue === rightValue) {
            return 0;
        }

        const result = leftValue > rightValue ? 1 : -1;

        return sortDirection.value === 'asc' ? result : result * -1;
    });
});
</script>

<template>
    <section
        class="animate-in overflow-hidden rounded-[14px] border border-border bg-card shadow-sm duration-500 fill-mode-both fade-in slide-in-from-bottom-2"
        style="animation-delay: 200ms"
    >
        <div
            class="flex items-center justify-between gap-4 border-b border-border px-5 py-4"
        >
            <div>
                <h2
                    class="text-[15px] font-semibold tracking-tight text-foreground"
                >
                    {{ title }}
                </h2>
                <p
                    v-if="description"
                    class="mt-0.5 text-[13px] text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <span
                class="shrink-0 rounded-full border border-border bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
            >
                {{ rows.length }} {{ countLabel }}
            </span>
        </div>

        <Table>
            <TableHeader>
                <TableRow>
                    <template v-for="column in columns" :key="column.key">
                        <SortableTableHead
                            v-if="column.sortable"
                            :label="column.label"
                            :sort-key="column.key"
                            :active-key="sortKey ?? ''"
                            :direction="sortDirection"
                            @sort="sortBy"
                        />
                        <TableHead v-else :class="column.headClass">
                            {{ column.label }}
                        </TableHead>
                    </template>

                    <TableHead v-if="hasActions" class="text-right">
                        Actions
                    </TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <TableRow v-for="row in sortedRows" :key="row[rowKey]">
                    <TableCell
                        v-for="column in columns"
                        :key="column.key"
                        :class="column.cellClass"
                    >
                        <slot :name="`cell-${column.key}`" :row="row">
                            {{ row[column.key] ?? '—' }}
                        </slot>
                    </TableCell>

                    <TableCell v-if="hasActions" class="text-right">
                        <slot name="actions" :row="row" />
                    </TableCell>
                </TableRow>

                <TableRow v-if="rows.length === 0">
                    <TableCell :colspan="columnCount">
                        <Empty class="py-8 md:p-6">
                            <EmptyHeader>
                                <EmptyDescription>
                                    {{ emptyMessage }}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>
</template>
