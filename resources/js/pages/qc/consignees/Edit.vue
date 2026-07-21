<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ConsigneeForm from '@/components/qc/ConsigneeForm.vue';
import { dashboard } from '@/routes';
import {
    edit as consigneeEdit,
    index as consigneesIndex,
    update as consigneeUpdate,
} from '@/routes/qc/companies/consignees';

const props = defineProps({
    company: { type: Object, required: true },
    consignee: { type: Object, required: true },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Consignees', href: consigneesIndex.url(props.company.id) },
    {
        title: props.consignee.name,
        href: consigneeEdit.url({
            company: props.company.id,
            consignee: props.consignee.id,
        }),
    },
];
</script>

<template>
    <Head :title="`Edit ${consignee.name}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <ConsigneeForm
            :title="`Edit ${consignee.name}`"
            :description="`Update this consignee of ${company.name}.`"
            :countries="countries"
            :states="states"
            :districts="districts"
            :consignee="consignee"
            :action="
                consigneeUpdate.url({
                    company: company.id,
                    consignee: consignee.id,
                })
            "
            method="put"
            submit-label="Save changes"
            processing-label="Saving..."
            :cancel-href="consigneesIndex.url(company.id)"
        />
    </div>
</template>
