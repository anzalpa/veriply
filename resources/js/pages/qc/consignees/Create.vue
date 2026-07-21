<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ConsigneeForm from '@/components/qc/ConsigneeForm.vue';
import { dashboard } from '@/routes';
import {
    create as consigneeCreate,
    index as consigneesIndex,
    store as consigneeStore,
} from '@/routes/qc/companies/consignees';

const props = defineProps({
    company: { type: Object, required: true },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Consignees', href: consigneesIndex.url(props.company.id) },
    { title: 'New consignee', href: consigneeCreate.url(props.company.id) },
];
</script>

<template>
    <Head title="New consignee" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <ConsigneeForm
            title="New consignee"
            :description="`Add a delivery recipient for ${company.name}.`"
            :countries="countries"
            :states="states"
            :districts="districts"
            :action="consigneeStore.url(company.id)"
            submit-label="Create consignee"
            processing-label="Creating..."
            :cancel-href="consigneesIndex.url(company.id)"
        />
    </div>
</template>
