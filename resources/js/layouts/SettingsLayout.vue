<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const settingsItems = [
    { label: 'General', href: '/settings/general' },
    { label: 'Profile', href: '/settings/profile' },
    { label: 'Appearance', href: '/settings/appearance' },
    { label: 'Security', href: '/settings/security' },
];

const isActive = (href: string) => {
    return window.location.pathname === href;
};
</script>

<template>
    <div class="flex gap-6">
        <aside class="w-48 shrink-0">
            <nav class="space-y-1">
                <h2 class="mb-3 px-3 text-sm font-semibold text-foreground">Settings</h2>
                <Link
                    v-for="item in settingsItems"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'block rounded-md px-3 py-2 text-sm font-medium transition-colors',
                        isActive(item.href)
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                    ]"
                >
                    {{ item.label }}
                </Link>
            </nav>
        </aside>
        <main class="min-w-0 flex-1">
            <slot />
        </main>
    </div>
</template>
