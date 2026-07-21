<script setup>
import { useHttp } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { generateReportDate } from '@/lib/reportDate';
import { store as dimensionStore } from '@/routes/qc/book-keep/dimension-reports';

const props = defineProps({
    invoice: { type: Object, required: true },
    workingDays: { type: Array, default: () => [] },
});

// How far the observed measurements sit from the nominal size. The
// system generates values inside these margins; every field stays
// editable, and the equations that will replace them go here.
const OBSERVED = {
    lengthMin: 0.5,
    lengthMax: 1.5,
    widthMin: 0.5,
    widthMax: 1.5,
    thicknessMin: 0.05,
    thicknessMax: 0.15,
    thicknessSpread: 0.2,
    edgeStraightnessMin: 0.2,
    edgeStraightnessMax: 0.5,
    squarenessMin: 0.1,
    squarenessMax: 0.4,
};

// Workmanship is not measured, it is confirmed.
const WORKMANSHIP = 'Confirm';

// How many sheets are sampled: a round number, fewer than the quantity
// sold of that size and never more than ten.
const SAMPLE_SIZES = [10, 5, 3, 2, 1];

const sampleCount = (quantity) =>
    SAMPLE_SIZES.find((size) => size < quantity) ?? 1;

const randomInRange = (min, max, decimals) =>
    (min + Math.random() * (max - min)).toFixed(decimals);

/**
 * The sheet sizes sold on the invoice, one row each. A size billed on
 * more than one line is measured once, against the total quantity.
 */
const invoiceSizes = () => {
    const sizes = new Map();

    for (const item of props.invoice.items ?? []) {
        const existing = sizes.get(item.dimension_id);

        if (existing) {
            existing.quantity += Number(item.quantity);

            continue;
        }

        sizes.set(item.dimension_id, {
            dimension_id: item.dimension_id,
            label: item.dimension,
            length_mm: Number(item.length_mm),
            width_mm: Number(item.width_mm),
            thickness_mm: Number(item.thickness_mm),
            quantity: Number(item.quantity),
        });
    }

    return [...sizes.values()];
};

// The nominal size each row was generated from, kept aside so the row
// can show what was sold without sending it back to the server.
const sizes = ref([]);

const generatedRows = () => {
    sizes.value = invoiceSizes();
    const date = generateReportDate(props.invoice.date, props.workingDays);

    return sizes.value.map((size) => {
        const thicknessMin =
            size.thickness_mm +
            Number(
                randomInRange(OBSERVED.thicknessMin, OBSERVED.thicknessMax, 2),
            );

        return {
            dimension_id: size.dimension_id,
            date,
            length_observed: (
                size.length_mm +
                Number(randomInRange(OBSERVED.lengthMin, OBSERVED.lengthMax, 2))
            ).toFixed(2),
            width_observed: (
                size.width_mm +
                Number(randomInRange(OBSERVED.widthMin, OBSERVED.widthMax, 2))
            ).toFixed(2),
            thickness_observed_min: thicknessMin.toFixed(2),
            thickness_observed_max: (
                thicknessMin + OBSERVED.thicknessSpread
            ).toFixed(2),
            edge_straightness: randomInRange(
                OBSERVED.edgeStraightnessMin,
                OBSERVED.edgeStraightnessMax,
                2,
            ),
            squareness: randomInRange(
                OBSERVED.squarenessMin,
                OBSERVED.squarenessMax,
                2,
            ),
            workmanship: WORKMANSHIP,
            remark: `${sampleCount(size.quantity)} samples tested`,
        };
    });
};

const http = useHttp({
    invoice_id: props.invoice.id,
    rows: generatedRows(),
});

const saved = ref(false);

// Regenerate whenever a different invoice reaches this step.
watch(
    () => props.invoice.id,
    () => {
        http.invoice_id = props.invoice.id;
        http.rows = generatedRows();
        http.clearErrors();
        saved.value = false;
    },
);

const columns = [
    { key: 'date', label: 'Date', hint: '1 week before invoice' },
    { key: 'size', label: 'Size and thickness', hint: 'From the invoice' },
    { key: 'length', label: 'Length', hint: 'Observed, mm' },
    { key: 'width', label: 'Width', hint: 'Observed, mm' },
    { key: 'thickness', label: 'Thickness', hint: 'Observed min – max, mm' },
    { key: 'edge', label: 'Edge straightness', hint: 'Observed, mm' },
    { key: 'squareness', label: 'Squareness', hint: 'Observed, mm' },
    {
        key: 'workmanship',
        label: 'Workmanship',
        hint: 'Confirmed, not measured',
    },
    { key: 'remark', label: 'Remark', hint: 'Sheets sampled' },
];

const submit = () => {
    http.post(dimensionStore.url(), {
        onSuccess: () => {
            saved.value = true;
        },
    });
};
</script>

<template>
    <div class="space-y-6">
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full border-collapse text-sm">
                <thead>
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
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                {{ column.hint }}
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(row, index) in http.rows"
                        :key="row.dimension_id"
                        class="divide-x divide-border border-b border-border align-top last:border-b-0"
                    >
                        <td class="p-2">
                            <Input v-model="row.date" type="date" />
                            <InputError
                                class="mt-1"
                                :message="http.errors[`rows.${index}.date`]"
                            />
                        </td>
                        <td class="p-2 whitespace-nowrap">
                            <span class="font-medium">
                                {{ sizes[index]?.label }}
                            </span>
                            <span class="block text-xs text-muted-foreground">
                                {{ sizes[index]?.quantity }} sheets sold
                            </span>
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.length_observed"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                :aria-label="`Observed length for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[`rows.${index}.length_observed`]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.width_observed"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                :aria-label="`Observed width for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[`rows.${index}.width_observed`]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <div class="flex items-center gap-1">
                                <Input
                                    v-model="row.thickness_observed_min"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-20 text-right"
                                    :aria-label="`Minimum observed thickness for line ${index + 1}`"
                                />
                                <span class="text-muted-foreground">–</span>
                                <Input
                                    v-model="row.thickness_observed_max"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-20 text-right"
                                    :aria-label="`Maximum observed thickness for line ${index + 1}`"
                                />
                            </div>
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[
                                        `rows.${index}.thickness_observed_min`
                                    ] ??
                                    http.errors[
                                        `rows.${index}.thickness_observed_max`
                                    ]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.edge_straightness"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                :aria-label="`Edge straightness for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[
                                        `rows.${index}.edge_straightness`
                                    ]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.squareness"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                :aria-label="`Squareness for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[`rows.${index}.squareness`]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.workmanship"
                                class="w-28"
                                :aria-label="`Workmanship for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="
                                    http.errors[`rows.${index}.workmanship`]
                                "
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="row.remark"
                                class="w-40"
                                :aria-label="`Remark for line ${index + 1}`"
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors[`rows.${index}.remark`]"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <InputError :message="http.errors.rows" />

        <div class="flex items-center gap-3">
            <Button :disabled="http.processing" @click="submit">
                {{ http.processing ? 'Saving...' : 'Save report' }}
            </Button>
            <span
                v-if="saved && !http.isDirty"
                class="flex items-center gap-1.5 text-sm text-muted-foreground"
            >
                <CheckCircle2 class="size-4 text-green-600" />
                Saved
            </span>
        </div>
    </div>
</template>
