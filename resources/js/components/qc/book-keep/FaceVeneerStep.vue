<script setup>
import { useHttp } from '@inertiajs/vue3';
import { CheckCircle2, XCircle } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store as faceVeneerStore } from '@/routes/qc/book-keep/face-veneer-reports';

const props = defineProps({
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

// The test date: one week before the invoice date, stepped back to the
// nearest working day on or before it.
const generateDate = () => {
    const date = new Date(`${props.invoice.date}T00:00:00`);
    date.setDate(date.getDate() - 7);

    const working =
        props.workingDays.length > 0
            ? props.workingDays
            : [1, 2, 3, 4, 5, 6, 7];

    for (let step = 0; step < 14; step += 1) {
        const iso = date.getDay() === 0 ? 7 : date.getDay();

        if (working.includes(iso)) {
            break;
        }

        date.setDate(date.getDate() - 1);
    }

    // Format from local parts; toISOString() would shift the day in
    // timezones ahead of UTC.
    const pad = (value) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
};

// A random value inside a range, generated so the report passes.
const randomInRange = (min, max, decimals) =>
    (min + Math.random() * (max - min)).toFixed(decimals);

const generatedValues = () => ({
    invoice_id: props.invoice.id,
    supplier_id: supplierOptions.value[0]?.value ?? '',
    species_id: speciesOptions.value[0]?.value ?? '',
    date: generateDate(),
    thickness: PASS.thickness.toFixed(2),
    thickness_observed: randomInRange(PASS.observedMin, PASS.observedMax, 2),
    moisture_content: randomInRange(PASS.moistureMin, PASS.moistureMax, 1),
});

const http = useHttp(generatedValues());

const saved = ref(false);

// Regenerate whenever a different invoice reaches this step.
watch(
    () => props.invoice.id,
    () => {
        Object.assign(http, generatedValues());
        http.clearErrors();
        saved.value = false;
    },
);

const inRange = (value, min, max) => {
    const number = Number(value);

    return number >= min && number <= max;
};

const passed = computed(
    () =>
        Math.abs(Number(http.thickness) - PASS.thickness) < 0.001 &&
        inRange(http.thickness_observed, PASS.observedMin, PASS.observedMax) &&
        inRange(http.moisture_content, PASS.moistureMin, PASS.moistureMax),
);

const columns = [
    {
        key: 'date',
        label: 'Date',
        hint: '1 week before invoice, a working day',
    },
    { key: 'supplier', label: 'Supplier', hint: 'Face veneer supplier' },
    { key: 'thickness', label: 'Thickness', hint: '0.30 mm' },
    { key: 'observed', label: 'Observed thickness', hint: '0.29 – 0.31 mm' },
    { key: 'moisture', label: 'Moisture content', hint: '8 – 10 %' },
    { key: 'species', label: 'Species', hint: 'Most used first' },
    { key: 'remark', label: 'Remark', hint: 'Passed when all in range' },
];

const submit = () => {
    http.post(faceVeneerStore.url(), {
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
                            <span class="block text-foreground">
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
                        class="divide-x divide-border align-top transition-colors"
                        :class="passed ? 'bg-green-500/10' : 'bg-red-500/10'"
                    >
                        <td class="p-2">
                            <Input v-model="http.date" type="date" />
                            <InputError
                                class="mt-1"
                                :message="http.errors.date"
                            />
                        </td>
                        <td class="min-w-44 p-2">
                            <FormCombobox
                                v-model="http.supplier_id"
                                :options="supplierOptions"
                                placeholder="Select supplier"
                                search-placeholder="Search suppliers..."
                                empty-text="No face veneer suppliers yet."
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors.supplier_id"
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="http.thickness"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                aria-label="Thickness"
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors.thickness"
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="http.thickness_observed"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-24 text-right"
                                aria-label="Observed thickness"
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors.thickness_observed"
                            />
                        </td>
                        <td class="p-2">
                            <Input
                                v-model="http.moisture_content"
                                type="number"
                                step="0.1"
                                min="0"
                                class="w-24 text-right"
                                aria-label="Moisture content"
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors.moisture_content"
                            />
                        </td>
                        <td class="min-w-44 p-2">
                            <FormCombobox
                                v-model="http.species_id"
                                :options="speciesOptions"
                                placeholder="Select species"
                                search-placeholder="Search species..."
                                empty-text="No face veneer species yet."
                            />
                            <InputError
                                class="mt-1"
                                :message="http.errors.species_id"
                            />
                        </td>
                        <td class="p-2">
                            <Badge
                                :variant="passed ? 'default' : 'destructive'"
                                class="gap-1"
                            >
                                <component
                                    :is="passed ? CheckCircle2 : XCircle"
                                    class="size-3"
                                />
                                {{ passed ? 'Passed' : 'Failed' }}
                            </Badge>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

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
