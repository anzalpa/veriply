<script setup>
import {
    Activity,
    ChevronsDownUp,
    ChevronsUpDown,
    Factory,
    FileText,
    Layers,
    Ruler,
    SquareStack,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InvoiceSummarySection from '@/components/qc/invoice/InvoiceSummarySection.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

/**
 * One invoice and every report recorded against it, as a stack of
 * collapsible sections.
 *
 * Read twice: by the preview step, where it shows the entry about to be
 * saved and each section returns to the step that entered it, and by the
 * invoice page, where it shows an entry already saved. Both hand it the
 * same shape, so what was checked before saving is what is read back
 * afterwards.
 */
const props = defineProps({
    invoice: { type: Object, required: true },
    coreVeneer: { type: Object, required: true },
    faceVeneer: { type: Object, required: true },
    dimensionRows: { type: Array, default: () => [] },
    staticBending: { type: Object, required: true },
    production: { type: Object, required: true },
    // The production details settled by the license, not entered.
    productionDefaults: { type: Object, required: true },
    // Whether a section offers to return to the step that entered it,
    // which a saved invoice has no use for.
    editable: { type: Boolean, default: false },
    // Which reports the invoice carries, keyed as the sections are. A
    // section left out of it is taken as recorded, which is what the
    // preview of an entry being made always is.
    recorded: { type: Object, default: () => ({}) },
    bendingClasses: { type: Array, default: () => [] },
    // Validation messages from a failed save, keyed by field. Split across
    // the sections the fields belong to.
    errors: { type: Object, default: () => ({}) },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    coreVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSuppliers: { type: Array, default: () => [] },
});

// Asks the book keep page to return to a step, so a section can be
// corrected where it was entered.
const emit = defineEmits(['edit']);

/**
 * The step each section reads back, and the icon the stepper gives it. The
 * sections follow the order of the steps, so the summary reads the way the
 * entry was made.
 */
const STEPS = {
    invoice: { step: 1, icon: FileText },
    production: { step: 2, icon: Factory },
    dimension: { step: 3, icon: Ruler },
    staticBending: { step: 4, icon: Activity },
    coreVeneer: { step: 5, icon: Layers },
    faceVeneer: { step: 6, icon: SquareStack },
};

// The step a section returns to, or null where there is nothing to return
// to and the section shows no edit control.
const stepFor = (key) => (props.editable ? STEPS[key].step : null);

const isRecorded = (key) => props.recorded[key] !== false;

// Which sections are expanded, keyed by step so one control can open or
// shut them all.
const openSections = ref(
    Object.fromEntries(
        Object.values(STEPS).map((section) => [section.step, true]),
    ),
);

const allExpanded = computed(() =>
    Object.values(openSections.value).every(Boolean),
);

const toggleAll = () => {
    const open = !allExpanded.value;

    Object.keys(openSections.value).forEach((step) => {
        openSections.value[step] = open;
    });
};

const nameFrom = (options, id) =>
    options.find((option) => String(option.id) === String(id))?.name ?? '—';

const dimensionFor = (id) =>
    props.dimensions.find((dimension) => String(dimension.id) === String(id));

const consigneeName = computed(() =>
    nameFrom(props.consignees, props.invoice.consignee_id),
);

const itemAmount = (item) =>
    Math.round(
        (Number(item.square_meter) || 0) * (Number(item.rate) || 0) * 100,
    ) / 100;

// A line with no size named is a blank one: the entry form starts with
// eight of them, and a saved invoice may carry a line whose size was never
// matched to one of the standard sheet sizes.
const filledItems = computed(() =>
    props.invoice.items.filter(
        (item) => item.dimension_id !== '' && item.dimension_id !== null,
    ),
);

const taxableAmount = computed(() =>
    filledItems.value.reduce((sum, item) => sum + itemAmount(item), 0),
);

const grandTotal = computed(() =>
    Math.round(taxableAmount.value + (Number(props.invoice.tax) || 0)),
);

const formatAmount = (value) =>
    Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

/**
 * The field prefix each section's messages arrive under, so a failed save
 * puts every message beside the values it is about rather than in one list
 * far from them.
 */
const PREFIXES = {
    invoice: 'invoice.',
    production: 'production.',
    dimension: 'dimension_rows',
    staticBending: 'static_bending.',
    coreVeneer: 'core_veneer.',
    faceVeneer: 'face_veneer.',
};

const sectionErrors = computed(() =>
    Object.fromEntries(
        Object.entries(PREFIXES).map(([key, prefix]) => [
            key,
            Object.entries(props.errors)
                .filter(([field]) => field.startsWith(prefix))
                .map(([, message]) => message),
        ]),
    ),
);

// Mirrors the pass ranges the server derives the remark from, so the
// summary shows the result that was recorded.
const CORE_PASS = {
    thickness: 1.6,
    observedMin: 1.61,
    observedMax: 1.63,
    moistureMin: 8,
    moistureMax: 10,
};

const FACE_PASS = {
    thickness: 0.3,
    observedMin: 0.29,
    observedMax: 0.31,
    moistureMin: 8,
    moistureMax: 10,
};

const passes = (report, range) => {
    const observed = Number(report.thickness_observed);
    const moisture = Number(report.moisture_content);

    return (
        Math.abs(Number(report.thickness) - range.thickness) < 0.001 &&
        observed >= range.observedMin &&
        observed <= range.observedMax &&
        moisture >= range.moistureMin &&
        moisture <= range.moistureMax
    );
};

const corePassed = computed(() => passes(props.coreVeneer, CORE_PASS));
const facePassed = computed(() => passes(props.faceVeneer, FACE_PASS));

// The class the static bending report is recorded at, chosen on its own
// step and taken from the license to begin with.
const bendingClassName = computed(() =>
    nameFrom(props.bendingClasses, props.staticBending.bending_class_id),
);

// Every plywood sold on the invoice is inspected, and none is rejected.
const inspectedQuantity = computed(() =>
    filledItems.value.reduce(
        (total, item) => total + (Number(item.quantity) || 0),
        0,
    ),
);

// What a section says of itself when the report behind it was never
// written, which an invoice part way through its reports will have.
const NOT_RECORDED = 'Not recorded';

/**
 * The one line each section shows beside its title: enough of what is
 * inside to be recognised without opening it.
 */
const summaries = computed(() => ({
    invoice: [
        props.invoice.invoice_no || 'No number',
        `${filledItems.value.length} ${filledItems.value.length === 1 ? 'line' : 'lines'}`,
        `₹${formatAmount(grandTotal.value)}`,
    ].join(' · '),
    production: isRecorded('production')
        ? [
              props.production.date || 'No date',
              `Control unit ${props.productionDefaults.control_unit ?? '—'}`,
              `${props.production.moisture_content} % moisture`,
          ].join(' · ')
        : NOT_RECORDED,
    dimension: isRecorded('dimension')
        ? `${props.dimensionRows.length} ${props.dimensionRows.length === 1 ? 'size' : 'sizes'} measured`
        : NOT_RECORDED,
    staticBending: isRecorded('staticBending')
        ? [
              dimensionFor(props.staticBending.dimension_id)?.label ??
                  'No size',
              bendingClassName.value,
          ].join(' · ')
        : NOT_RECORDED,
    coreVeneer: isRecorded('coreVeneer')
        ? [
              nameFrom(props.coreVeneerSpecies, props.coreVeneer.species_id),
              `${props.coreVeneer.moisture_content} % moisture`,
          ].join(' · ')
        : NOT_RECORDED,
    faceVeneer: isRecorded('faceVeneer')
        ? [
              nameFrom(props.faceVeneerSuppliers, props.faceVeneer.supplier_id),
              nameFrom(props.faceVeneerSpecies, props.faceVeneer.species_id),
          ].join(' · ')
        : NOT_RECORDED,
}));

const productionRows = computed(() => [
    { label: 'Date', value: props.production.date },
    {
        label: 'Control unit / Sample no',
        value: props.productionDefaults.control_unit ?? '—',
    },
    {
        label: 'Constituent of adhesives',
        value: props.productionDefaults.adhesive_constituent,
    },
    {
        label: 'Face veneer species',
        value: nameFrom(props.faceVeneerSpecies, props.production.species_id),
    },
    {
        label: 'Core veneer species',
        value: props.productionDefaults.core_species,
    },
    {
        label: 'Construction of plywood',
        value: props.productionDefaults.construction ?? '—',
    },
    {
        label: 'Moisture content',
        value: `${props.production.moisture_content} %`,
    },
    { label: 'Glue adhesion water resistance', value: 'Passed' },
    { label: 'Squareness / Edge straightness', value: 'Passed' },
    {
        label: 'Visual inspection',
        value: `${inspectedQuantity.value} inspected, ${inspectedQuantity.value} passed, nil rejected`,
    },
    { label: 'Type and Grade', value: props.productionDefaults.type_grade },
    {
        label: 'Bending class',
        value: nameFrom(
            props.bendingClasses,
            props.production.bending_class_id,
        ),
    },
    {
        label: 'Formaldehyde content',
        value: props.productionDefaults.formaldehyde_content,
    },
]);

const coreVeneerRows = computed(() => [
    { label: 'Date', value: props.coreVeneer.date },
    {
        label: 'Species',
        value: nameFrom(props.coreVeneerSpecies, props.coreVeneer.species_id),
    },
    { label: 'Thickness', value: `${props.coreVeneer.thickness} mm` },
    { label: 'Observed', value: `${props.coreVeneer.thickness_observed} mm` },
    { label: 'Moisture', value: `${props.coreVeneer.moisture_content} %` },
]);

const faceVeneerRows = computed(() => [
    { label: 'Date', value: props.faceVeneer.date },
    {
        label: 'Supplier',
        value: nameFrom(
            props.faceVeneerSuppliers,
            props.faceVeneer.supplier_id,
        ),
    },
    {
        label: 'Species',
        value: nameFrom(props.faceVeneerSpecies, props.faceVeneer.species_id),
    },
    { label: 'Thickness', value: `${props.faceVeneer.thickness} mm` },
    { label: 'Observed', value: `${props.faceVeneer.thickness_observed} mm` },
    { label: 'Moisture', value: `${props.faceVeneer.moisture_content} %` },
]);

const staticBendingRows = [
    {
        label: 'MoE along the grain',
        average: 'moe_along_average',
        minimum: 'moe_along_minimum',
    },
    {
        label: 'MoE across the grain',
        average: 'moe_across_average',
        minimum: 'moe_across_minimum',
    },
    {
        label: 'MoR along the grain',
        average: 'mor_along_average',
        minimum: 'mor_along_minimum',
    },
    {
        label: 'MoR across the grain',
        average: 'mor_across_average',
        minimum: 'mor_across_minimum',
    },
];
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-end">
            <Button
                variant="ghost"
                size="sm"
                class="text-muted-foreground hover:text-foreground active:scale-[0.97]"
                @click="toggleAll"
            >
                <component
                    :is="allExpanded ? ChevronsDownUp : ChevronsUpDown"
                    class="size-3.5"
                />
                {{ allExpanded ? 'Collapse all' : 'Expand all' }}
            </Button>
        </div>

        <div class="space-y-3">
            <!-- Invoice -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.invoice.step]"
                :step="stepFor('invoice')"
                :icon="STEPS.invoice.icon"
                :errors="sectionErrors.invoice"
                :summary="summaries.invoice"
                title="Invoice"
                @edit="emit('edit', STEPS.invoice.step)"
            >
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Invoice number
                        </dt>
                        <dd class="text-sm font-medium">
                            {{ invoice.invoice_no || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Date</dt>
                        <dd class="text-sm font-medium">
                            {{ invoice.date || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Consignee</dt>
                        <dd class="text-sm font-medium">
                            {{ consigneeName }}
                        </dd>
                    </div>
                </dl>

                <div
                    class="overflow-x-auto rounded-lg border border-border bg-background"
                >
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="divide-x divide-border border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground"
                            >
                                <th class="px-3 py-2 text-left">Dimension</th>
                                <th class="px-3 py-2 text-right">Quantity</th>
                                <th class="px-3 py-2 text-right">
                                    Square meter
                                </th>
                                <th class="px-3 py-2 text-right">Rate / m²</th>
                                <th class="px-3 py-2 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(item, index) in filledItems"
                                :key="index"
                                class="divide-x divide-border border-b border-border last:border-b-0"
                            >
                                <td class="px-3 py-2">
                                    {{ dimensionFor(item.dimension_id)?.label }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ item.quantity }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ item.square_meter }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ item.rate }}
                                </td>
                                <td
                                    class="px-3 py-2 text-right font-medium tabular-nums"
                                >
                                    ₹{{ formatAmount(itemAmount(item)) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col items-end gap-1 text-sm">
                    <div class="flex w-full max-w-xs justify-between">
                        <span class="text-muted-foreground">Taxable</span>
                        <span class="tabular-nums">
                            ₹{{ formatAmount(taxableAmount) }}
                        </span>
                    </div>
                    <div class="flex w-full max-w-xs justify-between">
                        <span class="text-muted-foreground">Tax</span>
                        <span class="tabular-nums">
                            ₹{{ formatAmount(invoice.tax || 0) }}
                        </span>
                    </div>
                    <div
                        class="flex w-full max-w-xs justify-between border-t border-border pt-1 font-semibold"
                    >
                        <span>Grand total</span>
                        <span class="tabular-nums">
                            ₹{{ formatAmount(grandTotal) }}
                        </span>
                    </div>
                </div>
            </InvoiceSummarySection>

            <!-- Production -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.production.step]"
                :step="stepFor('production')"
                :icon="STEPS.production.icon"
                :errors="sectionErrors.production"
                :summary="summaries.production"
                title="Production report"
                @edit="emit('edit', STEPS.production.step)"
            >
                <p
                    v-if="!isRecorded('production')"
                    class="text-sm text-muted-foreground"
                >
                    No production report has been recorded for this invoice.
                </p>

                <dl v-else class="grid gap-4 sm:grid-cols-3">
                    <div v-for="row in productionRows" :key="row.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ row.label }}
                        </dt>
                        <dd class="text-sm font-medium">{{ row.value }}</dd>
                    </div>
                </dl>
            </InvoiceSummarySection>

            <!-- Dimension -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.dimension.step]"
                :step="stepFor('dimension')"
                :icon="STEPS.dimension.icon"
                :errors="sectionErrors.dimension"
                :summary="summaries.dimension"
                title="Dimension report"
                @edit="emit('edit', STEPS.dimension.step)"
            >
                <p
                    v-if="!isRecorded('dimension')"
                    class="text-sm text-muted-foreground"
                >
                    No sizes have been measured for this invoice.
                </p>

                <div
                    v-else
                    class="overflow-x-auto rounded-lg border border-border bg-background"
                >
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="divide-x divide-border border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground"
                            >
                                <th class="px-3 py-2 text-left">Date</th>
                                <th class="px-3 py-2 text-left">Size</th>
                                <th class="px-3 py-2 text-right">Length</th>
                                <th class="px-3 py-2 text-right">Width</th>
                                <th class="px-3 py-2 text-right">Thickness</th>
                                <th class="px-3 py-2 text-right">Edge, %</th>
                                <th class="px-3 py-2 text-right">
                                    Squareness, %
                                </th>
                                <th class="px-3 py-2 text-left">Remark</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in dimensionRows"
                                :key="row.dimension_id"
                                class="divide-x divide-border border-b border-border last:border-b-0"
                            >
                                <td class="px-3 py-2 whitespace-nowrap">
                                    {{ row.date }}
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    {{ dimensionFor(row.dimension_id)?.label }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ row.length_observed }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ row.width_observed }}
                                </td>
                                <td
                                    class="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                                >
                                    {{ row.thickness_observed_min }} –
                                    {{ row.thickness_observed_max }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ row.edge_straightness_percent }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ row.squareness_percent }}
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    {{ row.remark }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </InvoiceSummarySection>

            <!-- Static bending -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.staticBending.step]"
                :step="stepFor('staticBending')"
                :icon="STEPS.staticBending.icon"
                :errors="sectionErrors.staticBending"
                :summary="summaries.staticBending"
                title="Static bending report"
                @edit="emit('edit', STEPS.staticBending.step)"
            >
                <template v-if="isRecorded('staticBending')" #status>
                    <Badge
                        as="span"
                        :variant="
                            bendingClassName === '—' ? 'destructive' : 'default'
                        "
                    >
                        {{
                            bendingClassName === '—'
                                ? 'No class'
                                : bendingClassName
                        }}
                    </Badge>
                </template>

                <p
                    v-if="!isRecorded('staticBending')"
                    class="text-sm text-muted-foreground"
                >
                    No static bending report has been recorded for this invoice.
                </p>

                <div
                    v-else
                    class="overflow-x-auto rounded-lg border border-border bg-background"
                >
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="divide-x divide-border border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground"
                            >
                                <th class="px-3 py-2 text-left">Measure</th>
                                <th class="px-3 py-2 text-right">Average</th>
                                <th class="px-3 py-2 text-right">Minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in staticBendingRows"
                                :key="row.average"
                                class="divide-x divide-border border-b border-border last:border-b-0"
                            >
                                <td class="px-3 py-2 whitespace-nowrap">
                                    {{ row.label }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ staticBending[row.average] }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ staticBending[row.minimum] }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </InvoiceSummarySection>

            <!-- Core veneer -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.coreVeneer.step]"
                :step="stepFor('coreVeneer')"
                :icon="STEPS.coreVeneer.icon"
                :errors="sectionErrors.coreVeneer"
                :summary="summaries.coreVeneer"
                title="Core veneer report"
                @edit="emit('edit', STEPS.coreVeneer.step)"
            >
                <template v-if="isRecorded('coreVeneer')" #status>
                    <Badge
                        as="span"
                        :variant="corePassed ? 'default' : 'destructive'"
                    >
                        {{ corePassed ? 'Passed' : 'Failed' }}
                    </Badge>
                </template>

                <p
                    v-if="!isRecorded('coreVeneer')"
                    class="text-sm text-muted-foreground"
                >
                    No core veneer report has been recorded for this invoice.
                </p>

                <dl v-else class="grid gap-4 sm:grid-cols-5">
                    <div v-for="row in coreVeneerRows" :key="row.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ row.label }}
                        </dt>
                        <dd class="text-sm font-medium">{{ row.value }}</dd>
                    </div>
                </dl>
            </InvoiceSummarySection>

            <!-- Face veneer -->
            <InvoiceSummarySection
                v-model:open="openSections[STEPS.faceVeneer.step]"
                :step="stepFor('faceVeneer')"
                :icon="STEPS.faceVeneer.icon"
                :errors="sectionErrors.faceVeneer"
                :summary="summaries.faceVeneer"
                title="Face veneer report"
                @edit="emit('edit', STEPS.faceVeneer.step)"
            >
                <template v-if="isRecorded('faceVeneer')" #status>
                    <Badge
                        as="span"
                        :variant="facePassed ? 'default' : 'destructive'"
                    >
                        {{ facePassed ? 'Passed' : 'Failed' }}
                    </Badge>
                </template>

                <p
                    v-if="!isRecorded('faceVeneer')"
                    class="text-sm text-muted-foreground"
                >
                    No face veneer report has been recorded for this invoice.
                </p>

                <dl v-else class="grid gap-4 sm:grid-cols-6">
                    <div v-for="row in faceVeneerRows" :key="row.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ row.label }}
                        </dt>
                        <dd class="text-sm font-medium">{{ row.value }}</dd>
                    </div>
                </dl>
            </InvoiceSummarySection>
        </div>
    </div>
</template>
