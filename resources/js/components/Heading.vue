<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <h2
            class="flex items-center gap-2"
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium text-page-heading'
                    : 'text-xl font-semibold tracking-tight text-page-heading'
            "
        >
            <!-- Room for a letter chip in front of the title. -->
            <slot name="prefix" />
            {{ title }}
        </h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
