<script setup>
import { computed } from 'vue';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import { index as companiesIndex } from '@/routes/admin/organisations/companies';
import { index as usersIndex } from '@/routes/admin/organisations/users';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
});

const submenuItems = computed(() => [
    {
        title: 'General',
        href: OrganisationController.show.url(props.organisation.id),
        exact: true,
    },
    {
        title: 'Company',
        href: companiesIndex.url(props.organisation.id),
    },
    {
        title: 'Users',
        href: usersIndex.url(props.organisation.id),
    },
]);
</script>

<template>
    <div class="flex gap-6">
        <aside class="hidden w-48 shrink-0 lg:block">
            <ReportsSubmenu :items="submenuItems" title="" />
        </aside>

        <main class="min-w-0 flex-1">
            <slot />
        </main>
    </div>
</template>
