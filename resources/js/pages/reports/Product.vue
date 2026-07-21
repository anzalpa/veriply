<script setup>
import { Head } from '@inertiajs/vue3';
import ReportsLayout from '@/layouts/ReportsLayout.vue';
import ReportPageHeader from '@/components/reports/ReportPageHeader.vue';
import ReportPlaceholderState from '@/components/reports/ReportPlaceholderState.vue';
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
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
</script>

<template>
    <Head title="Product Reports" />

    <ReportsLayout :items="reportNav">
        <div class="space-y-6">
            <ReportPageHeader
                title="Product reports"
                description="Keep finished-product test records organized by license, production batch, and approval status."
                button-label="Add product report"
            />

            <div class="lg:hidden">
                <ReportsSubmenu :items="reportNav" orientation="horizontal" />
            </div>

            <ReportPlaceholderState
                title="Product-level reporting can be layered here next."
                description="We now have a dedicated destination for product-focused reporting so the navigation can scale cleanly as more IS license workflows are added."
            />
        </div>
    </ReportsLayout>
</template>
