<script setup>
import { computed, watch } from 'vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import InputError from '@/components/InputError.vue';
import ProductionField from '@/components/qc/book-keep/ProductionField.vue';
import { useReportLayout } from '@/composables/useReportLayout';
import { generateReportDate } from '@/lib/reportDate';

// The production report being built, owned by the book keep page.
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    // Validation messages from the final save, keyed "production.<field>".
    errors: { type: Object, default: () => ({}) },
    // The invoice draft this report is recorded against.
    invoice: { type: Object, required: true },
    workingDays: { type: Array, default: () => [] },
    // The face veneer species the boards may have been pressed with.
    species: { type: Array, default: () => [] },
    // The classes of IS 303 Table 4 the report can be graded at.
    bendingClasses: { type: Array, default: () => [] },
    // What the license settles rather than the quality controller: the
    // control unit, the standard and the fixed values.
    defaults: { type: Object, required: true },
});

const error = (field) => props.errors[`production.${field}`];

const speciesOptions = computed(() =>
    props.species.map((species) => ({
        value: String(species.id),
        label: species.name,
    })),
);

const bendingClassOptions = computed(() =>
    props.bendingClasses.map((bendingClass) => ({
        value: String(bendingClass.id),
        label: bendingClass.name,
    })),
);

// The plywoods sold on the invoice: every one of them is inspected, and
// none is rejected.
const soldQuantity = computed(() =>
    (props.invoice.items ?? []).reduce(
        (total, item) => total + (Number(item.quantity) || 0),
        0,
    ),
);

const randomInRange = (min, max, decimals) =>
    (min + Math.random() * (max - min)).toFixed(decimals);

const generate = () => {
    Object.assign(model.value, {
        species_id: speciesOptions.value[0]?.value ?? '',
        // The class the license is held at, which the report is graded at
        // unless it is changed here.
        bending_class_id: props.defaults.bending_class_id
            ? String(props.defaults.bending_class_id)
            : '',
        date: generateReportDate(props.invoice.date, props.workingDays),
        moisture_content: randomInRange(
            props.defaults.moisture_min,
            props.defaults.moisture_max,
            1,
        ),
    });
};

if (model.value.date === '') {
    generate();
}

// The production date follows the invoice date, so a corrected invoice
// date carries through to this report.
watch(
    () => props.invoice.date,
    (date) => {
        if (date) {
            model.value.date = generateReportDate(date, props.workingDays);
        }
    },
);

const moisturePassed = computed(() => {
    const moisture = Number(model.value.moisture_content);

    return (
        moisture >= props.defaults.moisture_min &&
        moisture <= props.defaults.moisture_max
    );
});

const moistureRange = computed(
    () => `${props.defaults.moisture_min} – ${props.defaults.moisture_max} %`,
);

/**
 * The report as a list of groups of fields, so the stack and the table
 * show the same report in two shapes: the stack a group per section, the
 * table a column per field under the same group headings.
 *
 * A field's `description` explains it in the stacked form; the table is
 * the short way to read the report, so it carries only `pass`, what the
 * value has to reach, for the few fields measured against one.
 */
