<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash } from '@lucide/vue';
import { ref } from 'vue';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import AppDataTable from '@/components/AppDataTable.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import LetterChip from '@/components/LetterChip.vue';
import { Button } from '@/components/ui/button';

defineProps({
    organisations: {
        type: Array,
        default: () => [],
    },
});

const columns = [
    { key: 'name', label: 'Name', sortable: true },
    { key: 'companies_count', label: 'Companies', sortable: true },
    { key: 'admins_count', label: 'Admins', sortable: true },
    { key: 'created_at', label: 'Created', sortable: true },
];

const formatDate = (date) => new Date(date).toLocaleDateString();

// The organisation awaiting delete confirmation; null closes the dialog.
const organisationToDelete = ref(null);

const confirmDelete = (organisation) => {
    organisationToDelete.value = null;

    if (!organisation) {
        return;
    }

    router.delete(OrganisationController.destroy.url(organisation.id));
};
</script>

<template>
    <Head title="Organisations" />

    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <Heading
                title="Organisations"
                description="Manage organisations and their organisation admins."
            />
            <Button as-child>
                <Link :href="OrganisationController.create()">
                    <Plus />
                    New organisation
                </Link>
            </Button>
        </div>

        <AppDataTable
            title="All organisations"
            description="Click an organisation to see its companies and users."
            count-label="organisations"
            :columns="columns"
            :rows="organisations"
            initial-sort-key="name"
            empty-message="No organisations yet. Create the first one to get started."
        >
            <template #cell-name="{ row }">
                <Link
                    :href="OrganisationController.show(row.id)"
                    class="flex items-center gap-2 font-semibold text-primary hover:underline"
                >
                    <LetterChip :name="row.name" :color="row.color" />
                    {{ row.name }}
                </Link>
            </template>

            <template #cell-created_at="{ row }">
                <span class="text-muted-foreground tabular-nums">
                    {{ formatDate(row.created_at) }}
                </span>
            </template>

            <template #actions="{ row }">
                <div class="flex justify-end gap-1">
                    <Button variant="ghost" size="icon-sm" as-child>
                        <Link
                            :href="OrganisationController.edit(row.id)"
                            :aria-label="`Edit ${row.name}`"
                        >
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="text-destructive hover:text-destructive"
                        :aria-label="`Delete ${row.name}`"
                        @click="organisationToDelete = row"
                    >
                        <Trash />
                    </Button>
                </div>
            </template>
        </AppDataTable>

        <ConfirmDialog
            :open="organisationToDelete !== null"
            title="Delete organisation?"
            :description="
                organisationToDelete
                    ? `“${organisationToDelete.name}” will be removed, along with its companies and licenses. This cannot be undone.`
                    : ''
            "
            confirm-label="Delete"
            destructive
            :payload="organisationToDelete"
            @update:open="(open) => !open && (organisationToDelete = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
