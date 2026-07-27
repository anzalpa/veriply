<script setup>
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import LicenseCard from '@/components/company/LicenseCard.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { dashboard } from '@/routes';
import {
    create as licenseCreate,
    index as licensesIndex,
} from '@/routes/company/licenses';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
    licenses: {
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
    contextCompanies: props.companies.map((company) => ({
        id: company.id,
        name: company.name,
        href: licensesIndex.url(company.id),
        color: company.color,
    })),
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: props.company.name, href: licensesIndex.url(props.company.id) },
    { title: 'Licenses', href: licensesIndex.url(props.company.id) },
];
</script>

<template>
    <Head :title="`${company.name} licenses`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <div class="flex items-start justify-between">
            <Heading
                title="Licenses"
                :description="`Licenses held by ${company.name}.`"
            />
            <Button as-child>
                <Link :href="licenseCreate(company.id)">
                    <Plus />
                    New license
                </Link>
            </Button>
        </div>

        <div
            v-if="licenses.length > 0"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <LicenseCard
                v-for="license in licenses"
                :key="license.id"
                :company-id="company.id"
                :license="license"
            />
        </div>

        <Empty
            v-else
            class="gap-4 rounded-lg border border-dashed border-border bg-muted/40 p-10"
        >
            <EmptyHeader>
                <EmptyDescription>
                    No licenses yet for this company.
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    </div>
</template>
