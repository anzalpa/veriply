<script setup>
import ReportsSubmenu from '@/components/reports/ReportsSubmenu.vue';
import { reportNavigationItems } from '@/components/layout/navigation';

defineProps({
    items: {
        type: Array,
        default: () => reportNavigationItems,
    },
});
</script>

<template>
    <div class="flex gap-6">
        <aside class="hidden w-48 shrink-0 lg:block">
            <ReportsSubmenu :items="items" />
        </aside>

        <main class="min-w-0 flex-1">
            <slot />
        </main>
    </div>
</template>
