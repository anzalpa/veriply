<script setup>
import { Link, router } from '@inertiajs/vue3';
import { MapPin, Pencil, Plus, Trash2 } from '@lucide/vue';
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
    // Rows: { id, name, scope, city, district, state, pincode, mobile,
    //         edit_url|null, delete_url|null }
    consignees: { type: Array, default: () => [] },
    // URL for the "New consignee" button; null hides it.
    createUrl: { type: String, default: null },
    emptyDescription: {
        type: String,
        default: 'No consignees have been added yet.',
    },
});

const columns = [
    { key: 'name', label: 'Name', sortable: true },
    { key: 'scope', label: 'Owner', sortable: true },
    { key: 'city', label: 'City', sortable: true },
    { key: 'district', label: 'District', sortable: true },
    { key: 'state', label: 'State', sortable: true },
    { key: 'pincode', label: 'Pincode' },
    { key: 'mobile', label: 'Mobile' },
];

const hasActions = props.consignees.some(
    (consignee) => consignee.edit_url || consignee.delete_url,
);

// The consignee awaiting delete confirmation; null closes the dialog.
const consigneeToDelete = ref(null);

const confirmDelete = (consignee) => {
    consigneeToDelete.value = null;

    if (!consignee) {
        return;
    }

    router.delete(consignee.delete_url, { preserveScroll: true });
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <Heading :title="title" :description="description" />
            <Button v-if="createUrl && consignees.length > 0" as-child>
                <Link :href="createUrl">
                    <Plus />
                    New consignee
                </Link>
            </Button>
        </div>

        <Empty
            v-if="consignees.length === 0"
            class="rounded-[14px] border border-dashed border-border bg-muted/40"
        >
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <MapPin />
                </EmptyMedia>
                <EmptyTitle>No consignees yet</EmptyTitle>
                <EmptyDescription>{{ emptyDescription }}</EmptyDescription>
            </EmptyHeader>
            <EmptyContent v-if="createUrl">
                <Button as-child>
                    <Link :href="createUrl">
                        <Plus />
                        New consignee
                    </Link>
                </Button>
            </EmptyContent>
        </Empty>

        <AppDataTable
            v-else
            title="All consignees"
            :description="description"
            count-label="consignees"
            :columns="columns"
            :rows="consignees"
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

            <template #cell-scope="{ row }">
                <Badge
                    :variant="
                        row.scope === 'Organisation' ? 'secondary' : 'outline'
                    "
                >
                    {{ row.scope }}
                </Badge>
            </template>

            <template #cell-district="{ row }">
                <span class="text-muted-foreground">{{
                    row.district ?? '—'
                }}</span>
            </template>

            <template #cell-mobile="{ row }">
                <span class="text-muted-foreground tabular-nums">
                    {{ row.mobile ?? '—' }}
                </span>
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
                            @click="consigneeToDelete = row"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </template>
                    <span v-else class="text-xs text-muted-foreground">—</span>
                </div>
            </template>
        </AppDataTable>

        <ConfirmDialog
            :open="consigneeToDelete !== null"
            title="Delete consignee?"
            :description="
                consigneeToDelete
                    ? `“${consigneeToDelete.name}” will be removed. This cannot be undone.`
                    : ''
            "
            confirm-label="Delete"
            destructive
            :payload="consigneeToDelete"
            @update:open="(open) => !open && (consigneeToDelete = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
