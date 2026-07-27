<script setup>
import { computed } from 'vue';
import InfoBanner from '@/components/form/InfoBanner.vue';
import InvoiceSummary from '@/components/qc/invoice/InvoiceSummary.vue';

const props = defineProps({
    invoice: { type: Object, required: true },
    coreVeneer: { type: Object, required: true },
    faceVeneer: { type: Object, required: true },
    dimensionRows: { type: Array, default: () => [] },
    staticBending: { type: Object, required: true },
    production: { type: Object, required: true },
    // The production details settled by the license, not entered.
    productionDefaults: { type: Object, required: true },
    bendingClasses: { type: Array, default: () => [] },
    // Validation messages from the final save, shown here because the
    // fields they belong to live on the steps behind this one.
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

const errorCount = computed(() => Object.keys(props.errors).length);

// The prefixes the summary splits its sections by. Anything outside them
// belongs to no section and would go unread, so it is listed here.
const SECTION_PREFIXES = [
    'invoice.',
    'production.',
    'dimension_rows',
    'static_bending.',
    'core_veneer.',
    'face_veneer.',
];

const looseErrors = computed(() =>
    Object.entries(props.errors)
        .filter(
            ([field]) =>
                !SECTION_PREFIXES.some((prefix) => field.startsWith(prefix)),
        )
        .map(([, message]) => message),
);
</script>

<template>
    <div class="space-y-4">
        <InfoBanner v-if="errorCount > 0" variant="error">
            The entry could not be saved. The sections marked below carry
            {{ errorCount === 1 ? 'the problem' : 'the problems' }} — open a
            section to read {{ errorCount === 1 ? 'it' : 'them' }}, or edit the
            step it belongs to.
            <ul
                v-if="looseErrors.length > 0"
                class="mt-1 list-inside list-disc"
            >
                <li v-for="message in looseErrors" :key="message">
                    {{ message }}
                </li>
            </ul>
        </InfoBanner>

        <InfoBanner v-else>
            Nothing has been saved yet. Check the invoice and its reports, then
            confirm to record them all together.
        </InfoBanner>

        <InvoiceSummary
            editable
            :invoice="invoice"
            :core-veneer="coreVeneer"
            :face-veneer="faceVeneer"
            :dimension-rows="dimensionRows"
            :static-bending="staticBending"
            :production="production"
            :production-defaults="productionDefaults"
            :bending-classes="bendingClasses"
            :errors="errors"
            :consignees="consignees"
            :dimensions="dimensions"
            :core-veneer-species="coreVeneerSpecies"
            :face-veneer-species="faceVeneerSpecies"
            :face-veneer-suppliers="faceVeneerSuppliers"
            @edit="emit('edit', $event)"
        />
    </div>
</template>
