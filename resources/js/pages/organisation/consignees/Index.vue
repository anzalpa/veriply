<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ConsigneeList from '@/components/consignee/ConsigneeList.vue';
import { dashboard } from '@/routes';
import {
    create as consigneeCreate,
    index as consigneesIndex,
} from '@/routes/organisation/consignees';

defineProps({
    consignees: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Consignees', href: consigneesIndex().url },
];
</script>

<template>
    <Head title="Consignees" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <ConsigneeList
            title="Consignees"
            description="Delivery recipients shared across your organisation."
            :consignees="consignees"
            :create-url="consigneeCreate().url"
            empty-description="Add the addresses your companies deliver to, so they are available to every company."
        />
    </div>
</template>
