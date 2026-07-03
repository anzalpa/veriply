<script setup lang="ts">
import { Check, ChevronRight, ChevronsUpDown, Moon, Plus, Sun } from '@lucide/vue';
import LetterChip from '@/components/LetterChip.vue';
import { useAppearance } from '@/composables/useAppearance';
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

type Props = {
    organization: string;
    company: string;
    license: string;
    user: User;
    organizations?: Array<{ id: string; name: string }>;
    companies?: Array<{ id: string; name: string }>;
    licenses?: Array<{ id: string; name: string }>;
};

const props = withDefaults(defineProps<Props>(), {
    organizations: () => [],
    companies: () => [],
    licenses: () => [],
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
</script>

<template>
    <header class="bg-card transition-colors">
        <div class="mx-auto flex h-[60px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <!-- Left: Logo + Breadcrumb (Org > Company > License) -->
            <div class="flex min-w-0 items-center gap-3.5">
                <!-- Logo -->
                <div class="flex items-center gap-2">
                    <div class="flex size-[30px] items-center justify-center rounded-lg bg-primary shadow-[0_2px_6px_rgba(13,148,136,0.35)]">
                        <Check class="size-4 text-primary-foreground" :stroke-width="2.6" />
                    </div>
                    <span class="text-[15.5px] font-bold tracking-tight text-foreground">Veriply</span>
                </div>

                <div class="h-[22px] w-px bg-border" />

                <!-- Breadcrumb: Organization > Company > License -->
                <nav class="flex min-w-0 items-center gap-0.5 text-sm" aria-label="Context breadcrumb">
                    <template v-for="(menu, index) in contextMenus" :key="menu.key">
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                class="flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-1 text-[13px] font-medium text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <LetterChip :name="props[menu.key]" />
                                <span>{{ props[menu.key] }}</span>
                                <ChevronsUpDown class="size-3.5 text-muted-foreground" />
                            </DropdownMenuTrigger>

                            <DropdownMenuContent align="start" class="w-60 rounded-[10px]">
                                <DropdownMenuLabel class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                                    {{ menu.label }}
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    v-for="item in props[menu.itemsKey]"
                                    :key="item.id"
                                    class="gap-2.5"
                                >
                                    <LetterChip :name="item.name" />
                                    <span class="flex-1">{{ item.name }}</span>
                                    <Check
                                        v-if="item.name === props[menu.key]"
                                        class="size-3.5 text-primary"
                                    />
                                </DropdownMenuItem>
                                <template v-if="props[menu.itemsKey].length === 0">
                                    <DropdownMenuItem disabled class="gap-2.5">
                                        <LetterChip :name="props[menu.key]" />
                                        {{ props[menu.key] }}
                                    </DropdownMenuItem>
                                </template>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem class="gap-2 text-muted-foreground focus:text-primary">
                                    <Plus class="size-4" />
                                    <span>Create new</span>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <ChevronRight
                            v-if="index < contextMenus.length - 1"
                            class="size-[13px] shrink-0 text-muted-foreground"
                        />
                    </template>
                </nav>
            </div>

            <!-- Right: Theme toggle + User -->
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    class="flex size-[34px] items-center justify-center rounded-[9px] border border-border bg-card text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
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

                    <DropdownMenuContent align="end" class="w-56 rounded-[10px]">
                        <DropdownMenuLabel>
                            <div class="flex flex-col space-y-1">
                                <p class="text-sm font-medium">{{ user.name }}</p>
                                <p class="text-xs text-muted-foreground">{{ user.email }}</p>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>Profile</DropdownMenuItem>
                        <DropdownMenuItem>Settings</DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem class="text-destructive">Log out</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>
