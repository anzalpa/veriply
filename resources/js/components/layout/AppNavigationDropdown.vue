<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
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

const open = ref(false);

/*
 * The menu opens on hover and closes on leaving it. The pointer has to
 * cross the gap between the trigger and the panel, so closing is held
 * briefly rather than firing the moment the trigger is left.
 */
const CLOSE_DELAY = 120;

let closeTimer = null;

const cancelClose = () => {
    if (closeTimer !== null) {
        clearTimeout(closeTimer);
        closeTimer = null;
    }
};

// Whether the pointer, rather than a click or a key, opened the menu.
// A hover-opened menu leaves the focus where it was: pulling it into the
// panel scrolls the page under the pointer, which moves the trigger out
// from under it and flickers the menu shut and open again.
const openedByHover = ref(false);

const openMenu = () => {
    cancelClose();

    if (!open.value) {
        openedByHover.value = true;
    }

    open.value = true;
};

const closeMenu = () => {
    cancelClose();
    closeTimer = setTimeout(() => {
        open.value = false;
    }, CLOSE_DELAY);
};

// Clicking or keying the trigger opens the menu to be used, so the focus
// belongs inside it.
const onTriggerActivate = () => {
    openedByHover.value = false;
};

const onOpenAutoFocus = (event) => {
    if (openedByHover.value) {
        event.preventDefault();
    }
};

// A menu the pointer opened is closed by the pointer leaving it, so
// there is nothing to hand the focus back to: putting it on the trigger
// would leave a focus ring around a menu the user has walked away from.
const onCloseAutoFocus = (event) => {
    if (openedByHover.value) {
        event.preventDefault();
    }
};

onBeforeUnmount(cancelClose);

const resolvedItems = computed(() =>
    props.items.map((item) => ({
        ...item,
        active: props.currentUrl.startsWith(item.href),
    })),
);
</script>

<template>
    <!-- Not modal: a modal menu locks the body scroll and blocks pointer
         events outside itself, so opening it shifts the page under the
         pointer and the nav flickers as the menu closes and reopens. -->
    <DropdownMenu v-model:open="open" :modal="false">
        <DropdownMenuTrigger
            :class="[
                'inline-flex cursor-pointer items-center gap-1.5 border-b-2 px-1 py-4 text-sm font-medium transition-colors duration-150 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
                active
                    ? 'border-primary text-foreground'
                    : 'border-transparent text-nav-menu hover:border-border hover:text-foreground',
            ]"
            @mouseenter="openMenu"
            @mouseleave="closeMenu"
            @pointerdown="onTriggerActivate"
            @keydown="onTriggerActivate"
        >
            <span>{{ label }}</span>
            <ChevronDown
                class="size-3.5 text-muted-foreground transition-transform duration-150"
                :class="open && 'rotate-180'"
            />
        </DropdownMenuTrigger>

        <DropdownMenuContent
            align="start"
            :side-offset="0"
            class="min-w-[200px] rounded-lg border border-border bg-popover p-1 shadow-md"
            @mouseenter="openMenu"
            @mouseleave="closeMenu"
            @open-auto-focus="onOpenAutoFocus"
            @close-auto-focus="onCloseAutoFocus"
        >
            <DropdownMenuItem
                v-for="item in resolvedItems"
                :key="item.href"
                as-child
                class="cursor-pointer rounded-md p-0"
            >
                <Link
                    :href="item.href"
                    :class="[
                        'flex w-full items-center gap-2.5 px-2.5 py-1.5 text-[13px]',
                        item.active
                            ? 'bg-primary/10 font-medium text-primary'
                            : 'text-foreground hover:bg-muted',
                    ]"
                >
                    <component
                        :is="item.icon"
                        v-if="item.icon"
                        :class="[
                            'size-4 shrink-0',
                            item.active
                                ? 'text-primary'
                                : 'text-muted-foreground',
                        ]"
                    />
                    {{ item.title }}
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
