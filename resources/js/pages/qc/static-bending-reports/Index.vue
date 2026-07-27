<script setup>
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { FlaskConical, Plus } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import { qcReportNavigationItems } from '@/components/layout/navigation';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import ReportsLayout from '@/layouts/ReportsLayout.vue';
import { dashboard } from '@/routes';
import { show as qcLicenseShow } from '@/routes/qc/licenses';
import {
    create as reportCreate,
    index as reportsIndex,
} from '@/routes/qc/licenses/static-bending-reports';

const props = defineProps({
    license: {
        type: Object,
        required: true,
    },
    reports: {
        type: Array,
        default: () => [],
    },
});

setLayoutProps({
    contextLicense: {
        name: props.license.standard,
        href: qcLicenseShow.url(props.license.id),
        color: props.license.color,
    },
});

const submenuItems = qcReportNavigationItems(props.license.id);

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Reports', href: reportsIndex.url(props.license.id) },
    { title: 'Static bending', href: reportsIndex.url(props.license.id) },
];

const formatValue = (value) => Number(value).toLocaleString();

const formatDate = (date) => new Date(date).toLocaleDateString();
</script>

<template>
    <Head title="Static bending reports" />

    <ReportsLayout :items="submenuItems">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <div class="flex items-start justify-between">
                <Heading
                    title="Static bending reports"
                    description="Static bending strength test results recorded for this license."
                />
                <Button v-if="reports.length > 0" as-child>
                    <Link :href="reportCreate(license.id)">
                        <Plus />
                        New report
                    </Link>
                </Button>
            </div>

            <Empty
                v-if="reports.length === 0"
                class="rounded-[14px] border border-dashed border-border"
            >
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <FlaskConical />
                    </EmptyMedia>
                    <EmptyTitle>No static bending reports yet</EmptyTitle>
                    <EmptyDescription>
                        Record the results of your first static bending strength
                        test (IS 1734, Part 11) to start tracking them here.
                    </EmptyDescription>
                </EmptyHeader>
                <EmptyContent>
                    <Button as-child>
                        <Link :href="reportCreate(license.id)">
                            <Plus />
                            New report
                        </Link>
                    </Button>
                </EmptyContent>
            </Empty>

            <div
                v-else
                class="overflow-hidden rounded-xl border border-border bg-card shadow-sm"
            >
                <div
                    class="flex items-center justify-between border-b border-border px-5 py-4"
                >
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">
                            All reports
                        </h3>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            Average and minimum values recorded per test, in
                            N/mm².
                        </p>
                    </div>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ reports.length }}
                        {{ reports.length === 1 ? 'report' : 'reports' }}
                    </span>
                </div>

                <Table class="border-separate border-spacing-0">
                    <TableHeader>
                        <TableRow class="hover:bg-transparent">
                            <TableHead
                                rowspan="3"
                                class="border-b border-border pl-5 align-middle"
                            >
                                Date
                            </TableHead>
                            <TableHead
                                colspan="4"
                                class="h-9 border-b border-l border-border text-center text-xs font-semibold text-foreground"
                            >
                                Modulus of Rupture (MOR)
                            </TableHead>
                            <TableHead
                                colspan="4"
                                class="h-9 border-b border-l border-border text-center text-xs font-semibold text-foreground"
                            >
                                Modulus of Elasticity (MOE)
                            </TableHead>
                            <TableHead
                                rowspan="3"
                                class="border-b border-l border-border pr-5 text-right align-middle"
                            >
                                Bending class
                            </TableHead>
                        </TableRow>
                        <TableRow class="hover:bg-transparent">
                            <TableHead
                                v-for="direction in [
                                    'mor-along',
                                    'mor-across',
                                    'moe-along',
                                    'moe-across',
                                ]"
                                :key="direction"
                                colspan="2"
                                class="h-9 border-b border-l border-border text-center font-medium"
                            >
                                {{
                                    direction.endsWith('along')
                                        ? 'Along the grain'
                                        : 'Across the grain'
                                }}
                            </TableHead>
                        </TableRow>
                        <TableRow class="hover:bg-transparent">
                            <template
                                v-for="group in [
                                    'mor-along',
                                    'mor-across',
                                    'moe-along',
                                    'moe-across',
                                ]"
                                :key="group"
                            >
                                <TableHead
                                    class="h-9 border-b border-l border-border text-right text-xs font-medium tracking-wide text-muted-foreground uppercase"
                                >
                                    Min
                                </TableHead>
                                <TableHead
                                    class="h-9 border-b border-l border-border/50 text-right text-xs font-medium tracking-wide text-muted-foreground uppercase"
                                >
                                    Avg
                                </TableHead>
                            </template>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="report in reports"
                            :key="report.id"
                            class="border-0 transition-colors hover:bg-muted/40"
                        >
                            <TableCell
                                class="border-b border-border py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ formatDate(report.created_at) }}
                            </TableCell>
                            <TableCell
                                v-for="cell in [
                                    {
                                        key: 'mor_along_min',
                                        value: report.mor_along_minimum,
                                        avg: false,
                                    },
                                    {
                                        key: 'mor_along_avg',
                                        value: report.mor_along_average,
                                        avg: true,
                                    },
                                    {
                                        key: 'mor_across_min',
                                        value: report.mor_across_minimum,
                                        avg: false,
                                    },
                                    {
                                        key: 'mor_across_avg',
                                        value: report.mor_across_average,
                                        avg: true,
                                    },
                                    {
                                        key: 'moe_along_min',
                                        value: report.moe_along_minimum,
                                        avg: false,
                                    },
                                    {
                                        key: 'moe_along_avg',
                                        value: report.moe_along_average,
                                        avg: true,
                                    },
                                    {
                                        key: 'moe_across_min',
                                        value: report.moe_across_minimum,
                                        avg: false,
                                    },
                                    {
                                        key: 'moe_across_avg',
                                        value: report.moe_across_average,
                                        avg: true,
                                    },
                                ]"
                                :key="cell.key"
                                class="border-b border-l border-border py-3 text-right text-muted-foreground tabular-nums"
                                :class="cell.avg ? 'border-l-border/50' : ''"
                            >
                                {{ formatValue(cell.value) }}
                            </TableCell>
                            <TableCell
                                class="border-b border-l border-border py-3 pr-5 text-right text-muted-foreground"
                            >
                                {{ report.bending_class ?? '—' }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
        </div>
    </ReportsLayout>
</template>
