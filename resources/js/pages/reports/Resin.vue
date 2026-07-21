<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import ReportsLayout from '@/layouts/ReportsLayout.vue';
import ReportPageHeader from '@/components/reports/ReportPageHeader.vue';
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import ReportStatsCards from '@/components/reports/ReportStatsCards.vue';
import ResinReportsTable from '@/components/reports/ResinReportsTable.vue';
import AddResinReportModal from '@/components/reports/AddResinReportModal.vue';
import { useLicenseRoomReports } from '@/composables/useLicenseRoomReports';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    company: { type: Object, default: null },
    companies: { type: Array, default: () => [] },
    license: { type: Object, default: null },
    licenses: { type: Array, default: () => [] },
});

const reportNav = useLicenseRoomReports(props);

const reports = ref([
    {
        id: 1,
        reportNumber: 'RSN-2024-001',
        batchNumber: 'BTH-001',
        testDate: '2024-06-14',
        testType: 'Viscosity Test',
        result: 'Passed',
        testedBy: 'John Doe',
        observations: 'Within the accepted range',
    },
    {
        id: 2,
        reportNumber: 'RSN-2024-002',
        batchNumber: 'BTH-002',
        testDate: '2024-06-13',
        testType: 'Density Test',
        result: 'Failed',
        testedBy: 'Jane Smith',
        observations: 'Retest requested',
    },
    {
        id: 3,
        reportNumber: 'RSN-2024-003',
        batchNumber: 'BTH-003',
        testDate: '2024-06-12',
        testType: 'Viscosity Test',
        result: 'Passed',
        testedBy: 'Bob Johnson',
        observations: 'Approved for release',
    },
    {
        id: 4,
        reportNumber: 'RSN-2024-004',
        batchNumber: 'BTH-004',
        testDate: '2024-06-11',
        testType: 'Hardness Test',
        result: 'Pending',
        testedBy: 'Alice Brown',
        observations: 'Awaiting verification',
    },
]);

const modalOpen = ref(false);

const nextReportNumber = computed(
    () => `RSN-2024-${String(reports.value.length + 1).padStart(3, '0')}`,
);

const handleSaved = (report) => {
    reports.value = [report, ...reports.value];
    toast.success(`Report ${report.reportNumber} added`);
};
</script>

<template>
    <Head title="Resin Test Report" />

    <ReportsLayout :items="reportNav">
        <div class="space-y-5">
            <ReportPageHeader
                title="Resin reports"
                description="Capture lab results, follow batch outcomes, and keep resin testing records easy to review during audits."
                button-label="Add resin report"
                breadcrumb-current="Resin"
                @action="modalOpen = true"
            />

            <div class="lg:hidden">
                <ReportsSubmenu :items="reportNav" orientation="horizontal" />
            </div>

            <ReportStatsCards :reports="reports" />

            <ResinReportsTable :reports="reports" />
        </div>

        <AddResinReportModal
            v-model:open="modalOpen"
            :next-report-number="nextReportNumber"
            @saved="handleSaved"
        />
    </ReportsLayout>
</template>
