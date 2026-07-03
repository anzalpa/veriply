<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppNavigationDropdown from '@/components/layout/AppNavigationDropdown.vue';
import AppNavigationLink from '@/components/layout/AppNavigationLink.vue';
import { primaryNavigationItems } from '@/components/layout/navigation';

const page = usePage();

const currentUrl = computed(() => page.url);

const isActive = (item) => {
    return item.matches.some((prefix) => currentUrl.value.startsWith(prefix));
};
</script>

<template>
    <nav class="border-b border-border bg-white" aria-label="Main navigation">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <ul class="flex gap-8">
                <li v-for="item in primaryNavigationItems" :key="item.label">
                    <AppNavigationLink
                        v-if="item.type === 'link'"
                        :href="item.href"
                        :label="item.label"
                        :active="isActive(item)"
                    />

                    <AppNavigationDropdown
                        v-else
                        :label="item.label"
                        :items="item.items"
                        :active="isActive(item)"
                        :current-url="currentUrl"
                    />
                </li>
            </ul>
        </div>
    </nav>
</template>
