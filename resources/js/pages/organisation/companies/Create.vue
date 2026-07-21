<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CompanyController from '@/actions/App/Http/Controllers/Organisation/CompanyController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import CompanyForm from '@/components/admin/CompanyForm.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

defineProps({
    organisation: {
        type: Object,
        required: true,
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Company', href: CompanyController.index.url() },
    { title: 'New company', href: CompanyController.create.url() },
];
</script>

<template>
    <Head title="New company" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="New company"
            :description="`Create a company under ${organisation.name}.`"
        />

        <CompanyForm :action="CompanyController.store.url()">
            <template #secondary-action>
                <Button variant="outline" as-child>
                    <Link :href="CompanyController.index()">Cancel</Link>
                </Button>
            </template>
        </CompanyForm>
    </div>
</template>
