<script setup>
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ReportStack from '@/components/qc/book-keep/ReportStack.vue';
import ReportTable from '@/components/qc/book-keep/ReportTable.vue';
import { useReportLayout } from '@/composables/useReportLayout';
import {
    allowedPercentRange,
    allowedRange,
    formatRange,
    inRange,
    toleranceFor,
} from '@/lib/dimensionTolerances';
import { generateReportDate } from '@/lib/reportDate';

// The dimension rows being built, owned by the book keep page.
const model = defineModel({ type: Array, required: true });

const props = defineProps({
    // Validation messages from the final save, keyed "dimension_rows.*".
    errors: { type: Object, default: () => ({}) },
    // The invoice draft whose sheet sizes are measured here.
    invoice: { type: Object, required: true },
    dimensions: { type: Array, default: () => [] },
    workingDays: { type: Array, default: () => [] },
    // The tolerances of the license's standard, which the pass range of
    // every measurement is worked out from.
    tolerances: { type: Array, default: () => [] },
});

// Where a generated measurement sits inside its pass range: boards are cut
// a little oversize, so the value lands just above nominal rather than in
// the middle of the tolerance.
const OVERSIZE_MIN = 0.05;
const OVERSIZE_MAX = 0.3;

// How much of the remaining thickness headroom the measured range spans.
const THICKNESS_SPREAD = 0.4;

// Where a maximum-only deviation lands, as a share of its limit.
const DEVIATION_MIN = 0.15;
const DEVIATION_MAX = 0.5;

// Workmanship is not measured, it is confirmed.
const WORKMANSHIP = 'Confirm';

// How many sheets are sampled: a round number, fewer than the quantity
// sold of that size and never more than ten.
const SAMPLE_SIZES = [10, 5, 3, 2, 1];

const sampleCount = (quantity) =>
    SAMPLE_SIZES.find((size) => size < quantity) ?? 1;

const randomBetween = (min, max, decimals) =>
    (min + Math.random() * (max - min)).toFixed(decimals);

const dimensionById = (id) =>
    props.dimensions.find((dimension) => String(dimension.id) === String(id));

/**
 * The sheet sizes sold on the invoice, one row each. A size billed on
 * more than one line is measured once, against the total quantity.
 */
const sizes = computed(() => {
    const collected = new Map();

    for (const item of props.invoice.items ?? []) {
        const dimension = dimensionById(item.dimension_id);

        if (!dimension) {
            continue;
        }

        const existing = collected.get(dimension.id);

        if (existing) {
            existing.quantity += Number(item.quantity) || 0;

            continue;
        }

        collected.set(dimension.id, {
            dimension_id: dimension.id,
            label: dimension.label,
            length_mm: Number(dimension.length_mm),
            width_mm: Number(dimension.width_mm),
            thickness_mm: Number(dimension.thickness_mm),
            quantity: Number(item.quantity) || 0,
        });
    }

    return [...collected.values()];
});

const hasTolerances = computed(() => props.tolerances.length > 0);

/**
 * The pass range of every measurement taken on a sheet size. Length, width
 * and thickness are measured in millimetres against their nominal size;
 * squareness and edge straightness are recorded as the percentage the
 * standard states them in, so their range stays in percent.
 */
const rangesFor = (size) => {
    const tolerance = (attribute) =>
        toleranceFor(props.tolerances, attribute, size.thickness_mm);

    return {
        length: allowedRange(tolerance('length'), size.length_mm),
        width: allowedRange(tolerance('width'), size.width_mm),
        thickness: allowedRange(tolerance('thickness'), size.thickness_mm),
        squareness: allowedPercentRange(tolerance('squareness')),
        edgeStraightness: allowedPercentRange(tolerance('edge_straightness')),
    };
};

const rangesByDimension = computed(
    () =>
        new Map(
            sizes.value.map((size) => [size.dimension_id, rangesFor(size)]),
        ),
);

const rangesOf = (row) => rangesByDimension.value.get(row.dimension_id) ?? null;

/** A measurement just above nominal, comfortably inside its pass range. */
const oversized = (range, nominal, decimals) => {
    if (!range) {
        return nominal.toFixed(decimals);
    }

    const headroom = range[1] - nominal;

    return randomBetween(
        nominal + headroom * OVERSIZE_MIN,
        nominal + headroom * OVERSIZE_MAX,
        decimals,
    );
};

