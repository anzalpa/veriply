<script setup>
import Badge from '@/components/ui/badge/Badge.vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
});

const badgeClassMap = {
    Passed: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
    Failed: 'border-destructive/20 bg-destructive/10 text-destructive',
    Pending:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
};
</script>

<template>
    <Badge
        variant="outline"
        :class="
            badgeClassMap[status] || 'border-border bg-muted text-foreground'
        "
    >
        {{ status }}
    </Badge>
</template>
