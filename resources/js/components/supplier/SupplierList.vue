<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Package, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import AppDataTable from '@/components/AppDataTable.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';

const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, required: true },
    // Rows: { id, name, type, type_value, scope, edit_url|null, delete_url|null }
    suppliers: { type: Array, default: () => [] },
    // URL for the "New supplier" button; null hides it.
    createUrl: { type: String, default: null },
    emptyDescription: {
        type: String,
        default: 'No suppliers have been added yet.',
    },
});

const columns = [
    { key: 'name', label: 'Name', sortable: true },
    { key: 'type', label: 'Type', sortable: true },
    { key: 'scope', label: 'Owner', sortable: true },
];

const hasActions = props.suppliers.some(
    (supplier) => supplier.edit_url || supplier.delete_url,
);

// The supplier awaiting delete confirmation; null closes the dialog.
const supplierToDelete = ref(null);

const confirmDelete = (supplier) => {
    supplierToDelete.value = null;

    if (!supplier) {
        return;
    }

    router.delete(supplier.delete_url, { preserveScroll: true });
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <Heading :title="title" :description="description" />
            <Button v-if="createUrl && suppliers.length > 0" as-child>
                <Link :href="createUrl">
                    <Plus />
                    New supplier
                </Link>
            </Button>
        </div>

        <Empty
            v-if="suppliers.length === 0"
            class="rounded-[14px] border border-dashed border-border bg-muted/40"
        >
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Package />
                </EmptyMedia>
                <EmptyTitle>No suppliers yet</EmptyTitle>
                <EmptyDescription>{{ emptyDescription }}</EmptyDescription>
            </EmptyHeader>
            <EmptyContent v-if="createUrl">
                <Button as-child>
                    <Link :href="createUrl">
                        <Plus />
                        New supplier
                    </Link>
                </Button>
            </EmptyContent>
        </Empty>

        <AppDataTable
            v-else
            title="All suppliers"
            :description="description"
            count-label="suppliers"
            :columns="columns"
            :rows="suppliers"
            initial-sort-key="name"
        >
            <template #cell-name="{ row }">
                <Link
                    v-if="row.edit_url"
                    :href="row.edit_url"
                    class="font-medium text-primary hover:underline"
                >
                    {{ row.name }}
                </Link>
                <span v-else class="font-medium text-foreground">{{
                    row.name
                }}</span>
            </template>

            <template #cell-type="{ row }">
                <Badge variant="outline">
                    {{ row.type }}
                </Badge>
            </template>

            <template #cell-scope="{ row }">
                <Badge
                    :variant="
                        row.scope === 'Organisation' ? 'secondary' : 'outline'
                    "
                >
                    {{ row.scope }}
                </Badge>
            </template>

            <template v-if="hasActions" #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <template v-if="row.edit_url">
                        <Button variant="ghost" size="icon" as-child>
                            <Link
                                :href="row.edit_url"
                                :aria-label="`Edit ${row.name}`"
                            >
                                <Pencil class="size-4" />
                            </Link>
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="text-muted-foreground hover:text-destructive"
                            :aria-label="`Delete ${row.name}`"
                            @click="supplierToDelete = row"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </template>
                    <span v-else class="text-xs text-muted-foreground">—</span>
                </div>
            </template>
        </AppDataTable>

        <ConfirmDialog
            :open="supplierToDelete !== null"
            title="Delete supplier?"
            :description="
                supplierToDelete
                    ? `“${supplierToDelete.name}” will be removed. This cannot be undone.`
                    : ''
            "
            confirm-label="Delete"
            destructive
            :payload="supplierToDelete"
            @update:open="(open) => !open && (supplierToDelete = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
