<script setup>
import { ChevronRight } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import Button from '@/components/ui/button/Button.vue';
import { dashboard } from '@/routes';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    buttonLabel: {
        type: String,
        default: '',
    },
    breadcrumbCurrent: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['action']);
</script>

<template>
    <div
        class="flex flex-col gap-4 border-b border-border pb-5 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="space-y-2">
            <!-- Breadcrumb -->
            <nav
                v-if="breadcrumbCurrent"
                class="flex items-center gap-1.5 text-[12.5px]"
                aria-label="Breadcrumb"
            >
                <Link
                    :href="dashboard()"
                    class="text-muted-foreground transition-colors hover:text-foreground"
                >
                    Dashboard
                </Link>
                <ChevronRight class="size-[11px] text-muted-foreground" />
                <span class="text-muted-foreground">Reports</span>
                <ChevronRight class="size-[11px] text-muted-foreground" />
                <span class="font-medium text-foreground">{{
                    breadcrumbCurrent
                }}</span>
            </nav>

            <h1 class="text-[22px] font-bold tracking-tight text-foreground">
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="max-w-3xl text-sm leading-6 text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>

        <Button
            v-if="buttonLabel"
            class="shadow-[0_2px_8px_rgba(13,148,136,0.35)] sm:self-start"
            @click="emit('action')"
        >
            {{ buttonLabel }}
        </Button>
    </div>
</template>
