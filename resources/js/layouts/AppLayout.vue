<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppHeader from '@/components/layout/AppHeader.vue';
import AppNavigation from '@/components/layout/AppNavigation.vue';

type Props = {
    organization?: string;
    company?: string;
    license?: string;
};

const props = withDefaults(defineProps<Props>(), {
    organization: 'Anzal',
    company: 'Test app',
    license: 'main',
});

const page = usePage();

// Dummy user data
const user = {
    name: 'Anzal',
    email: 'anzal@example.com',
    avatar: null,
    initials: 'A',
};

// Sample organizations
const organizations = [
    { id: '1', name: 'Anzal' },
    { id: '2', name: 'Acme Corporation' },
    { id: '3', name: 'Tech Solutions Ltd' },
    { id: '4', name: 'Global Enterprises' },
];

// Sample companies
const companies = [
    { id: '1', name: 'Test app' },
    { id: '2', name: 'Production app' },
    { id: '3', name: 'Development app' },
    { id: '4', name: 'Staging app' },
];

// Sample licenses
const licenses = [
    { id: '1', name: 'main' },
    { id: '2', name: 'IS 303' },
    { id: '3', name: 'IS 404' },
    { id: '4', name: 'IS 505' },
];
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <!-- Top Header Row: Logo + Org/Company/License + Avatar -->
        <AppHeader
            :organization="organization"
            :company="company"
            :license="license"
            :user="user"
            :organizations="organizations"
            :companies="companies"
            :licenses="licenses"
        />

        <!-- Navigation Menu Row -->
        <AppNavigation />

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col bg-white p-[5px] pt-0">
            <main class="flex flex-1 flex-col rounded-lg border bg-background px-4 pb-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-7xl pt-6 pb-6">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Footer -->
        <footer class="shrink-0 bg-white px-4 py-3 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl text-center text-sm text-muted-foreground">
                <p>© 2026 Laravel · Crafted by Artisans</p>
            </div>
        </footer>
    </div>
</template>
