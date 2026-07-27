<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import OrganisationCompanyController from '@/actions/App/Http/Controllers/Admin/OrganisationCompanyController';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import AppDataTable from '@/components/AppDataTable.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import LetterChip from '@/components/LetterChip.vue';
import { Button } from '@/components/ui/button';
import OrganisationLayout from '@/layouts/OrganisationLayout.vue';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs = [
    { title: 'Organisations', href: OrganisationController.index.url() },
    {
        title: props.organisation.name,
        href: OrganisationController.show.url(props.organisation.id),
    },
    {
        title: 'Companies',
        href: OrganisationCompanyController.index.url(props.organisation.id),
    },
];

const columns = [
    { key: 'name', label: 'Name', sortable: true },
    { key: 'licenses_count', label: 'Licenses', sortable: true },
    { key: 'created_at', label: 'Created', sortable: true },
];

const formatDate = (date) => new Date(date).toLocaleDateString();
</script>

<template>
    <Head :title="`Companies - ${organisation.name}`" />

    <OrganisationLayout :organisation="organisation">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <div class="flex items-start justify-between">
                <Heading
                    title="Companies"
                    :description="`Companies under ${organisation.name}.`"
                />
                <Button as-child>
                    <Link
                        :href="
                            OrganisationCompanyController.create(
                                organisation.id,
                            )
                        "
                    >
                        <Plus />
                        New company
                    </Link>
                </Button>
            </div>

            <AppDataTable
                title="All companies"
                description="Each company holds its own licenses."
                count-label="companies"
                :columns="columns"
                :rows="companies"
                initial-sort-key="name"
                empty-message="No companies yet. Create the first one to get started."
            >
                <template #cell-name="{ row }">
                    <span class="flex items-center gap-2 font-semibold">
                        <LetterChip :name="row.name" :color="row.color" />
                        {{ row.name }}
                    </span>
                </template>

                <template #cell-created_at="{ row }">
                    <span class="text-muted-foreground tabular-nums">
                        {{ formatDate(row.created_at) }}
                    </span>
                </template>
            </AppDataTable>
        </div>
    </OrganisationLayout>
</template>
