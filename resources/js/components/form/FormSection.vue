<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    learnMoreHref?: string;
};

defineProps<Props>();
</script>

<template>
    <section class="rounded-xl border bg-card p-6 shadow-sm">
        <!-- Section Header -->
        <div class="mb-6 space-y-1">
            <h3 class="text-base font-semibold">{{ title }}</h3>
            <div
                v-if="description || learnMoreHref"
                class="flex items-center gap-1 text-sm text-muted-foreground"
            >
                <p v-if="description">{{ description }}</p>
                <a
                    v-if="learnMoreHref"
                    :href="learnMoreHref"
                    class="font-medium text-primary hover:underline"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Learn more
                </a>
            </div>
        </div>

        <!-- Section Content -->
        <div class="space-y-6">
            <slot />
        </div>
    </section>
</template>
