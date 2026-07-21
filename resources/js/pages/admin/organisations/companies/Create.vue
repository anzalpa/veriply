<script setup>
import { Head, Link } from '@inertiajs/vue3';
import OrganisationCompanyController from '@/actions/App/Http/Controllers/Admin/OrganisationCompanyController';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import CompanyForm from '@/components/admin/CompanyForm.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import OrganisationLayout from '@/layouts/OrganisationLayout.vue';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
});

const breadcrumbs = [
    { title: 'Organisations', href: OrganisationController.index.url() },
    {
        title: props.organisation.name,
        href: OrganisationController.show.url(props.organisation.id),
    },
    {
        title: 'Companies',
        href: OrganisationCompanyController.index.url(props.organisation.id),
    },
    {
        title: 'New company',
        href: OrganisationCompanyController.create.url(props.organisation.id),
    },
];
</script>

<template>
    <Head :title="`New company - ${organisation.name}`" />

    <OrganisationLayout :organisation="organisation">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="New company"
                :description="`Create a company under ${organisation.name}.`"
            />

            <CompanyForm
                :action="
                    OrganisationCompanyController.store.url(organisation.id)
                "
            >
                <template #secondary-action>
                    <Button variant="outline" as-child>
                        <Link
                            :href="
                                OrganisationCompanyController.index(
                                    organisation.id,
                                )
                            "
                        >
                            Cancel
                        </Link>
                    </Button>
                </template>
            </CompanyForm>
        </div>
    </OrganisationLayout>
</template>
