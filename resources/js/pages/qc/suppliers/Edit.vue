<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SupplierForm from '@/components/qc/SupplierForm.vue';
import { dashboard } from '@/routes';
import {
    index as suppliersIndex,
    update as supplierUpdate,
} from '@/routes/qc/companies/suppliers';

const props = defineProps({
    company: { type: Object, required: true },
    supplier: { type: Object, required: true },
    supplierTypes: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Suppliers', href: suppliersIndex.url(props.company.id) },
    { title: props.supplier.name, href: '#' },
];
</script>

<template>
    <Head :title="`Edit ${supplier.name}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <SupplierForm
            title="Edit supplier"
            description="Update the supplier's information."
            :supplier="supplier"
            :supplier-types="supplierTypes"
            :action="
                supplierUpdate.url({
                    company: company.id,
                    supplier: supplier.id,
                })
            "
            method="put"
            submit-label="Update supplier"
            processing-label="Updating..."
            :cancel-href="suppliersIndex(company.id).url"
        />
    </div>
</template>
