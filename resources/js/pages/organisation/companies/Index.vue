<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Building2, KeyRound, Pencil, Plus } from '@lucide/vue';
import CompanyController from '@/actions/App/Http/Controllers/Organisation/CompanyController';
import Heading from '@/components/Heading.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { index as companyLicenses } from '@/routes/company/licenses';

defineProps({
    organisation: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Company" />

    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <Heading
                title="Company"
                :description="`Companies in ${organisation.name} organisation.`"
            />
            <Button as-child>
                <Link :href="CompanyController.create()">
                    <Plus />
                    New company
                </Link>
            </Button>
        </div>

        <div
            v-if="companies.length > 0"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="company in companies"
                :key="company.id"
                class="group relative rounded-[14px] border border-border bg-card p-5 shadow-sm transition-colors hover:border-primary/40 hover:shadow-md"
            >
                <!-- Whole tile opens the company's licenses (company room) -->
                <Link
                    :href="companyLicenses(company.id)"
                    class="absolute inset-0 rounded-[14px] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :aria-label="`Open ${company.name}`"
                />

                <!-- Edit pencil sits above the tile link -->
                <Link
                    :href="CompanyController.edit(company.id)"
                    class="absolute top-3 right-3 z-10 inline-flex size-7 items-center justify-center rounded-md text-muted-foreground opacity-0 transition-colors group-hover:opacity-100 hover:bg-muted hover:text-foreground focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label="Edit company"
                >
                    <Pencil class="size-4" />
                </Link>

                <div
                    class="pointer-events-none relative z-0 flex items-center gap-3 pr-8"
                >
                    <Avatar class="size-11 rounded-xl">
                        <AvatarFallback
                            class="rounded-xl bg-primary/10 text-base font-bold text-primary"
                        >
                            {{ company.name.charAt(0).toUpperCase() }}
                        </AvatarFallback>
                    </Avatar>

                    <div class="min-w-0">
                        <h2
                            class="truncate text-[15px] font-semibold tracking-tight text-foreground"
                        >
                            {{ company.name }}
                        </h2>
                        <p
                            class="mt-0.5 flex items-center gap-1.5 text-[13px] text-muted-foreground"
                        >
                            <KeyRound class="size-3.5" />
                            {{ company.licenses_count }}
                            {{
                                company.licenses_count === 1
                                    ? 'license'
                                    : 'licenses'
                            }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <Empty
            v-else
            class="rounded-[14px] border border-dashed border-border bg-muted/40"
        >
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Building2 />
                </EmptyMedia>
                <EmptyTitle>No companies yet</EmptyTitle>
                <EmptyDescription>
                    {{ organisation.name }} has no companies yet. Create the
                    first one to get started.
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    </div>
</template>
