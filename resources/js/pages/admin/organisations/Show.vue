<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import OrganisationLayout from '@/layouts/OrganisationLayout.vue';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
});

const breadcrumbs = [
    { title: 'Organisations', href: OrganisationController.index.url() },
    {
        title: props.organisation.name,
        href: OrganisationController.show.url(props.organisation.id),
    },
];

const formatDate = (date) =>
    new Date(date).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });

const initials = computed(() =>
    props.organisation.name
        .split(' ')
        .map((word) => word.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);
</script>

<template>
    <Head :title="organisation.name" />

    <OrganisationLayout :organisation="organisation">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="General"
                description="Overview of this organisation."
            />

            <section
                class="animate-in overflow-hidden rounded-[14px] border border-border bg-card shadow-sm duration-500 fill-mode-both fade-in slide-in-from-bottom-2"
            >
                <div
                    class="flex items-center gap-4 border-b border-border px-6 py-6"
                >
                    <div
                        class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-lg font-bold text-primary"
                    >
                        {{ initials }}
                    </div>

                    <div class="min-w-0">
                        <h2
                            class="truncate text-lg font-semibold tracking-tight text-foreground"
                        >
                            {{ organisation.name }}
                        </h2>
                        <p
                            class="mt-0.5 flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <CalendarDays class="size-3.5" />
                            Created {{ formatDate(organisation.created_at) }}
                        </p>
                    </div>

                    <Button variant="outline" class="ml-auto" as-child>
                        <Link
                            :href="OrganisationController.edit(organisation.id)"
                        >
                            <Pencil />
                            Edit
                        </Link>
                    </Button>
                </div>

                <div class="grid gap-6 px-6 py-5 sm:grid-cols-2">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            Organisation name
                        </p>
                        <p class="mt-1 text-sm font-semibold text-foreground">
                            {{ organisation.name }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            Last updated
                        </p>
                        <p class="mt-1 text-sm font-semibold text-foreground">
                            {{ formatDate(organisation.updated_at) }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </OrganisationLayout>
</template>
