<script setup>
import { computed, watch } from 'vue';
import ReportStack from '@/components/qc/book-keep/ReportStack.vue';
import ReportTable from '@/components/qc/book-keep/ReportTable.vue';
import { useReportLayout } from '@/composables/useReportLayout';
import { generateReportDate } from '@/lib/reportDate';

// The face veneer report being built, owned by the book keep page.
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    // Validation messages from the final save, keyed "face_veneer.<field>".
    errors: { type: Object, default: () => ({}) },
    // The invoice draft this report is measured against.
    invoice: { type: Object, required: true },
    workingDays: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    species: { type: Array, default: () => [] },
});

// Pass ranges, mirrored on the server. The system generates values inside
// these ranges so the report passes by default; every field stays editable.
const PASS = {
    thickness: 0.3,
    observedMin: 0.29,
    observedMax: 0.31,
    moistureMin: 8,
    moistureMax: 10,
};

const error = (field) => props.errors[`face_veneer.${field}`];

const supplierOptions = computed(() =>
    props.suppliers.map((supplier) => ({
        value: String(supplier.id),
        label: supplier.name,
    })),
);

const speciesOptions = computed(() =>
    props.species.map((species) => ({
        value: String(species.id),
        label: species.name,
    })),
);

// A random value inside a range, generated so the report passes.
const randomInRange = (min, max, decimals) =>
    (min + Math.random() * (max - min)).toFixed(decimals);

const generate = () => {
    Object.assign(model.value, {
        supplier_id: supplierOptions.value[0]?.value ?? '',
        species_id: speciesOptions.value[0]?.value ?? '',
        date: generateReportDate(props.invoice.date, props.workingDays),
        thickness: PASS.thickness.toFixed(2),
        thickness_observed: randomInRange(
            PASS.observedMin,
            PASS.observedMax,
            2,
        ),
        moisture_content: randomInRange(PASS.moistureMin, PASS.moistureMax, 1),
    });
};

if (model.value.date === '') {
    generate();
}

// The test date follows the invoice date, so a corrected invoice date
// carries through to this report.
watch(
    () => props.invoice.date,
    (date) => {
        if (date) {
            model.value.date = generateReportDate(date, props.workingDays);
        }
    },
);

const inRange = (value, min, max) => {
    const number = Number(value);

    return number >= min && number <= max;
};

const thicknessPassed = computed(
    () =>
        Math.abs(Number(model.value.thickness) - PASS.thickness) < 0.001 &&
        inRange(
            model.value.thickness_observed,
            PASS.observedMin,
            PASS.observedMax,
        ),
);

const moisturePassed = computed(() =>
    inRange(model.value.moisture_content, PASS.moistureMin, PASS.moistureMax),
);

const passed = computed(() => thicknessPassed.value && moisturePassed.value);

const thicknessRange = `${PASS.observedMin.toFixed(2)} – ${PASS.observedMax.toFixed(2)} mm`;
const moistureRange = `${PASS.moistureMin} – ${PASS.moistureMax} %`;

/**
 * The report as one group of fields, which the stack shows as rows and the
 * table as columns. A field's `description` explains it in the stacked
 * form; `hint` is the short version the table heading carries.
 */
const groups = computed(() => [
    {
        key: 'face-veneer',
        title: 'Face veneer',
        description: 'One report per invoice, measured on the face veneer.',
        record: model.value,
        fields: [
            {
                key: 'date',
                label: 'Date',
                description: 'One week before the invoice, a working day.',
                hint: '1 week before invoice',
                type: 'date',
                width: 'w-40',
                error: error('date'),
            },
            {
                key: 'supplier_id',
                label: 'Supplier',
                description: 'Who the face veneer was bought from.',
                hint: 'Face veneer supplier',
                control: 'combobox',
                options: supplierOptions.value,
                placeholder: 'Select supplier',
                searchPlaceholder: 'Search suppliers...',
                emptyText: 'No suppliers — add them first.',
                width: 'w-56',
                error: error('supplier_id'),
            },
            {
                key: 'thickness',
                label: 'Thickness',
                description: `The nominal thickness, ${PASS.thickness.toFixed(2)} mm.`,
                hint: `${PASS.thickness.toFixed(2)} mm`,
                type: 'number',
                step: '0.01',
                numeric: true,
                width: 'w-24',
                error: error('thickness'),
            },
            {
                key: 'thickness_observed',
                label: 'Observed thickness',
                description: `Passes between ${thicknessRange}`,
                hint: thicknessRange,
                type: 'number',
                step: '0.01',
                numeric: true,
                width: 'w-24',
                invalid: !thicknessPassed.value,
                error: error('thickness_observed'),
            },
            {
                key: 'moisture_content',
                label: 'Moisture content',
                description: `Passes between ${moistureRange}`,
                hint: moistureRange,
                type: 'number',
                step: '0.1',
                numeric: true,
                width: 'w-24',
                invalid: !moisturePassed.value,
                error: error('moisture_content'),
            },
            {
                key: 'species_id',
                label: 'Species',
                description: 'The timber the veneer was peeled from.',
                hint: 'Most used first',
                control: 'combobox',
                options: speciesOptions.value,
                placeholder: 'Select species',
                searchPlaceholder: 'Search species...',
                emptyText: 'No species — add them first.',
                width: 'w-56',
                error: error('species_id'),
            },
            {
                key: 'result',
                label: 'Remark',
                description: 'Passed when every measurement is in range.',
                hint: 'Passed when all in range',
                control: 'badge',
                passed: passed.value,
            },
        ],
    },
]);

const lines = computed(() => [
    {
        key: 'face-veneer',
        record: model.value,
        groups: groups.value,
        class: passed.value ? 'bg-green-500/10' : 'bg-red-500/10',
    },
]);

const { layout } = useReportLayout();
</script>

<template>
    <div class="space-y-4">
        <ReportStack v-if="layout === 'stack'" :groups="groups" />

        <ReportTable v-else :lines="lines" />
    </div>
</template>
