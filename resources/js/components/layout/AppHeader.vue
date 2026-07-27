<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Check,
    ChevronRight,
    ChevronsUpDown,
    LogOut,
    Moon,
    Settings,
    Sun,
} from '@lucide/vue';
import LetterChip from '@/components/LetterChip.vue';
import { useAppearance } from '@/composables/useAppearance';
import { logout } from '@/routes';
import { general as settingsGeneral } from '@/routes/settings';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type User = {
    name: string;
    email: string;
    avatar: string | null;
    initials: string;
};

type ContextValue = {
    name: string;
    href?: string | null;
    // One of the App\Enums\ChipColor values; null tints the chip from the name.
    color?: string | null;
};

type ContextItem = {
    id: string | number;
    name: string;
    href?: string | null;
    color?: string | null;
};

type Props = {
    organization?: ContextValue | null;
    company?: ContextValue | null;
    license?: ContextValue | null;
    user: User;
    organizations?: ContextItem[];
    companies?: ContextItem[];
    licenses?: ContextItem[];
    showContextSwitchers?: boolean;
    // When false, the breadcrumb shows as plain text without the switcher
    // dropdown (e.g. quality controllers can't change org/company/license).
    switchable?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    organization: null,
    company: null,
    license: null,
    organizations: () => [],
    companies: () => [],
    licenses: () => [],
    showContextSwitchers: true,
    switchable: true,
});

const { resolvedAppearance, updateAppearance } = useAppearance();

const toggleTheme = () => {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
};

const contextMenus = [
    { key: 'organization', label: 'Organizations', itemsKey: 'organizations' },
    { key: 'company', label: 'Companies', itemsKey: 'companies' },
    { key: 'license', label: 'Licenses', itemsKey: 'licenses' },
] as const;

// Only show the context levels the current page provides, so the trail
// grows like a breadcrumb as the user drills into companies and licenses.
const visibleContextMenus = computed(() =>
    contextMenus.filter((menu) => Boolean(props[menu.key])),
);

// Clear all cached pages so the next user starts with fresh data.
const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <header class="bg-card transition-colors">
        <div
            class="mx-auto flex h-[60px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
        >
            <!-- Left: Logo + Breadcrumb (Org > Company > License) -->
            <div class="flex min-w-0 items-center gap-3.5">
                <!-- Logo: white silhouette in dark mode so the navy wordmark stays visible -->
                <img
                    src="/logo.png"
                    alt="Veriply"
                    class="h-10 w-auto dark:brightness-0 dark:invert"
                />

                <div
                    v-if="
                        showContextSwitchers && visibleContextMenus.length > 0
                    "
                    class="h-[26px] w-px bg-border"
                />

                <!-- Breadcrumb: Organization > Company > License -->
                <nav
                    v-if="
                        showContextSwitchers && visibleContextMenus.length > 0
                    "
                    class="flex min-w-0 items-center gap-0.5 text-sm"
                    aria-label="Context breadcrumb"
                >
                    <template
                        v-for="(menu, index) in visibleContextMenus"
                        :key="menu.key"
                    >
                        <div
                            class="flex items-center gap-0.5 rounded-md px-1 py-1 whitespace-nowrap"
                        >
                            <!-- Text navigates to the level's landing page, but
                                 stays a plain label when the trail is read-only. -->
                            <component
                                :is="
                                    switchable && props[menu.key]?.href
                                        ? Link
                                        : 'span'
                                "
                                :href="
                                    switchable && props[menu.key]?.href
                                        ? props[menu.key].href
                                        : undefined
                                "
                                class="flex items-center gap-2 rounded-md px-1 text-[13px] font-medium text-header-menu transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                :class="
                                    switchable && props[menu.key]?.href
                                        ? 'hover:text-foreground'
                                        : ''
                                "
                            >
                                <LetterChip
                                    :name="props[menu.key].name"
                                    :color="props[menu.key].color"
                                    size="md"
                                />
                                <span>{{ props[menu.key].name }}</span>
                            </component>

                            <!-- Chevron opens the switcher dropdown -->
                            <DropdownMenu v-if="switchable">
                                <DropdownMenuTrigger
                                    class="rounded-md p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    :aria-label="`Switch ${menu.label.toLowerCase()}`"
                                >
                                    <ChevronsUpDown class="size-3.5" />
                                </DropdownMenuTrigger>

                                <DropdownMenuContent
                                    align="start"
                                    class="w-60 rounded-[10px]"
                                >
                                    <DropdownMenuLabel
                                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                                    >
                                        {{ menu.label }}
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        v-for="item in props[menu.itemsKey]"
                                        :key="item.id"
                                        :as-child="Boolean(item.href)"
                                        class="gap-2.5"
                                    >
                                        <component
                                            :is="item.href ? Link : 'div'"
                                            :href="item.href ?? undefined"
                                            class="flex w-full cursor-pointer items-center gap-2.5"
                                        >
                                            <LetterChip
                                                :name="item.name"
                                                :color="item.color"
                                                size="md"
                                            />
                                            <span class="flex-1">{{
                                                item.name
                                            }}</span>
                                            <Check
                                                v-if="
                                                    item.name ===
                                                    props[menu.key]?.name
                                                "
                                                class="size-3.5 text-primary"
                                            />
                                        </component>
                                    </DropdownMenuItem>
                                    <template
                                        v-if="props[menu.itemsKey].length === 0"
                                    >
                                        <DropdownMenuItem
                                            disabled
                                            class="gap-2.5"
                                        >
                                            <LetterChip
                                                :name="props[menu.key].name"
                                                :color="props[menu.key].color"
                                                size="md"
                                            />
                                            {{ props[menu.key].name }}
                                        </DropdownMenuItem>
                                    </template>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>

                        <ChevronRight
                            v-if="index < visibleContextMenus.length - 1"
                            class="size-[13px] shrink-0 text-muted-foreground"
                        />
                    </template>
                </nav>
            </div>

            <!-- Right: Theme toggle + User -->
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    class="flex size-[34px] items-center justify-center rounded-[9px] border border-border bg-card text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label="Toggle theme"
                    @click="toggleTheme"
                >
                    <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
                    <Moon v-else class="size-4" />
                </button>

                <DropdownMenu>
                    <DropdownMenuTrigger
                        class="flex items-center gap-2 rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <div
                            class="flex size-8 items-center justify-center rounded-full border border-primary/30 bg-primary/10 text-xs font-semibold text-primary transition-all hover:ring-2 hover:ring-ring/40"
                        >
                            <span v-if="!user.avatar">{{ user.initials }}</span>
                            <img
                                v-else
                                :src="user.avatar"
                                :alt="user.name"
                                class="size-full rounded-full object-cover"
                            />
                        </div>
                    </DropdownMenuTrigger>

                    <DropdownMenuContent
                        align="end"
                        class="w-56 rounded-[10px]"
                    >
                        <DropdownMenuLabel>
                            <div class="flex flex-col space-y-1">
                                <p class="text-sm font-medium">
                                    {{ user.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ user.email }}
                                </p>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem :as-child="true">
                            <Link
                                class="block w-full cursor-pointer"
                                :href="settingsGeneral()"
                                prefetch
                            >
                                <Settings class="mr-2 size-4" />
                                Settings
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            :as-child="true"
                            class="text-destructive"
                        >
                            <Link
                                class="block w-full cursor-pointer"
                                :href="logout()"
                                as="button"
                                data-test="logout-button"
                                @click="handleLogout"
                            >
                                <LogOut class="mr-2 size-4" />
                                Log out
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>
