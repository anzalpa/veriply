<script setup lang="ts">
import { Info, AlertCircle, CheckCircle, AlertTriangle } from '@lucide/vue';
import { computed } from 'vue';

type Variant = 'info' | 'success' | 'warning' | 'error';

type Props = {
    variant?: Variant;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'info',
});

const variantClasses = computed(() => {
    const variants: Record<Variant, { container: string; icon: string }> = {
        info: {
            container: 'bg-primary/5 border-primary/20 text-foreground',
            icon: 'text-primary',
        },
        success: {
            container: 'bg-green-50 border-green-200 text-green-900',
            icon: 'text-green-600',
        },
        warning: {
            container: 'bg-yellow-50 border-yellow-200 text-yellow-900',
            icon: 'text-yellow-600',
        },
        error: {
            container:
                'bg-destructive/5 border-destructive/20 text-destructive',
            icon: 'text-destructive',
        },
    };
    return variants[props.variant];
});

const IconComponent = computed(() => {
    const icons: Record<Variant, typeof Info> = {
        info: Info,
        success: CheckCircle,
        warning: AlertTriangle,
        error: AlertCircle,
    };
    return icons[props.variant];
});
</script>

<template>
    <div
        :class="[
            'flex gap-3 rounded-md border p-3 text-sm',
            variantClasses.container,
        ]"
        role="status"
    >
        <component
            :is="IconComponent"
            :class="['mt-0.5 size-4 shrink-0', variantClasses.icon]"
        />
        <div class="flex-1">
            <slot />
        </div>
    </div>
</template>
