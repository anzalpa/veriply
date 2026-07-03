<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <section class="rounded-2xl border border-dashed border-border bg-card p-8">
        <div class="max-w-2xl space-y-3">
            <p class="text-sm font-medium text-foreground">{{ title }}</p>
            <p class="text-sm leading-6 text-muted-foreground">
                {{ description }}
            </p>
        </div>
    </section>
</template>
