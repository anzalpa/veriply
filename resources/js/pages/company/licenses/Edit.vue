<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import LicenseForm from '@/components/company/LicenseForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import {
    edit as licenseEdit,
    index as licensesIndex,
    update as licenseUpdate,
} from '@/routes/company/licenses';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    license: {
        type: Object,
        required: true,
    },
    standards: {
        type: Array,
        default: () => [],
    },
    scales: {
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
    { title: 'Licenses', href: licensesIndex.url(props.company.id) },
    {
        title: props.license.cml_number,
        href: licenseEdit.url({
            company: props.company.id,
            license: props.license.id,
        }),
    },
];
</script>

<template>
    <Head :title="`Edit license ${license.cml_number}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            :title="`Edit license ${license.cml_number}`"
            :description="`Update this license of ${company.name}.`"
        />

        <LicenseForm
            :standards="standards"
            :scales="scales"
            :license="license"
            :action="
                licenseUpdate.url({ company: company.id, license: license.id })
            "
            method="put"
            submit-label="Save changes"
            processing-label="Saving..."
            :cancel-href="licensesIndex.url(company.id)"
        />
    </div>
</template>
