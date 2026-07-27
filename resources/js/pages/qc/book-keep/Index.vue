<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import {
    Activity,
    Check,
    ClipboardCheck,
    Factory,
    FileText,
    Layers,
    Ruler,
    SquareStack,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import CoreVeneerStep from '@/components/qc/book-keep/CoreVeneerStep.vue';
import DimensionStep from '@/components/qc/book-keep/DimensionStep.vue';
import FaceVeneerStep from '@/components/qc/book-keep/FaceVeneerStep.vue';
import InvoiceStep from '@/components/qc/book-keep/InvoiceStep.vue';
import PreviewStep from '@/components/qc/book-keep/PreviewStep.vue';
import ProductionStep from '@/components/qc/book-keep/ProductionStep.vue';
import ReportLayoutToggle from '@/components/qc/book-keep/ReportLayoutToggle.vue';
import StaticBendingStep from '@/components/qc/book-keep/StaticBendingStep.vue';
import { Button } from '@/components/ui/button';
import {
    Stepper,
    StepperDescription,
    StepperItem,
    StepperSeparator,
    StepperTitle,
    StepperTrigger,
} from '@/components/ui/stepper';
import { dashboard } from '@/routes';
import {
    index as bookKeepIndex,
    store as bookKeepStore,
} from '@/routes/qc/book-keep';

const props = defineProps({
    nextInvoiceNumber: { type: String, default: null },
    workingDays: { type: Array, default: () => [] },
    coreVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSuppliers: { type: Array, default: () => [] },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    // The tolerance table of the license's standard, which the dimension
    // step works its pass ranges out from.
    dimensionTolerances: { type: Array, default: () => [] },
    bendingClasses: { type: Array, default: () => [] },
    // The class the license is held at, which both the static bending and
    // the production step start out recording their report at.
    licenseBendingClassId: { type: Number, default: null },
    // The production report details settled by the license.
    production: { type: Object, required: true },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Book keep', href: bookKeepIndex().url },
];

/**
 * The invoice must be entered or uploaded before the test report steps
 * become available, since every report is measured against it. Nothing
 * is written until the preview step is confirmed.
 */
const steps = [
    {
        step: 1,
        title: 'Invoice',
        description: 'Upload and review the invoice.',
        icon: FileText,
    },
    {
        step: 2,
        title: 'Production',
        description: 'Production report.',
        icon: Factory,
    },
    {
        step: 3,
        title: 'Dimension',
        description: 'Dimension test report.',
        icon: Ruler,
    },
    {
        step: 4,
        title: 'Static bending',
        description: 'Static bending strength report.',
        icon: Activity,
    },
    {
        step: 5,
        title: 'Core veneer',
        description: 'Core veneer test report.',
        icon: Layers,
    },
    {
        step: 6,
        title: 'Face veneer',
        description: 'Face veneer test report.',
        icon: SquareStack,
    },
    {
        step: 7,
        title: 'Preview',
        description: 'Check everything, then save.',
        icon: ClipboardCheck,
    },
];

const emptyItem = () => ({
    dimension_id: '',
    quantity: '',
    square_meter: '',
    rate: '',
});

/**
 * The whole entry, held here so every step keeps its values while the
 * user moves between them, and posted in one request at the end.
 */
const form = useForm({
    invoice: {
        // A name rather than the file itself: sending the PDF here would
        // make the request multipart, and the line items do not survive
        // that encoding (every field becomes an item of its own).
        upload: null,
        consignee_id: '',
        date: '',
        // Pre-filled with the next number from the license pattern, or
        // from the PDF once one is read; editable either way.
        invoice_no: props.nextInvoiceNumber ?? '',
        tax: '',
        // Start with eight blank lines so common invoices need no extra
        // clicks.
        items: Array.from({ length: 8 }, emptyItem),
    },
    core_veneer: {
        species_id: '',
        date: '',
        thickness: '',
        thickness_observed: '',
        moisture_content: '',
    },
    face_veneer: {
        supplier_id: '',
        species_id: '',
        date: '',
        thickness: '',
        thickness_observed: '',
        moisture_content: '',
    },
    dimension_rows: [],
    static_bending: {
        dimension_id: '',
        bending_class_id: '',
        moe_along_average: '',
        moe_along_minimum: '',
        moe_across_average: '',
        moe_across_minimum: '',
        mor_along_average: '',
        mor_along_minimum: '',
        mor_across_average: '',
        mor_across_minimum: '',
    },
    production: {
        species_id: '',
        bending_class_id: '',
        date: '',
        moisture_content: '',
    },
});

const currentStep = ref(1);

/**
 * The furthest step the user has reached. Clicking a step only goes back
 * to an already visited step; moving forward happens through the Next
 * button so no step can be skipped. Once every step has been visited,
 * the step navigation works in both directions.
 */
const furthestStep = ref(1);

const isLastStep = computed(() => currentStep.value === steps.length);

// The invoice has to name a date and at least one sheet size before the
// reports measured against it mean anything.
const isInvoiceReady = computed(
    () =>
        form.invoice.date !== '' &&
        form.invoice.items.some((item) => item.dimension_id !== ''),
);

const canGoNext = computed(() => currentStep.value > 1 || isInvoiceReady.value);

const goToNextStep = () => {
    currentStep.value += 1;
    furthestStep.value = Math.max(furthestStep.value, currentStep.value);
};

// Returning to a step from the preview, to correct what it holds.
const goToStep = (step) => {
    currentStep.value = step;
};

/**
 * Every step is read from its own beginning. A long report leaves the page
 * scrolled well down, so moving between steps — by the Next button, by the
 * stepper, or from the preview — brings the top back into view.
 */
watch(currentStep, async () => {
    await nextTick();

    window.scrollTo({ top: 0, behavior: 'smooth' });
});

// Removing the uploaded PDF clears what was read from it, so the step
// starts over.
const onInvoiceCleared = () => {
    form.invoice.upload = null;
    form.invoice.consignee_id = '';
    form.invoice.date = '';
    form.invoice.invoice_no = props.nextInvoiceNumber ?? '';
    form.invoice.tax = '';
    form.invoice.items = Array.from({ length: 8 }, emptyItem);
    currentStep.value = 1;
    furthestStep.value = 1;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        invoice: {
            ...data.invoice,
            // Drop rows left completely blank so the eight default
            // lines don't each trigger a validation error.
            items: data.invoice.items.filter(
                (item) =>
                    item.dimension_id ||
                    item.quantity ||
                    item.square_meter ||
                    item.rate,
            ),
        },
    })).post(bookKeepStore.url(), { preserveScroll: true });
};
</script>

