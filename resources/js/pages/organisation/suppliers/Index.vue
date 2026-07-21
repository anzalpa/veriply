<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierList from '@/components/supplier/SupplierList.vue';
import { dashboard } from '@/routes';
import {
    create as supplierCreate,
    index as suppliersIndex,
} from '@/routes/organisation/suppliers';

defineProps({
    suppliers: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Suppliers', href: suppliersIndex().url },
];
</script>

<template>
    <Head title="Suppliers" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <SupplierList
            title="Suppliers"
            description="Material suppliers shared across your organisation."
            :suppliers="suppliers"
            :create-url="supplierCreate().url"
            empty-description="Add the suppliers your companies work with, so they are available to every company."
        />
    </div>
</template>
