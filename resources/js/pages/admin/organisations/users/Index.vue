<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import OrganisationUserController from '@/actions/App/Http/Controllers/Admin/OrganisationUserController';
import AppDataTable from '@/components/AppDataTable.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import OrganisationLayout from '@/layouts/OrganisationLayout.vue';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
    users: {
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
        title: 'Users',
        href: OrganisationUserController.index.url(props.organisation.id),
    },
];

const columns = [
    { key: 'name', label: 'Name', sortable: true },
    { key: 'role', label: 'Role' },
    { key: 'company', label: 'Company' },
];

const roleLabels = {
    'organisation-admin': 'Organisation admin',
    'quality-controller': 'Quality controller',
};
</script>

<template>
    <Head :title="`Users - ${organisation.name}`" />

    <OrganisationLayout :organisation="organisation">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <div class="flex items-start justify-between">
                <Heading
                    title="Users"
                    :description="`Organisation admins and quality controllers of ${organisation.name}.`"
                />
                <Button as-child>
                    <Link
                        :href="
                            OrganisationUserController.create(organisation.id)
                        "
                    >
                        <Plus />
                        New user
                    </Link>
                </Button>
            </div>

            <AppDataTable
                title="All users"
                description="Organisation admins manage the whole organisation; quality controllers belong to a company."
                count-label="users"
                :columns="columns"
                :rows="users"
                initial-sort-key="name"
                empty-message="No users yet. Create the first one to get started."
            >
                <template #cell-name="{ row }">
                    <div class="flex items-center gap-3">
                        <Avatar class="size-9">
                            <AvatarFallback
                                class="bg-primary/10 text-sm font-semibold text-primary"
                            >
                                {{ row.name.charAt(0).toUpperCase() }}
                            </AvatarFallback>
                        </Avatar>

                        <div class="min-w-0">
                            <p class="truncate font-semibold text-foreground">
                                {{ row.name }}
                            </p>
                            <p class="truncate text-xs text-foreground/60">
                                {{ row.email }}
                            </p>
                        </div>
                    </div>
                </template>

                <template #cell-role="{ row }">
                    <Badge v-if="row.role" variant="secondary">
                        {{ roleLabels[row.role] ?? row.role }}
                    </Badge>
                    <span v-else class="text-muted-foreground">—</span>
                </template>

                <template #cell-company="{ row }">
                    <span class="text-muted-foreground">
                        {{ row.company ?? '—' }}
                    </span>
                </template>
            </AppDataTable>
        </div>
    </OrganisationLayout>
</template>
