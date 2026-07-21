<script setup>
import { Head } from '@inertiajs/vue3';
import OrganisationCompanyController from '@/actions/App/Http/Controllers/Admin/OrganisationCompanyController';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import OrganisationUserController from '@/actions/App/Http/Controllers/Admin/OrganisationUserController';
import UserForm from '@/components/admin/UserForm.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import OrganisationLayout from '@/layouts/OrganisationLayout.vue';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs = [
    { title: 'Organisations', href: OrganisationController.index.url() },
    {
        title: props.organisation.name,
        href: OrganisationController.show.url(props.organisation.id),
    },
    {
        title: 'Users',
        href: OrganisationUserController.index.url(props.organisation.id),
    },
    {
        title: 'New user',
        href: OrganisationUserController.create.url(props.organisation.id),
    },
];
</script>

<template>
    <Head :title="`New user - ${organisation.name}`" />

    <OrganisationLayout :organisation="organisation">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="New user"
                :description="`Create an organisation admin or quality controller for ${organisation.name}.`"
            />

            <UserForm
                :organisation="organisation"
                :companies="companies"
                :action="OrganisationUserController.store.url(organisation.id)"
                :company-action="
                    OrganisationCompanyController.store.url(organisation.id)
                "
                :cancel-href="
                    OrganisationUserController.index.url(organisation.id)
                "
            />
        </div>
    </OrganisationLayout>
</template>