<template>
    <Head title="Book keep" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="Book keep"
            description="Upload an invoice and record the test reports tied to it."
        />

        <Stepper
            v-model="currentStep"
            :linear="false"
            class="flex w-full items-start gap-2"
        >
            <StepperItem
                v-for="step in steps"
                :key="step.step"
                v-slot="{ state }"
                class="relative flex w-full flex-col items-center justify-center"
                :step="step.step"
                :disabled="step.step > furthestStep"
            >
                <StepperSeparator
                    v-if="step.step !== steps[steps.length - 1].step"
                    class="absolute top-5 right-[calc(-50%+10px)] left-[calc(50%+20px)] block h-0.5 shrink-0 rounded-full group-data-[state=completed]:bg-primary"
                />

                <StepperTrigger
                    class="z-10 flex cursor-pointer flex-col items-center gap-3 rounded-md p-1 disabled:cursor-not-allowed"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full border shadow-xs transition-all"
                        :class="[
                            state === 'completed' || state === 'active'
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-input bg-background dark:bg-input/30',
                            state === 'active' &&
                                'ring-2 ring-ring ring-offset-2 ring-offset-background',
                        ]"
                    >
                        <Check v-if="state === 'completed'" class="size-4" />
                        <component :is="step.icon" v-else class="size-4" />
                    </span>

                    <span class="flex flex-col items-center text-center">
                        <StepperTitle
                            as="span"
                            :class="state === 'active' && 'text-primary'"
                            class="text-xs font-semibold transition sm:text-sm"
                        >
                            {{ step.title }}
                        </StepperTitle>
                        <StepperDescription
                            as="span"
                            :class="state === 'active' && 'text-primary'"
                            class="sr-only text-xs text-muted-foreground transition lg:not-sr-only"
                        >
                            {{ step.description }}
                        </StepperDescription>
                    </span>
                </StepperTrigger>
            </StepperItem>
        </Stepper>

        <div class="min-h-[28rem] rounded-2xl border border-border bg-card p-6">
            <!-- One switch for every report of the entry. The invoice is
                 entered its own way and the preview only reads back, so
                 neither of them takes it. -->
            <ReportLayoutToggle
                v-if="currentStep !== 1 && !isLastStep"
                class="mb-4"
            />

            <!-- Kept mounted so the invoice and every report hold their
                 values while the user moves between the steps. -->
            <InvoiceStep
                v-show="currentStep === 1"
                v-model="form.invoice"
                :errors="form.errors"
                :consignees="consignees"
                :dimensions="dimensions"
                :countries="countries"
                :states="states"
                :districts="districts"
                @cleared="onInvoiceCleared"
            />

            <template v-if="isInvoiceReady">
                <ProductionStep
                    v-show="currentStep === 2"
                    v-model="form.production"
                    :errors="form.errors"
                    :invoice="form.invoice"
                    :working-days="workingDays"
                    :species="faceVeneerSpecies"
                    :bending-classes="bendingClasses"
                    :defaults="production"
                />

                <DimensionStep
                    v-show="currentStep === 3"
                    v-model="form.dimension_rows"
                    :errors="form.errors"
                    :invoice="form.invoice"
                    :dimensions="dimensions"
                    :working-days="workingDays"
                    :tolerances="dimensionTolerances"
                />

                <StaticBendingStep
                    v-show="currentStep === 4"
                    v-model="form.static_bending"
                    :errors="form.errors"
                    :invoice="form.invoice"
                    :dimensions="dimensions"
                    :bending-classes="bendingClasses"
                    :license-bending-class-id="licenseBendingClassId"
                />

                <CoreVeneerStep
                    v-show="currentStep === 5"
                    v-model="form.core_veneer"
                    :errors="form.errors"
                    :invoice="form.invoice"
                    :working-days="workingDays"
                    :species="coreVeneerSpecies"
                />

                <FaceVeneerStep
                    v-show="currentStep === 6"
                    v-model="form.face_veneer"
                    :errors="form.errors"
                    :invoice="form.invoice"
                    :working-days="workingDays"
                    :suppliers="faceVeneerSuppliers"
                    :species="faceVeneerSpecies"
                />

                <PreviewStep
                    v-if="currentStep === 7"
                    :invoice="form.invoice"
                    :core-veneer="form.core_veneer"
                    :face-veneer="form.face_veneer"
                    :dimension-rows="form.dimension_rows"
                    :static-bending="form.static_bending"
                    :production="form.production"
                    :production-defaults="production"
                    :errors="form.errors"
                    :consignees="consignees"
                    :dimensions="dimensions"
                    :bending-classes="bendingClasses"
                    :core-veneer-species="coreVeneerSpecies"
                    :face-veneer-species="faceVeneerSpecies"
                    :face-veneer-suppliers="faceVeneerSuppliers"
                    @edit="goToStep"
                />
            </template>
        </div>

        <!-- Step navigation sits outside the step card: Next carries the
             entry forward, and the last step saves the whole of it. -->
        <div class="flex justify-end">
            <Button
                v-if="!isLastStep"
                :disabled="!canGoNext"
                @click="goToNextStep"
            >
                Next
            </Button>
            <Button v-else :disabled="form.processing" @click="submit">
                {{ form.processing ? 'Saving...' : 'Confirm and save' }}
            </Button>
        </div>
    </div>
</template>
