<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import LicenseForm from '@/components/company/LicenseForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import {
    create as licenseCreate,
    index as licensesIndex,
    store as licenseStore,
} from '@/routes/company/licenses';

const props = defineProps({
    company: {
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
    { title: 'New license', href: licenseCreate.url(props.company.id) },
];
</script>

<template>
    <Head title="New license" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="New license"
            :description="`Create a license for ${company.name}.`"
        />

        <LicenseForm
            :standards="standards"
            :scales="scales"
            :action="licenseStore.url(company.id)"
            submit-label="Create license"
            processing-label="Creating..."
            :cancel-href="licensesIndex.url(company.id)"
        />
    </div>
</template>
