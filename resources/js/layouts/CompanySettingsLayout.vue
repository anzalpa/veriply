<script setup>
import { computed } from 'vue';
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import { edit as settingsEdit } from '@/routes/company/settings';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
});

const submenuItems = computed(() => [
    {
        title: 'General',
        href: settingsEdit.url(props.company.id),
        exact: true,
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
