<script setup lang="ts">
// Layout for authentication pages (login, password reset, etc.). Pages pass
// `title` and `description` through their layout options.
import { Toaster } from '@/components/ui/sonner';

withDefaults(
    defineProps<{
        title?: string | null;
        description?: string | null;
    }>(),
    {
        title: null,
        description: null,
    },
);
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center bg-background px-4 py-12"
    >
        <Toaster />

        <main
            class="w-full max-w-md animate-in duration-500 fill-mode-both fade-in slide-in-from-bottom-2 motion-reduce:animate-none"
        >
            <div
                class="rounded-xl border border-border bg-card px-6 py-8 shadow-sm sm:px-8"
            >
                <!-- logo.png is the transparent cut of icon.png; the navy
                     wordmark needs a white plate to stay readable in dark mode. -->
                <div class="mb-6 flex justify-center">
                    <img
                        src="/logo.png"
                        alt="Veriply"
                        class="h-11 w-auto dark:rounded-lg dark:bg-white dark:px-3 dark:py-1.5"
                    />
                </div>

                <header v-if="title" class="mb-6 text-center">
                    <h1
                        class="text-xl font-semibold tracking-tight text-balance text-foreground"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-1.5 text-sm text-pretty text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </header>

                <slot />
            </div>
        </main>

        <footer class="mt-8 text-center text-xs text-muted-foreground">
            © 2026 Veriply · Quality compliance records
        </footer>
    </div>
</template>
