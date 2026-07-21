<script setup>
import { Head } from '@inertiajs/vue3';
import { Check, FileText, Layers, Ruler, SquareStack } from '@lucide/vue';
import { computed, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import CoreVeneerStep from '@/components/qc/book-keep/CoreVeneerStep.vue';
import DimensionStep from '@/components/qc/book-keep/DimensionStep.vue';
import FaceVeneerStep from '@/components/qc/book-keep/FaceVeneerStep.vue';
import InvoiceStep from '@/components/qc/book-keep/InvoiceStep.vue';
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
import { index as bookKeepIndex } from '@/routes/qc/book-keep';

defineProps({
    nextInvoiceNumber: { type: String, default: null },
    workingDays: { type: Array, default: () => [] },
    coreVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSuppliers: { type: Array, default: () => [] },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Book keep', href: bookKeepIndex().url },
];

/**
 * The invoice must be uploaded and parsed before any of the test report
 * steps become available, since every report hangs off the invoice.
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
        title: 'Core veneer',
        description: 'Core veneer test report.',
        icon: Layers,
    },
    {
        step: 3,
        title: 'Face veneer',
        description: 'Face veneer test report.',
        icon: SquareStack,
    },
    {
        step: 4,
        title: 'Dimension',
        description: 'Dimension test report.',
        icon: Ruler,
    },
];

const currentStep = ref(1);

// The saved invoice, with the sheet sizes the test report steps measure.
const invoice = ref(null);

/**
 * The furthest step the user has reached. Clicking a step only goes back
 * to an already visited step; moving forward happens through the Next
 * button so no step can be skipped. Once every step has been visited,
 * the step navigation works in both directions.
 */
const furthestStep = ref(1);

const isLastStep = computed(() => currentStep.value === steps.length);

const goToNextStep = () => {
    currentStep.value += 1;
    furthestStep.value = Math.max(furthestStep.value, currentStep.value);
};

const onInvoiceCleared = () => {
    invoice.value = null;
    currentStep.value = 1;
    furthestStep.value = 1;
};

// The invoice is reviewed in the form before it is saved, so once it
// comes back saved the test reports can be recorded straight away.
const onInvoiceSaved = (savedInvoice) => {
    invoice.value = savedInvoice;
    goToNextStep();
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
                    class="z-10 flex flex-col items-center gap-3 rounded-md p-1"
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

        <div class="rounded-2xl border border-border bg-card p-6">
            <InvoiceStep
                v-show="currentStep === 1"
                :next-invoice-number="nextInvoiceNumber"
                :consignees="consignees"
                :dimensions="dimensions"
                :countries="countries"
                :states="states"
                :districts="districts"
                @saved="onInvoiceSaved"
                @cleared="onInvoiceCleared"
            />

            <CoreVeneerStep
                v-if="currentStep === 2 && invoice"
                :invoice="invoice"
                :working-days="workingDays"
                :species="coreVeneerSpecies"
            />

            <FaceVeneerStep
                v-if="currentStep === 3 && invoice"
                :invoice="invoice"
                :working-days="workingDays"
                :suppliers="faceVeneerSuppliers"
                :species="faceVeneerSpecies"
            />

            <DimensionStep
                v-if="currentStep === 4 && invoice"
                :invoice="invoice"
                :working-days="workingDays"
            />
        </div>

        <!-- Saving the invoice moves the step on by itself, so Next only
             carries the report steps that follow it. -->
        <div v-if="currentStep > 1 && !isLastStep" class="flex justify-end">
            <Button @click="goToNextStep">Next</Button>
        </div>
    </div>
</template>
