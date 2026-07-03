<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Link
        :href="href"
        :class="[
            'inline-flex items-center border-b-2 px-1 py-4 text-sm font-medium transition-colors duration-150',
            active
                ? 'border-primary text-foreground'
                : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground',
        ]"
    >
        {{ label }}
    </Link>
</template>
