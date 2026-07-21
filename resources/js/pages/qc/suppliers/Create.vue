<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierForm from '@/components/qc/SupplierForm.vue';
import { dashboard } from '@/routes';
import {
    create as supplierCreate,
    index as suppliersIndex,
    store as supplierStore,
} from '@/routes/qc/companies/suppliers';

const props = defineProps({
    company: { type: Object, required: true },
    supplierTypes: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Suppliers', href: suppliersIndex.url(props.company.id) },
    { title: 'New supplier', href: supplierCreate.url(props.company.id) },
];
</script>

<template>
    <Head title="New supplier" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <SupplierForm
            title="New supplier"
            :description="`Add a material supplier for ${company.name}.`"
            :supplier-types="supplierTypes"
            :action="supplierStore(company.id).url"
            submit-label="Create supplier"
            processing-label="Creating..."
            :cancel-href="suppliersIndex(company.id).url"
        />
    </div>
</template>
