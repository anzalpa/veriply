<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ConsigneeList from '@/components/consignee/ConsigneeList.vue';
import { dashboard } from '@/routes';
import { index as consigneesIndex } from '@/routes/qc/companies/consignees';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    consignees: {
        type: Array,
        default: () => [],
    },
    createUrl: {
        type: String,
        default: null,
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Consignees', href: consigneesIndex.url(props.company.id) },
];
</script>

<template>
    <Head title="Consignees" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <ConsigneeList
            title="Consignees"
            :description="`Organisation and ${company.name} delivery recipients.`"
            :consignees="consignees"
            :create-url="createUrl"
            empty-description="Add the addresses you deliver to, so they are ready to pick when recording reports."
        />
    </div>
</template>
