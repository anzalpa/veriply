<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
</script>

<template>
    <Head title="Appearance settings" />

    <SettingsLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-semibold text-foreground">Appearance</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Update the appearance settings for your account
                </p>
            </div>
            <AppearanceTabs />
        </div>
    </SettingsLayout>
</template>
