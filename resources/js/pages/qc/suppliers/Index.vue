<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierList from '@/components/supplier/SupplierList.vue';
import { dashboard } from '@/routes';
import { index as suppliersIndex } from '@/routes/qc/companies/suppliers';

const props = defineProps({
    company: { type: Object, required: true },
    suppliers: { type: Array, default: () => [] },
    createUrl: { type: String, default: null },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Suppliers', href: suppliersIndex.url(props.company.id) },
];
</script>

<template>
    <Head title="Suppliers" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <SupplierList
            title="Suppliers"
            description="Material suppliers available to this company."
            :suppliers="suppliers"
            :create-url="createUrl"
            empty-description="Add suppliers specific to this company, or use those shared by the organisation."
        />
    </div>
</template>
