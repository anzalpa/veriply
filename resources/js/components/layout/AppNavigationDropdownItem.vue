<script setup>
import { Check } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';

defineProps({
    href: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    active: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <DropdownMenuItem as-child>
        <Link
            :href="href"
            class="flex items-start gap-3 rounded-md px-3 py-3 transition-colors outline-none focus-visible:bg-muted"
        >
            <div
                :class="[
                    'mt-0.5 flex size-5 items-center justify-center rounded-full border text-[10px]',
                    active
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border bg-background text-transparent',
                ]"
            >
                <Check class="size-3" />
            </div>

            <div class="min-w-0 space-y-1">
                <p class="text-sm font-medium text-foreground">
                    {{ title }}
                </p>
                <p class="text-xs leading-5 text-muted-foreground">
                    {{ description }}
                </p>
            </div>
        </Link>
    </DropdownMenuItem>
</template>
