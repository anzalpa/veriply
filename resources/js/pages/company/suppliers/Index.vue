<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierList from '@/components/supplier/SupplierList.vue';
import { dashboard } from '@/routes';
import { index as licensesIndex } from '@/routes/company/licenses';
import { index as companySuppliers } from '@/routes/company/suppliers';

const props = defineProps({
    company: { type: Object, required: true },
    suppliers: { type: Array, default: () => [] },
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
    { title: 'Suppliers', href: companySuppliers.url(props.company.id) },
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
            :create-url="null"
            empty-description="No suppliers have been added yet. Contact your organisation administrator."
        />
    </div>
</template>
