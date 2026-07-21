<script setup>
import { computed, ref } from 'vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import ReportStatusBadge from '@/components/reports/ReportStatusBadge.vue';
import SortableTableHead from '@/components/reports/SortableTableHead.vue';

const props = defineProps({
    reports: {
        type: Array,
        default: () => [],
    },
});

const sortKey = ref('testDate');
const sortDirection = ref('desc');

const sortBy = (key) => {
    if (sortKey.value === key) {
        if (sortDirection.value === 'asc') {
            sortDirection.value = 'desc';
            return;
        }

        sortDirection.value = 'asc';
        return;
    }

    sortKey.value = key;
    sortDirection.value = 'asc';
};

const sortedReports = computed(() => {
    return [...props.reports].sort((left, right) => {
        const leftValue = left[sortKey.value];
        const rightValue = right[sortKey.value];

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
                    Recent resin reports
                </h2>
                <p class="mt-0.5 text-[13px] text-muted-foreground">
                    Review recorded batches and their test outcomes by date.
                </p>
            </div>
            <span
                class="shrink-0 rounded-full border border-border bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
            >
                {{ reports.length }} records
            </span>
        </div>

        <Table>
            <TableHeader>
                <TableRow>
                    <SortableTableHead
                        label="Report Number"
                        sort-key="reportNumber"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <SortableTableHead
                        label="Batch Number"
                        sort-key="batchNumber"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <SortableTableHead
                        label="Test Date"
                        sort-key="testDate"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <SortableTableHead
                        label="Test Type"
                        sort-key="testType"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <SortableTableHead
                        label="Result"
                        sort-key="result"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <SortableTableHead
                        label="Tested By"
                        sort-key="testedBy"
                        :active-key="sortKey"
                        :direction="sortDirection"
                        @sort="sortBy"
                    />
                    <TableHead class="text-right">Observations</TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <TableRow v-for="report in sortedReports" :key="report.id">
                    <TableCell class="font-semibold">
                        {{ report.reportNumber }}
                    </TableCell>
                    <TableCell class="text-muted-foreground">
                        {{ report.batchNumber }}
                    </TableCell>
                    <TableCell class="text-muted-foreground tabular-nums">
                        {{ report.testDate }}
                    </TableCell>
                    <TableCell class="text-muted-foreground">
                        {{ report.testType }}
                    </TableCell>
                    <TableCell>
                        <ReportStatusBadge :status="report.result" />
                    </TableCell>
                    <TableCell class="text-muted-foreground">
                        {{ report.testedBy }}
                    </TableCell>
                    <TableCell
                        class="max-w-[220px] truncate text-right text-muted-foreground"
                    >
                        {{ report.observations }}
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>
</template>