const groups = computed(() => [
    {
        title: 'Production',
        description: 'One report per invoice, recorded against the license.',
        fields: [
            {
                key: 'date',
                label: 'Date',
                description: 'One week before the invoice, a working day.',
                editable: true,
                type: 'date',
                width: 'w-40',
                error: error('date'),
            },
        ],
    },
    {
        title: 'Adhesive',
        description: 'What the boards were pressed with.',
        fields: [
            {
                key: 'control_unit',
                label: 'Control unit',
                description: 'Handed out on saving, counted per license.',
                value: props.defaults.control_unit ?? '—',
                numeric: true,
                width: 'w-28',
            },
            {
                key: 'adhesive_constituent',
                label: 'Constituent of adhesives',
                value: props.defaults.adhesive_constituent,
                width: 'w-40',
            },
        ],
    },
    {
        title: 'Details of plywood board pressed',
        description: 'The timber the boards were made from.',
        fields: [
            {
                key: 'species_id',
                label: 'Species of timber for face veneer',
                description: 'Most used first.',
                control: 'combobox',
                width: 'w-56',
                error: error('species_id'),
            },
            {
                key: 'core_species',
                label: 'Species of timber for core veneer',
                value: props.defaults.core_species,
                disabled: true,
                width: 'w-40',
            },
        ],
    },
    {
        title: 'Details of sample',
        description: 'The sample the tests below were run on.',
        fields: [
            {
                key: 'sample_no',
                label: 'Sample no',
                description: 'The same number as the control unit.',
                value: props.defaults.control_unit ?? '—',
                numeric: true,
                width: 'w-28',
            },
            {
                key: 'construction',
                label: 'Construction of plywood',
                description: 'The standard the license is issued under.',
                value: props.defaults.construction ?? '—',
                disabled: true,
                width: 'w-48',
            },
        ],
    },
    {
        title: 'Test results',
        fields: [
            {
                key: 'moisture_content',
                label: 'Moisture content',
                description: `Passes between ${moistureRange.value}`,
                pass: moistureRange.value,
                editable: true,
                type: 'number',
                step: '0.1',
                numeric: true,
                width: 'w-24',
                invalid: !moisturePassed.value,
                error: error('moisture_content'),
            },
            {
                key: 'glue_adhesion',
                label: 'Glue adhesion water resistance test',
                value: 'Passed',
                width: 'w-28',
            },
            {
                key: 'squareness',
                label: 'Squareness / Edge straightness',
                value: 'Passed',
                width: 'w-28',
            },
        ],
    },
    {
        title: 'Visual inspection',
        description: 'Every plywood sold on the invoice is inspected.',
        fields: [
            {
                key: 'inspected',
                label: 'No of plywoods inspected',
                value: soldQuantity.value,
                numeric: true,
                width: 'w-24',
            },
            {
                key: 'passed',
                label: 'No passed',
                value: soldQuantity.value,
                numeric: true,
                width: 'w-24',
            },
            {
                key: 'rejected',
                label: 'No rejected',
                value: 0,
                numeric: true,
                width: 'w-24',
            },
        ],
    },
    {
        title: 'Grading',
        description: 'Settled by the license, not by this report.',
        fields: [
            {
                key: 'type_grade',
                label: 'Type and Grade',
                value: props.defaults.type_grade,
                width: 'w-28',
            },
            {
                key: 'bending_class_id',
                label: 'Bending class',
                description: 'From the license, changeable for this report.',
                control: 'select',
                width: 'w-56',
                error: error('bending_class_id'),
            },
            {
                key: 'formaldehyde_content',
                label: 'Formaldehyde content',
                value: props.defaults.formaldehyde_content,
                width: 'w-20',
            },
        ],
    },
]);

// Every field in order, which the table lays out as one column each.
const columns = computed(() => groups.value.flatMap((group) => group.fields));

const { layout } = useReportLayout();
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="layout === 'stack'"
            class="mx-auto w-full max-w-2xl space-y-4"
        >
            <FormGroup
                v-for="group in groups"
                :key="group.title"
                :title="group.title"
                :description="group.description"
            >
                <FormGroupRow
                    v-for="field in group.fields"
                    :key="field.key"
                    :label="field.label"
                    :description="field.description"
                    :error="field.error"
                    :invalid="field.invalid"
                >
                    <ProductionField
                        v-model="model"
                        :field="field"
                        :species-options="speciesOptions"
                        :bending-class-options="bendingClassOptions"
                    />
                </FormGroupRow>
            </FormGroup>
        </div>

        <!-- The scrollbar sits below the row rather than over it, so the
             last line of the report is never hidden behind it. -->
        <div
            v-else
            class="overflow-x-auto rounded-xl border border-border bg-card pb-4"
        >
            <table class="w-full border-collapse text-sm">
                <thead>
                    <!-- The groups of the stacked form, kept here as a
                         heading over the columns they hold. -->
                    <tr
                        class="divide-x divide-border border-b border-border bg-muted/50 text-left"
                    >
                        <th
                            v-for="group in groups"
                            :key="group.title"
                            :colspan="group.fields.length"
                            class="px-3 py-2 font-semibold whitespace-nowrap text-foreground"
                        >
                            {{ group.title }}
                        </th>
                    </tr>
                    <tr
                        class="divide-x divide-border border-b border-border bg-muted/50 text-left align-top"
                    >
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            class="px-3 py-2 font-medium"
                        >
                            <span
                                class="block whitespace-nowrap text-foreground"
                            >
                                {{ column.label }}
                            </span>
                            <!-- Only what the value has to reach, where
                                 there is such a value. -->
                            <span
                                v-if="column.pass"
                                class="block text-xs font-normal whitespace-nowrap text-muted-foreground"
                            >
                                {{ column.pass }}
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="divide-x divide-border align-top">
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="p-2"
                        >
                            <ProductionField
                                v-model="model"
                                :field="column"
                                :species-options="speciesOptions"
                                :bending-class-options="bendingClassOptions"
                            />
                            <InputError class="mt-1" :message="column.error" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
