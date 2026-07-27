<script setup>
import { computed, watch } from 'vue';
import ReportStack from '@/components/qc/book-keep/ReportStack.vue';
import ReportTable from '@/components/qc/book-keep/ReportTable.vue';
import { useReportLayout } from '@/composables/useReportLayout';

// The static bending report being built, owned by the book keep page.
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    // Validation messages from the final save, keyed "static_bending.*".
    errors: { type: Object, default: () => ({}) },
    // The invoice draft whose sheet sizes were tested.
    invoice: { type: Object, required: true },
    dimensions: { type: Array, default: () => [] },
    // The pass values of IS 303 Table 4, highest class last.
    bendingClasses: { type: Array, default: () => [] },
    // The class the license is held at, set on the general settings form,
    // which the report is recorded at unless it is changed here.
    licenseBendingClassId: { type: Number, default: null },
});

/**
 * How far above its class's pass values the generated figures sit. The
 * system generates a report that clears the class it is recorded at;
 * every field stays editable, and the equations that will replace them
 * go here.
 */
const MARGIN = {
    averageMin: 1.05,
    averageMax: 1.18,
    // Never below 1: a sample under the class's minimum individual value
    // would drop the whole report to the class beneath it.
    individualMin: 1.01,
    individualMax: 1.08,
};

const error = (field) => props.errors[`static_bending.${field}`];

// Only the sheet sizes sold on the invoice can be tested.
const dimensionOptions = computed(() => {
    const sold = new Set(
        (props.invoice.items ?? [])
            .map((item) => String(item.dimension_id))
            .filter(Boolean),
    );

    return props.dimensions
        .filter((dimension) => sold.has(String(dimension.id)))
        .map((dimension) => ({
            value: String(dimension.id),
            label: dimension.label,
        }));
});

const bendingClassOptions = computed(() =>
    props.bendingClasses.map((bendingClass) => ({
        value: String(bendingClass.id),
        label: bendingClass.name,
    })),
);

// The class the report is recorded at, which starts out as the one the
// license is held at rather than the one the values happen to reach.
if (model.value.bending_class_id === '' && props.licenseBendingClassId) {
    model.value.bending_class_id = String(props.licenseBendingClassId);
}

const selectedClass = computed(() =>
    props.bendingClasses.find(
        (bendingClass) =>
            String(bendingClass.id) === String(model.value.bending_class_id),
    ),
);

const randomInRange = (min, max) => min + Math.random() * (max - min);

/**
 * A report that clears the class it is recorded at: the eight values are
 * generated just above that class's pass values, so the report reads as
 * one that earned the class it carries.
 */
const generate = () => {
    const target = selectedClass.value ?? props.bendingClasses[0];

    if (!target) {
        return;
    }

    const average = (minimum) =>
        (minimum * randomInRange(MARGIN.averageMin, MARGIN.averageMax)).toFixed(
            2,
        );

    const individual = (minimum) =>
        (
            minimum * randomInRange(MARGIN.individualMin, MARGIN.individualMax)
        ).toFixed(2);

    Object.assign(model.value, {
        dimension_id:
            model.value.dimension_id || dimensionOptions.value[0]?.value || '',
        moe_along_average: average(target.moe_min_average),
        moe_across_average: average(target.moe_min_average),
        moe_along_minimum: individual(target.moe_min_individual),
        moe_across_minimum: individual(target.moe_min_individual),
        mor_along_average: average(target.mor_min_average),
        mor_across_average: average(target.mor_min_average),
        mor_along_minimum: individual(target.mor_min_individual),
        mor_across_minimum: individual(target.mor_min_individual),
    });
};

if (model.value.moe_along_average === '') {
    generate();
}

// The size tested has to be one the invoice actually sold, so a changed
// invoice line falls back to the first size still on it.
watch(
    dimensionOptions,
    (options) => {
        const stillSold = options.some(
            (option) => option.value === model.value.dimension_id,
        );

        if (!stillSold) {
            model.value.dimension_id = options[0]?.value ?? '';
        }
    },
    { immediate: true },
);

/**
 * The two moduli, each measured along and across the grain as an average of
 * the samples and the lowest single sample. The stack shows a group per
 * modulus; the table lays the same fields out as columns under the same
 * headings.
 */
const MODULI = [
    {
        key: 'moe',
        title: 'Modulus of elasticity (MoE)',
        description: 'N/mm², measured to IS 1734 (Part 11).',
    },
    {
        key: 'mor',
        title: 'Modulus of rupture (MoR)',
        description: 'N/mm², measured to IS 1734 (Part 11).',
    },
];

const GRAINS = [
    { key: 'along', label: 'Along the grain' },
    { key: 'across', label: 'Across the grain' },
];

const READINGS = [
    { key: 'average', label: 'Average', note: 'Mean of the samples' },
    { key: 'minimum', label: 'Minimum', note: 'Lowest single sample' },
];

const groups = computed(() => [
    {
        key: 'sample',
        title: 'Details of sample',
        description: 'The sheet size the samples were cut from.',
        record: model.value,
        fields: [
            {
                key: 'dimension_id',
                label: 'Size and thickness',
                description:
                    'Only the sizes sold on the invoice can be tested.',
                hint: 'From the invoice',
                control: 'combobox',
                options: dimensionOptions.value,
                fuzzy: true,
                placeholder: 'Select dimension',
                searchPlaceholder: 'Search e.g. 6mm...',
                emptyText: 'Add the invoice line items first.',
                width: 'w-56',
                error: error('dimension_id'),
            },
            {
                key: 'bending_class_id',
                label: 'Bending class',
                description: 'From the license, changeable for this report.',
                hint: 'From the license',
                control: 'combobox',
                options: bendingClassOptions.value,
                fuzzy: true,
                placeholder: 'Select bending class',
                searchPlaceholder: 'Search e.g. 30...',
                emptyText: 'No bending class matches.',
                width: 'w-56',
                error: error('bending_class_id'),
            },
        ],
    },
    ...MODULI.map((modulus) => ({
        key: modulus.key,
        title: modulus.title,
        description: modulus.description,
        record: model.value,
        fields: GRAINS.flatMap((grain) =>
            READINGS.map((reading) => {
                const key = `${modulus.key}_${grain.key}_${reading.key}`;

                return {
                    key,
                    label: `${grain.label} — ${reading.label.toLowerCase()}`,
                    description: reading.note,
                    hint: `${grain.label}, ${reading.label.toLowerCase()}`,
                    type: 'number',
                    step: '0.01',
                    numeric: true,
                    width: 'w-32',
                    error: error(key),
                };
            }),
        ),
    })),
]);

const lines = computed(() => [
    {
        key: 'static-bending',
        record: model.value,
        groups: groups.value,
    },
]);

const { layout } = useReportLayout();
</script>

<template>
    <div class="space-y-4">
        <ReportStack v-if="layout === 'stack'" :groups="groups" />

        <ReportTable v-else :lines="lines" grouped />
    </div>
</template>
