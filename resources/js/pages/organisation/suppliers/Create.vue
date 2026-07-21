<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierForm from '@/components/qc/SupplierForm.vue';
import { dashboard } from '@/routes';
import {
    create as supplierCreate,
    index as suppliersIndex,
    store as supplierStore,
} from '@/routes/organisation/suppliers';

defineProps({
    supplierTypes: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Suppliers', href: suppliersIndex().url },
    { title: 'New supplier', href: supplierCreate().url },
];
</script>

<template>
    <Head title="New supplier" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <SupplierForm
            title="New supplier"
            description="Add a material supplier shared across your organisation."
            :supplier-types="supplierTypes"
            :action="supplierStore().url"
            submit-label="Create supplier"
            processing-label="Creating..."
            :cancel-href="suppliersIndex().url"
        />
    </div>
</template>
