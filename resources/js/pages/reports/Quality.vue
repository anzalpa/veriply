<script setup>
import { Head } from '@inertiajs/vue3';
import ReportsLayout from '@/layouts/ReportsLayout.vue';
import ReportPageHeader from '@/components/reports/ReportPageHeader.vue';
import ReportPlaceholderState from '@/components/reports/ReportPlaceholderState.vue';
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import { reportNavigationItems } from '@/components/layout/navigation';

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <Head title="Quality Reports" />

    <ReportsLayout>
        <div class="space-y-6">
            <ReportPageHeader
                title="Quality reports"
                description="Track license-wise quality checks, record observations, and keep your lab review process ready for inspection."
                button-label="Add quality report"
            />

            <div class="lg:hidden">
                <ReportsSubmenu
                    :items="reportNavigationItems"
                    orientation="horizontal"
                />
            </div>

            <ReportPlaceholderState
                title="Quality records are ready for the next iteration."
                description="This section can hold day-to-day quality test logs, filter controls, and grouped views by organization, company, or license. The route is live now so we can build the rest of the surface in small reusable pieces."
            />
        </div>
    </ReportsLayout>
</template>
