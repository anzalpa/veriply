<script setup>
import { useHttp } from '@inertiajs/vue3';
import { IndianRupee, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import InfoBanner from '@/components/form/InfoBanner.vue';
import InputError from '@/components/InputError.vue';
import ConsigneeSheet from '@/components/qc/book-keep/ConsigneeSheet.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as invoiceStore } from '@/routes/qc/book-keep/invoices';

const props = defineProps({
    // The next sequential invoice number suggested from the license
    // pattern; null when the license has no pattern set.
    nextInvoiceNumber: { type: String, default: null },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
    // The values read from an uploaded invoice PDF, or null when the
    // invoice is being typed in from scratch.
    initial: { type: Object, default: null },
    // The consignee named on the uploaded PDF, used to prefill the new
    // consignee sheet when no existing consignee matched it.
    consigneeDraft: { type: Object, default: null },
    // Names the uploaded PDF waiting on the server, so it can be kept
    // with the invoice once this form is saved.
    upload: { type: String, default: null },
});

const emit = defineEmits(['saved']);

const emptyItem = () => ({
    dimension_id: '',
    quantity: '',
    square_meter: '',
    rate: '',
});

// A line read from the PDF: its figures are the ones printed on the
// invoice, so they stand until edited.
const parsedItem = (item) => ({
    dimension_id: item.dimension_id === null ? '' : String(item.dimension_id),
    quantity: String(item.quantity),
    square_meter: String(item.square_meter),
    rate: String(item.rate),
});

// Per line, whether its square meter is a figure of its own — read from
// the invoice or typed in — and so must not be recalculated from the
// dimension and quantity. Kept alongside the lines rather than inside
// them so this form-only state is never submitted.
const keepsSquareMeter = ref(
    props.initial
        ? props.initial.items.map(() => true)
        : Array.from({ length: 8 }, () => false),
);

const http = useHttp({
    consignee_id:
        props.initial?.consignee_id == null
            ? ''
            : String(props.initial.consignee_id),
    date: props.initial?.date ?? '',
    // Pre-filled from the PDF, or with the next number from the license
    // pattern; editable either way.
    invoice_no: props.initial?.invoice_no ?? props.nextInvoiceNumber ?? '',
    tax: props.initial?.tax ?? '',
    // Start with eight blank lines so common invoices need no extra clicks.
    items: props.initial
        ? props.initial.items.map(parsedItem)
        : Array.from({ length: 8 }, emptyItem),
    // A name rather than the file itself: sending the PDF here would make
    // the request multipart, and the line items do not survive that
    // encoding (every field becomes an item of its own).
    upload: props.upload,
});

// Locally managed so a consignee created in the sheet appears immediately.
const consigneeOptions = ref(
    props.consignees.map((consignee) => ({
        value: String(consignee.id),
        label: consignee.name,
    })),
);

const isConsigneeSheetOpen = ref(false);

// The invoice named a consignee that is not on record yet, so the user
// has to pick one or create it from the parsed details.
const isConsigneeUnmatched = computed(
    () => props.consigneeDraft !== null && http.consignee_id === '',
);

const onConsigneeCreated = (consignee) => {
    consigneeOptions.value.push({
        value: String(consignee.id),
        label: consignee.name,
    });
    http.consignee_id = String(consignee.id);
};

// Sizes are labelled the way invoices print them: thickness in mm and
// the sheet size in meters, e.g. "6MM 2.44X1.22".
const metres = (mm) => Number((mm / 1000).toFixed(2));

const dimensionOptions = computed(() =>
    props.dimensions.map((dimension) => ({
        value: String(dimension.id),
        label: `${Number(dimension.thickness_mm)}MM ${metres(dimension.length_mm)}X${metres(dimension.width_mm)}`,
    })),
);

const dimensionById = (id) =>
    props.dimensions.find((dimension) => String(dimension.id) === String(id));

// Refill the line's square meter from its dimension and quantity; the
// value stays editable for invoices that print a different figure.
const syncSquareMeter = (item, index) => {
    if (keepsSquareMeter.value[index]) {
        return;
    }

    const dimension = dimensionById(item.dimension_id);
    const quantity = Number(item.quantity) || 0;

    if (!dimension || quantity <= 0) {
        item.square_meter = '';

        return;
    }

    const sheetArea =
        (dimension.length_mm / 1000) * (dimension.width_mm / 1000);
    item.square_meter = String(
        Math.round(sheetArea * quantity * 10000) / 10000,
    );
};

const itemAmount = (item) =>
    Math.round(
        (Number(item.square_meter) || 0) * (Number(item.rate) || 0) * 100,
    ) / 100;

const taxableAmount = computed(() =>
    http.items.reduce((sum, item) => sum + itemAmount(item), 0),
);

// The GST slabs used in India. The chosen rate fills the tax field,
// which stays editable for rounded or odd invoices.
const taxRates = ['0', '5', '12', '18', '28'];

// The slab the tax on an uploaded invoice was charged at, so the picker
// shows what the PDF actually says. Invoices that do not sit on a slab
// fall back to the default without touching the parsed tax.
const parsedTaxRate = () => {
    const amount = Number(props.initial.amount) || 0;
    const rate =
        amount > 0 ? (Number(props.initial.tax) / amount) * 100 : Number.NaN;

    return taxRates.find((slab) => Math.abs(rate - Number(slab)) < 0.5) ?? '18';
};

const taxRate = ref(props.initial ? parsedTaxRate() : '18');

// The tax read from the PDF is the invoice's own figure, so it holds
// until the user picks a different slab.
const isTaxOverridden = ref(props.initial !== null);

watch(
    [taxableAmount, taxRate],
    () => {
        if (!isTaxOverridden.value) {
            http.tax = (
                Math.round(taxableAmount.value * Number(taxRate.value)) / 100
            ).toFixed(2);
        }
    },
    { immediate: true },
);

const onTaxRateChange = (value) => {
    taxRate.value = value;
    isTaxOverridden.value = false;
};

// The grand total rounded to the nearest rupee, with the round-off
// adjustment that produced it (positive when rounded up).
const grandTotal = computed(() =>
    Math.round(taxableAmount.value + (Number(http.tax) || 0)),
);

const roundOff = computed(
    () => grandTotal.value - (taxableAmount.value + (Number(http.tax) || 0)),
);

const formatAmount = (value) =>
    Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const addItem = () => {
    http.items.push(emptyItem());
    keepsSquareMeter.value.push(false);
};

const removeItem = (index) => {
    http.items.splice(index, 1);
    keepsSquareMeter.value.splice(index, 1);
};

// Drop the up/down spinner buttons from number inputs.
const noSpinner =
    '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';

// Cell inputs blend into the grid so the table reads like a spreadsheet:
// no border or focus ring of their own, and no number spinners.
const cellInputClass = `h-10 w-full rounded-none border-0 bg-transparent shadow-none focus-visible:border-0 focus-visible:ring-0 focus-visible:outline-none ${noSpinner}`;

const submit = () => {
    // Drop rows left completely blank so the eight default lines don't each
    // trigger a validation error; keep one row to edit if all are empty.
    const filledIndexes = http.items
        .map((item, index) => ({ item, index }))
        .filter(
            ({ item }) =>
                item.dimension_id ||
                item.quantity ||
                item.square_meter ||
                item.rate,
        );

    http.items =
        filledIndexes.length > 0
            ? filledIndexes.map(({ item }) => item)
            : [emptyItem()];
    keepsSquareMeter.value =
        filledIndexes.length > 0
            ? filledIndexes.map(({ index }) => keepsSquareMeter.value[index])
            : [false];

    http.post(invoiceStore.url(), {
        onSuccess: (data) => {
            emit('saved', data.invoice);
        },
    });
};
</script>

<template>
    <form novalidate class="space-y-6" @submit.prevent="submit">
        <!-- A saved invoice that came back rejected: the individual fields
             carry their own messages, but line item errors are easy to miss
             in the grid, so the reasons are listed here too. -->
        <InfoBanner v-if="http.hasErrors" variant="error">
            The invoice could not be saved.
            <ul class="mt-1 list-inside list-disc">
                <li v-for="(message, field) in http.errors" :key="field">
                    {{ message }}
                </li>
            </ul>
        </InfoBanner>

        <!-- Invoice header: date, consignee and invoice number. -->
        <div
            class="grid gap-6 rounded-xl border border-border bg-card p-5 sm:grid-cols-[12rem_1fr_14rem]"
        >
            <div class="space-y-2">
                <Label for="manual-invoice-date">Date</Label>
                <Input
                    id="manual-invoice-date"
                    v-model="http.date"
                    type="date"
                    required
                />
                <InputError :message="http.errors.date" />
            </div>

            <div class="space-y-2">
                <Label>Consignee (Ship to)</Label>
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <FormCombobox
                            v-model="http.consignee_id"
                            :options="consigneeOptions"
                            placeholder="Select consignee"
                            search-placeholder="Search consignees..."
                            empty-text="No consignee found."
                        />
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="New consignee"
                        title="New consignee"
                        @click="isConsigneeSheetOpen = true"
                    >
                        <Plus class="size-4" />
                    </Button>
                </div>
                <p
                    v-if="isConsigneeUnmatched"
                    class="text-sm text-muted-foreground"
                >
                    {{ consigneeDraft.name }} is not on record yet. Pick the
                    matching consignee, or add it with the
                    <span class="font-medium text-foreground">+</span> button.
                </p>
                <InputError :message="http.errors.consignee_id" />
            </div>

            <div class="space-y-2">
                <Label for="manual-invoice-no">Invoice number</Label>
                <Input
                    id="manual-invoice-no"
                    v-model="http.invoice_no"
                    type="text"
                    required
                />
                <InputError :message="http.errors.invoice_no" />
            </div>
        </div>

        <!-- Line items as a spreadsheet-style grid. -->
        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr
                        class="divide-x divide-border border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground"
                    >
                        <th class="w-56 px-3 py-2 text-left">Dimension</th>
                        <th class="w-28 px-3 py-2 text-right">Quantity</th>
                        <th class="w-36 px-3 py-2 text-right">Square meter</th>
                        <th class="w-36 px-3 py-2 text-right">Rate / m²</th>
                        <th class="px-3 py-2 text-right">Amount</th>
                        <th class="w-12 px-3 py-2" />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(item, index) in http.items"
                        :key="index"
                        class="divide-x divide-border border-b border-border last:border-b-0"
                    >
                        <td class="p-0 align-top">
                            <FormCombobox
                                :model-value="item.dimension_id"
                                :options="dimensionOptions"
                                fuzzy
                                placeholder="Select dimension"
                                search-placeholder="Search e.g. 6mm..."
                                empty-text="No dimension found."
                                :trigger-class="cellInputClass"
                                @update:model-value="
                                    (value) => {
                                        item.dimension_id = value;
                                        syncSquareMeter(item, index);
                                    }
                                "
                            />
                            <InputError
                                class="px-3 pb-2"
                                :message="
                                    http.errors[`items.${index}.dimension_id`]
                                "
                            />
                        </td>
                        <td class="p-0 align-top">
                            <Input
                                :model-value="item.quantity"
                                type="number"
                                min="1"
                                step="1"
                                :class="cellInputClass"
                                class="text-right"
                                :aria-label="`Quantity for line ${index + 1}`"
                                @update:model-value="
                                    (value) => {
                                        item.quantity = value;
                                        syncSquareMeter(item, index);
                                    }
                                "
                            />
                            <InputError
                                class="px-3 pb-2"
                                :message="
                                    http.errors[`items.${index}.quantity`]
                                "
                            />
                        </td>
                        <td class="p-0 align-top">
                            <Input
                                v-model="item.square_meter"
                                type="number"
                                min="0"
                                step="0.0001"
                                :class="cellInputClass"
                                class="text-right"
                                :aria-label="`Square meter for line ${index + 1}`"
                                @input="keepsSquareMeter[index] = true"
                            />
                            <InputError
                                class="px-3 pb-2"
                                :message="
                                    http.errors[`items.${index}.square_meter`]
                                "
                            />
                        </td>
                        <td class="p-0 align-top">
                            <Input
                                v-model="item.rate"
                                type="number"
                                min="0"
                                step="0.01"
                                :class="cellInputClass"
                                class="text-right"
                                :aria-label="`Rate for line ${index + 1}`"
                            />
                            <InputError
                                class="px-3 pb-2"
                                :message="http.errors[`items.${index}.rate`]"
                            />
                        </td>
                        <td
                            class="px-3 py-2.5 text-right align-top font-medium tabular-nums"
                        >
                            ₹{{ formatAmount(itemAmount(item)) }}
                        </td>
                        <td class="p-0 text-center align-top">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="mt-0.5 rounded-none"
                                :disabled="http.items.length === 1"
                                :aria-label="`Remove line ${index + 1}`"
                                @click="removeItem(index)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="border-t border-border px-3 py-2.5">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="addItem"
                >
                    <Plus class="size-4" />
                    Add line
                </Button>
                <InputError class="mt-1.5" :message="http.errors.items" />
            </div>
        </div>

        <!-- Totals, pinned to the right like an invoice footer. -->
        <div class="flex justify-end">
            <div class="w-full max-w-xs space-y-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-muted-foreground">Taxable amount</span>
                    <span class="font-medium tabular-nums">
                        ₹{{ formatAmount(taxableAmount) }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-muted-foreground">Tax rate</span>
                    <Select
                        :model-value="taxRate"
                        @update:model-value="onTaxRateChange"
                    >
                        <SelectTrigger class="w-36" aria-label="Tax rate">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="rate in taxRates"
                                :key="rate"
                                :value="rate"
                            >
                                {{ rate }}%
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="flex items-center justify-between gap-4 text-sm">
                    <Label
                        for="manual-invoice-tax"
                        class="text-muted-foreground"
                    >
                        Tax
                    </Label>
                    <div class="relative w-36">
                        <IndianRupee
                            class="absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            id="manual-invoice-tax"
                            v-model="http.tax"
                            type="number"
                            min="0"
                            step="0.01"
                            :class="['pl-7 text-right', noSpinner]"
                            @input="isTaxOverridden = true"
                        />
                    </div>
                </div>
                <InputError class="text-right" :message="http.errors.tax" />
                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-muted-foreground">Round off</span>
                    <div class="relative w-36">
                        <IndianRupee
                            class="absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground"
                        />
                        <div
                            class="flex h-9 items-center justify-end rounded-md border border-input bg-muted pr-3 pl-7 text-muted-foreground tabular-nums"
                        >
                            {{ formatAmount(roundOff) }}
                        </div>
                    </div>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border pt-3 text-sm"
                >
                    <span class="font-medium">Grand total</span>
                    <span class="text-base font-semibold tabular-nums">
                        ₹{{ formatAmount(grandTotal) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-4">
            <InputError :message="http.errors.upload" />
            <Button type="submit" :disabled="http.processing">
                {{ http.processing ? 'Saving...' : 'Save invoice' }}
            </Button>
        </div>

        <ConsigneeSheet
            v-model:open="isConsigneeSheetOpen"
            :initial="isConsigneeUnmatched ? consigneeDraft : null"
            :countries="countries"
            :states="states"
            :districts="districts"
            @created="onConsigneeCreated"
        />
    </form>
</template>
