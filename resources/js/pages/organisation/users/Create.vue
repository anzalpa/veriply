<script setup>
import { Head } from '@inertiajs/vue3';
import CompanyController from '@/actions/App/Http/Controllers/Organisation/CompanyController';
import SettingsController from '@/actions/App/Http/Controllers/Organisation/SettingsController';
import UserController from '@/actions/App/Http/Controllers/Organisation/UserController';
import UserForm from '@/components/admin/UserForm.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import OrganisationSettingsLayout from '@/layouts/OrganisationSettingsLayout.vue';
import { dashboard } from '@/routes';

defineProps({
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
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Settings', href: SettingsController.edit.url() },
    { title: 'Users', href: UserController.index.url() },
    { title: 'New user', href: UserController.create.url() },
];
</script>

<template>
    <Head title="New user" />

    <OrganisationSettingsLayout>
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="New user"
                :description="`Create an organisation admin or quality controller for ${organisation.name}.`"
            />

            <UserForm
                :organisation="organisation"
                :companies="companies"
                :action="UserController.store.url()"
                :company-action="CompanyController.store.url()"
                :cancel-href="UserController.index.url()"
            />
        </div>
    </OrganisationSettingsLayout>
</template>