/** A deviation well inside a maximum. */
const deviation = (range, decimals) =>
    range
        ? randomBetween(
              range[1] * DEVIATION_MIN,
              range[1] * DEVIATION_MAX,
              decimals,
          )
        : (0).toFixed(decimals);

const generatedRows = () => {
    const date = generateReportDate(props.invoice.date, props.workingDays);

    return sizes.value.map((size) => {
        const ranges = rangesFor(size);
        const thicknessMin = Number(
            oversized(ranges.thickness, size.thickness_mm, 2),
        );
        const thicknessMax = ranges.thickness
            ? thicknessMin +
              (ranges.thickness[1] - thicknessMin) * THICKNESS_SPREAD
            : thicknessMin;

        return {
            dimension_id: size.dimension_id,
            date,
            length_observed: oversized(ranges.length, size.length_mm, 2),
            width_observed: oversized(ranges.width, size.width_mm, 2),
            thickness_observed_min: thicknessMin.toFixed(2),
            thickness_observed_max: thicknessMax.toFixed(2),
            edge_straightness_percent: deviation(ranges.edgeStraightness, 2),
            squareness_percent: deviation(ranges.squareness, 2),
            workmanship: WORKMANSHIP,
            remark: `${sampleCount(size.quantity)} samples tested`,
        };
    });
};

// The sizes and quantities the rows were generated from. Correcting the
// invoice changes what has to be measured, so the rows follow it.
const signature = computed(() =>
    sizes.value
        .map((size) => `${size.dimension_id}:${size.quantity}`)
        .join('|'),
);

watch(
    [signature, () => props.invoice.date],
    () => {
        model.value = generatedRows();
    },
    { immediate: model.value.length === 0 },
);

/** Which of a row's measurements fall inside their pass range. */
const checksOf = (row) => {
    const ranges = rangesOf(row);

    if (!ranges) {
        return null;
    }

    return {
        length: inRange(row.length_observed, ranges.length),
        width: inRange(row.width_observed, ranges.width),
        thicknessMin: inRange(row.thickness_observed_min, ranges.thickness),
        thicknessMax: inRange(row.thickness_observed_max, ranges.thickness),
        edgeStraightness: inRange(
            row.edge_straightness_percent,
            ranges.edgeStraightness,
        ),
        squareness: inRange(row.squareness_percent, ranges.squareness),
    };
};

const rowPassed = (row) => {
    const checks = checksOf(row);

    return checks === null || Object.values(checks).every(Boolean);
};

const sizeFor = (row) =>
    sizes.value.find((size) => size.dimension_id === row.dimension_id);

const percentRange = (range) => (range ? `${formatRange(range)} %` : '');

/**
 * One sheet size as a list of fields, which the stack shows as a group of
 * rows and the table as a line of columns. `pass` is the range the value
 * has to fall inside, shown under the field either way.
 */
