<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CompanyController from '@/actions/App/Http/Controllers/Organisation/CompanyController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import CompanyForm from '@/components/admin/CompanyForm.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Company', href: CompanyController.index.url() },
    {
        title: props.company.name,
        href: CompanyController.edit.url(props.company.id),
    },
];
</script>

<template>
    <Head :title="`Edit ${company.name}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            :title="`Edit ${company.name}`"
            description="Update this company's details."
        />

        <CompanyForm
            :company="company"
            :action="CompanyController.update.url(company.id)"
            method="put"
            submit-label="Save changes"
            processing-label="Saving..."
        >
            <template #secondary-action>
                <Button variant="outline" as-child>
                    <Link :href="CompanyController.index()">Cancel</Link>
                </Button>
            </template>
        </CompanyForm>
    </div>
</template>
