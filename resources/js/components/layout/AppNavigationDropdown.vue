<script setup>
import { computed } from 'vue';
import { ChevronDown } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    items: {
        type: Array,
        default: () => [],
    },
    active: {
        type: Boolean,
        default: false,
    },
    currentUrl: {
        type: String,
        required: true,
    },
});

const resolvedItems = computed(() =>
    props.items.map((item) => ({
        ...item,
        active: props.currentUrl.startsWith(item.href),
    })),
);
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger
            :class="[
                'inline-flex items-center gap-1.5 border-b-2 px-1 py-4 text-sm font-medium transition-colors duration-150 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
                active
                    ? 'border-primary text-foreground'
                    : 'border-transparent text-nav-menu hover:border-border hover:text-foreground',
            ]"
        >
            <span>{{ label }}</span>
            <ChevronDown class="size-3.5 text-muted-foreground" />
        </DropdownMenuTrigger>

        <DropdownMenuContent
            align="start"
            :side-offset="4"
            class="min-w-[230px] rounded-[10px] border border-border bg-popover p-1 shadow-lg"
        >
            <DropdownMenuItem
                v-for="item in resolvedItems"
                :key="item.href"
                as-child
                class="rounded-[7px] p-0"
            >
                <Link
                    :href="item.href"
                    :class="[
                        'block w-full px-2.5 py-2',
                        item.active ? 'bg-primary/10' : 'hover:bg-muted',
                    ]"
                >
                    <div class="w-full">
                        <span
                            :class="[
                                'block text-[13px] font-semibold',
                                item.active
                                    ? 'text-primary'
                                    : 'text-foreground',
                            ]"
                        >
                            {{ item.title }}
                        </span>
                        <span
                            v-if="item.description"
                            class="mt-px block text-xs text-muted-foreground"
                        >
                            {{ item.description }}
                        </span>
                    </div>
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
