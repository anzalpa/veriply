<script setup>
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import { edit as settingsEdit } from '@/routes/organisation/settings';
import { index as usersIndex } from '@/routes/organisation/users';

const submenuItems = [
    {
        title: 'General',
        href: settingsEdit().url,
        exact: true,
    },
    {
        title: 'Users',
        href: usersIndex().url,
    },
];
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
