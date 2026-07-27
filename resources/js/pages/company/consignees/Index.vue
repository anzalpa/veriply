<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ConsigneeList from '@/components/consignee/ConsigneeList.vue';
import { dashboard } from '@/routes';
import { index as companyConsignees } from '@/routes/company/consignees';
import { index as licensesIndex } from '@/routes/company/licenses';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    consignees: {
        type: Array,
        default: () => [],
    },
});

setLayoutProps({
    contextCompany: {
        name: props.company.name,
        href: licensesIndex.url(props.company.id),
        color: props.company.color,
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: props.company.name, href: licensesIndex.url(props.company.id) },
    { title: 'Consignees', href: companyConsignees.url(props.company.id) },
];
</script>

<template>
    <Head :title="`${company.name} consignees`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <ConsigneeList
            title="Consignees"
            :description="`Organisation and ${company.name} delivery recipients.`"
            :consignees="consignees"
            empty-description="Consignees added at the organisation level or by the quality controller will appear here."
        />
    </div>
</template>
