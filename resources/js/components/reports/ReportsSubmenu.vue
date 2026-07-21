<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    title: {
        type: String,
        default: 'Reports',
    },
    orientation: {
        type: String,
        default: 'vertical',
    },
});

const page = usePage();

const currentUrl = computed(() => page.url);

const isActive = (item) =>
    item.exact
        ? currentUrl.value === item.href
        : currentUrl.value === item.href ||
          currentUrl.value.startsWith(item.href);

const containerClass = computed(() => {
    return props.orientation === 'horizontal'
        ? 'flex flex-wrap gap-2'
        : 'space-y-0.5';
});

const linkClass = (item) => {
    const base =
        'block rounded-lg px-3 py-[7px] text-[13.5px] font-medium transition-colors duration-150';

    if (props.orientation === 'horizontal') {
        return [
            base,
            isActive(item)
                ? 'bg-primary text-primary-foreground'
                : 'border border-border bg-background text-muted-foreground hover:bg-muted hover:text-foreground',
        ];
    }

    return [
        base,
        isActive(item)
            ? 'bg-primary/10 font-semibold text-primary'
            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
    ];
};
</script>

<template>
    <nav class="space-y-2" :aria-label="title || 'Submenu'">
        <h2
            v-if="title"
            class="px-3 text-[11.5px] font-semibold tracking-wider text-muted-foreground uppercase"
        >
            {{ title }}
        </h2>

        <div :class="containerClass">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                :class="linkClass(item)"
            >
                {{ item.title }}
            </Link>
        </div>
    </nav>
</template>