const fieldsFor = (row, index, { includeSize = true } = {}) => {
    const ranges = rangesOf(row) ?? {};
    const checks = checksOf(row) ?? {};
    const size = sizeFor(row);
    const error = (field) => props.errors[`dimension_rows.${index}.${field}`];

    return [
        {
            key: 'date',
            label: 'Date',
            description: 'One week before the invoice, a working day.',
            hint: '1 week before invoice',
            type: 'date',
            width: 'w-40',
            error: error('date'),
        },
        ...(includeSize
            ? [
                  {
                      key: 'size',
                      label: 'Size and thickness',
                      description: 'Taken from the invoice line items.',
                      hint: 'From the invoice',
                      control: 'static',
                      value: size?.label ?? '—',
                      note: `${size?.quantity ?? 0} sheets sold`,
                  },
              ]
            : []),
        {
            key: 'length_observed',
            label: 'Length',
            description: `Passes between ${formatRange(ranges.length)} mm`,
            hint: 'Observed, mm',
            pass: ranges.length ? `${formatRange(ranges.length)} mm` : '',
            type: 'number',
            step: '0.01',
            numeric: true,
            width: 'w-28',
            invalid: checks.length === false,
            error: error('length_observed'),
        },
        {
            key: 'width_observed',
            label: 'Width',
            description: `Passes between ${formatRange(ranges.width)} mm`,
            hint: 'Observed, mm',
            pass: ranges.width ? `${formatRange(ranges.width)} mm` : '',
            type: 'number',
            step: '0.01',
            numeric: true,
            width: 'w-28',
            invalid: checks.width === false,
            error: error('width_observed'),
        },
        {
            key: 'thickness',
            label: 'Thickness',
            description: `Passes between ${formatRange(ranges.thickness)} mm`,
            hint: 'Observed min – max, mm',
            pass: ranges.thickness ? `${formatRange(ranges.thickness)} mm` : '',
            control: 'range',
            from: 'thickness_observed_min',
            to: 'thickness_observed_max',
            step: '0.01',
            invalidFrom: checks.thicknessMin === false,
            invalidTo: checks.thicknessMax === false,
            error:
                error('thickness_observed_min') ??
                error('thickness_observed_max'),
        },
        {
            key: 'edge_straightness_percent',
            label: 'Edge straightness',
            description: `Passes between ${percentRange(ranges.edgeStraightness)}`,
            hint: 'Observed, %',
            pass: percentRange(ranges.edgeStraightness),
            type: 'number',
            step: '0.01',
            numeric: true,
            suffix: '%',
            width: 'w-24',
            invalid: checks.edgeStraightness === false,
            error: error('edge_straightness_percent'),
        },
        {
            key: 'squareness_percent',
            label: 'Squareness',
            description: `Passes between ${percentRange(ranges.squareness)}`,
            hint: 'Observed, %',
            pass: percentRange(ranges.squareness),
            type: 'number',
            step: '0.01',
            numeric: true,
            suffix: '%',
            width: 'w-24',
            invalid: checks.squareness === false,
            error: error('squareness_percent'),
        },
        {
            key: 'workmanship',
            label: 'Workmanship',
            description: 'Confirmed by eye, not measured.',
            hint: 'Confirmed, not measured',
            width: 'w-28',
            error: error('workmanship'),
        },
        {
            key: 'remark',
            label: 'Remark',
            description: 'How many sheets of this size were sampled.',
            hint: 'Sheets sampled',
            width: 'w-40',
            error: error('remark'),
        },
        ...(hasTolerances.value
            ? [
                  {
                      key: 'result',
                      label: 'Result',
                      description: 'Passed when every measurement is in range.',
                      hint: 'Passed when all in range',
                      control: 'badge',
                      passed: rowPassed(row),
                  },
              ]
            : []),
    ];
};

// Stacked, a sheet size is a group of its own, so its label heads the group
// rather than sitting in a field.
const groups = computed(() =>
    model.value.map((row, index) => ({
        key: row.dimension_id,
        title: sizeFor(row)?.label ?? 'Sheet size',
        description: `${sizeFor(row)?.quantity ?? 0} sheets sold`,
        record: row,
        fields: fieldsFor(row, index, { includeSize: false }),
    })),
);

const lines = computed(() =>
    model.value.map((row, index) => ({
        key: row.dimension_id,
        record: row,
        groups: [{ key: row.dimension_id, fields: fieldsFor(row, index) }],
        class: hasTolerances.value
            ? rowPassed(row)
                ? 'bg-green-500/10'
                : 'bg-red-500/10'
            : '',
    })),
);

const { layout } = useReportLayout();
</script>

<template>
    <div class="space-y-4">
        <p
            v-if="model.length === 0"
            class="rounded-xl border border-dashed border-border bg-muted/40 p-6 text-center text-sm text-muted-foreground"
        >
            Add the invoice line items first — each sheet size sold is measured
            here.
        </p>

        <template v-else>
            <p
                v-if="!hasTolerances"
                class="rounded-xl border border-dashed border-border bg-muted/40 p-4 text-sm text-muted-foreground"
            >
                The standard on this license has no tolerance table recorded, so
                no pass ranges are shown. The measurements below are the nominal
                sizes and can be typed over.
            </p>

            <ReportStack v-if="layout === 'stack'" :groups="groups" />

            <ReportTable v-else :lines="lines" />
        </template>

        <InputError :message="errors.dimension_rows" />
    </div>
</template>
