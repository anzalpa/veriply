<script setup>
import { IndianRupee, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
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

// The invoice being built, owned by the book keep page so it survives
// moving between steps and is saved with the reports at the end.
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    // Validation messages from the final save, keyed "invoice.<field>".
    errors: { type: Object, default: () => ({}) },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
    // The consignee named on the uploaded PDF, used to prefill the new
    // consignee sheet when no existing consignee matched it.
    consigneeDraft: { type: Object, default: null },
});

const emptyItem = () => ({
    dimension_id: '',
    quantity: '',
    square_meter: '',
    rate: '',
});

const error = (field) => props.errors[`invoice.${field}`];

// Per line, whether its square meter is a figure of its own — read from
// the invoice or typed in — and so must not be recalculated from the
// dimension and quantity. Kept alongside the lines rather than inside
// them so this form-only state is never submitted.
const keepsSquareMeter = ref(model.value.items.map(() => false));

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
    () => props.consigneeDraft !== null && model.value.consignee_id === '',
);

const onConsigneeCreated = (consignee) => {
    consigneeOptions.value.push({
        value: String(consignee.id),
        label: consignee.name,
    });
    model.value.consignee_id = String(consignee.id);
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
    model.value.items.reduce((sum, item) => sum + itemAmount(item), 0),
);

// The GST slabs used in India. The chosen rate fills the tax field,
// which stays editable for rounded or odd invoices.
const taxRates = ['0', '5', '12', '18', '28'];

// The slab an uploaded invoice's tax was charged at, so the picker shows
// what the PDF actually says. Invoices that do not sit on a slab fall
// back to the default without touching the parsed tax.
const matchedTaxRate = () => {
    const amount = taxableAmount.value;
    const rate =
        amount > 0 ? (Number(model.value.tax) / amount) * 100 : Number.NaN;

    return taxRates.find((slab) => Math.abs(rate - Number(slab)) < 0.5) ?? '18';
};

const taxRate = ref('18');

// The tax read from a PDF is the invoice's own figure, so it holds until
// the user picks a different slab.
const isTaxOverridden = ref(false);

/**
 * Reading a PDF replaces the whole line item array, which is the moment
 * the form-only state has to catch up: every parsed figure stands as
 * printed, including the square meters and the tax.
 */
watch(
    () => model.value.items,
    (items) => {
        keepsSquareMeter.value = items.map(() => true);
        isTaxOverridden.value = true;
        taxRate.value = matchedTaxRate();
    },
);

watch(
    [taxableAmount, taxRate],
    () => {
        if (!isTaxOverridden.value) {
            model.value.tax = (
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
    Math.round(taxableAmount.value + (Number(model.value.tax) || 0)),
);

const roundOff = computed(
    () =>
        grandTotal.value -
        (taxableAmount.value + (Number(model.value.tax) || 0)),
);

const formatAmount = (value) =>
    Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const addItem = () => {
    model.value.items.push(emptyItem());
    keepsSquareMeter.value.push(false);
};

const removeItem = (index) => {
    model.value.items.splice(index, 1);
    keepsSquareMeter.value.splice(index, 1);
};

// Drop the up/down spinner buttons from number inputs.
const noSpinner =
    '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';

// Cell inputs blend into the grid so the table reads like a spreadsheet:
// no border or focus ring of their own, and no number spinners.
const cellInputClass = `h-10 w-full rounded-none border-0 bg-transparent shadow-none focus-visible:border-0 focus-visible:ring-0 focus-visible:outline-none ${noSpinner}`;
</script>

<template>
    <div class="space-y-6">
        <!-- Invoice header: date, consignee and invoice number. -->
        <div
            class="grid gap-6 rounded-xl border border-border bg-card p-5 sm:grid-cols-[12rem_1fr_14rem]"
        >
            <div class="space-y-2">
                <Label for="manual-invoice-date">Date</Label>
                <Input
                    id="manual-invoice-date"
                    v-model="model.date"
                    type="date"
                />
                <InputError :message="error('date')" />
            </div>

            <div class="space-y-2">
                <Label>Consignee (Ship to)</Label>
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <FormCombobox
                            v-model="model.consignee_id"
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
                <InputError :message="error('consignee_id')" />
            </div>

            <div class="space-y-2">
                <Label for="manual-invoice-no">Invoice number</Label>
                <Input
                    id="manual-invoice-no"
                    v-model="model.invoice_no"
                    type="text"
                />
                <InputError :message="error('invoice_no')" />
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
                        v-for="(item, index) in model.items"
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
                                :message="error(`items.${index}.dimension_id`)"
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
                                :message="error(`items.${index}.quantity`)"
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
                                :message="error(`items.${index}.square_meter`)"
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
                                :message="error(`items.${index}.rate`)"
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
                                :disabled="model.items.length === 1"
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
                <InputError class="mt-1.5" :message="error('items')" />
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
                            v-model="model.tax"
                            type="number"
                            min="0"
                            step="0.01"
                            :class="['pl-7 text-right', noSpinner]"
                            @input="isTaxOverridden = true"
                        />
                    </div>
                </div>
                <InputError class="text-right" :message="error('tax')" />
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

        <InputError :message="error('upload')" />

        <ConsigneeSheet
            v-model:open="isConsigneeSheetOpen"
            :initial="isConsigneeUnmatched ? consigneeDraft : null"
            :countries="countries"
            :states="states"
            :districts="districts"
            @created="onConsigneeCreated"
        />
    </div>
</template>
