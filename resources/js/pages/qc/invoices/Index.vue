<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, FileText, X } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, reactive, watch } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes';
import { index as invoicesIndex } from '@/routes/qc/invoices';

const props = defineProps({
    // One page of invoices, newest first, as Laravel paginates them.
    invoices: { type: Object, required: true },
    // The filters the page was rendered with, read back into the form.
    filters: { type: Object, required: true },
    // Only the consignees this license has invoiced.
    consignees: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Invoices', href: invoicesIndex().url },
];

const form = reactive({
    invoice_no: props.filters.invoice_no ?? '',
    consignee_id: props.filters.consignee_id
        ? String(props.filters.consignee_id)
        : '',
    date: props.filters.date ?? '',
});

// No "all consignees" entry of its own: a combobox option may not carry an
// empty value, and clearing the filter is its own control beside the field.
const consigneeOptions = computed(() =>
    props.consignees.map((consignee) => ({
        value: String(consignee.id),
        label: consignee.name,
    })),
);

const hasFilters = computed(() =>
    Object.values(form).some((value) => value !== ''),
);

/**
 * Ask the server for the page these filters describe. Blank filters are
 * left out so the address bar reads as what is actually being filtered on,
 * and a changed filter always starts back at the first page.
 *
 * @param {number} page The page to land on.
 */
const load = (page = 1) => {
    const query = Object.fromEntries(
        Object.entries(form).filter(([, value]) => value !== ''),
    );

    if (page > 1) {
        query.page = page;
    }

    router.get(invoicesIndex().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

// Typing a number filters as it is typed, once the typing pauses; the
// pickers filter the moment they change.
watchDebounced(
    () => form.invoice_no,
    () => load(),
    { debounce: 350 },
);

watch(
    () => [form.consignee_id, form.date],
    () => load(),
);

const reset = () => {
    form.invoice_no = '';
    form.consignee_id = '';
    form.date = '';
};

const formatAmount = (value) =>
    Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
</script>

<template>
    <Head title="Invoices" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="Invoices"
            description="Every invoice recorded against your license, newest first. Open one to read the reports it carries."
        />

        <div class="rounded-xl border border-border bg-card p-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="space-y-1.5">
                    <Label for="invoice-no">Invoice number</Label>
                    <Input
                        id="invoice-no"
                        v-model="form.invoice_no"
                        placeholder="e.g. APB-101"
                    />
                </div>

                <div class="space-y-1.5">
                    <Label>Consignee</Label>
                    <div class="flex items-center gap-1">
                        <FormCombobox
                            v-model="form.consignee_id"
                            :options="consigneeOptions"
                            fuzzy
                            placeholder="All consignees"
                            search-placeholder="Search consignees..."
                            empty-text="No consignee matches."
                        />
                        <Button
                            v-if="form.consignee_id !== ''"
                            variant="ghost"
                            size="icon-sm"
                            class="shrink-0 text-muted-foreground hover:text-foreground active:scale-[0.97]"
                            aria-label="Show every consignee"
                            @click="form.consignee_id = ''"
                        >
                            <X class="size-3.5" />
                        </Button>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="date">Invoice date</Label>
                    <Input id="date" v-model="form.date" type="date" />
                </div>
            </div>

            <div v-if="hasFilters" class="mt-4 flex justify-end">
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground hover:text-foreground active:scale-[0.97]"
                    @click="reset"
                >
                    <X class="size-3.5" />
                    Clear filters
                </Button>
            </div>
        </div>

        <section
            class="overflow-hidden rounded-xl border border-border bg-card"
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Invoice</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Consignee</TableHead>
                        <TableHead class="text-right">Quantity</TableHead>
                        <TableHead class="text-right">Grand total</TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <TableRow
                        v-for="invoice in invoices.data"
                        :key="invoice.id"
                        class="cursor-pointer"
                        @click="router.visit(invoice.url)"
                    >
                        <TableCell class="font-medium">
                            <!-- The row is clickable for convenience; this
                                 link is what a keyboard reaches. -->
                            <Link
                                :href="invoice.url"
                                class="rounded-sm outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                {{ invoice.invoice_no }}
                            </Link>
                        </TableCell>
                        <TableCell class="whitespace-nowrap tabular-nums">
                            {{ invoice.date }}
                        </TableCell>
                        <TableCell>{{ invoice.consignee ?? '—' }}</TableCell>
                        <TableCell class="text-right tabular-nums">
                            {{ invoice.quantity }}
                        </TableCell>
                        <TableCell class="text-right tabular-nums">
                            ₹{{ formatAmount(invoice.grand_total) }}
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="invoices.data.length === 0">
                        <TableCell :colspan="5">
                            <Empty class="py-8 md:p-6">
                                <EmptyHeader>
                                    <FileText
                                        class="size-5 text-muted-foreground"
                                    />
                                    <EmptyDescription>
                                        {{
                                            hasFilters
                                                ? 'No invoice matches these filters.'
                                                : 'No invoices have been recorded against your license yet.'
                                        }}
                                    </EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <div
                v-if="invoices.total > 0"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-4 py-3 text-sm"
            >
                <span class="text-muted-foreground">
                    Showing {{ invoices.from }}–{{ invoices.to }} of
                    {{ invoices.total }}
                </span>

                <div class="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        class="active:scale-[0.97]"
                        :disabled="invoices.current_page === 1"
                        @click="load(invoices.current_page - 1)"
                    >
                        <ChevronLeft class="size-3.5" />
                        Previous
                    </Button>

                    <span class="text-muted-foreground tabular-nums">
                        {{ invoices.current_page }} / {{ invoices.last_page }}
                    </span>

                    <Button
                        variant="outline"
                        size="sm"
                        class="active:scale-[0.97]"
                        :disabled="invoices.current_page === invoices.last_page"
                        @click="load(invoices.current_page + 1)"
                    >
                        Next
                        <ChevronRight class="size-3.5" />
                    </Button>
                </div>
            </div>
        </section>
    </div>
</template>
