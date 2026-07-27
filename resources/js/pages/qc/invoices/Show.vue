<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Filter } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import InvoiceSummary from '@/components/qc/invoice/InvoiceSummary.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { dashboard } from '@/routes';

// The same shape the book keep preview is given, so a saved invoice reads
// back exactly as it was checked before it was written.
const props = defineProps({
    invoiceId: { type: Number, required: true },
    invoice: { type: Object, required: true },
    coreVeneer: { type: Object, required: true },
    faceVeneer: { type: Object, required: true },
    dimensionRows: { type: Array, default: () => [] },
    staticBending: { type: Object, required: true },
    production: { type: Object, required: true },
    productionDefaults: { type: Object, required: true },
    recorded: { type: Object, default: () => ({}) },
    // The invoices either side of this one in the list it was opened from,
    // or null at either end of that list.
    previous: { type: Object, default: null },
    next: { type: Object, default: null },
    // The filters that list was narrowed by, worded for the reader.
    filterSummary: { type: Array, default: () => [] },
    // Back to the list, still narrowed the way it was left.
    listUrl: { type: String, required: true },
    bendingClasses: { type: Array, default: () => [] },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    coreVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSuppliers: { type: Array, default: () => [] },
});

const breadcrumbs = computed(() => [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Invoices', href: props.listUrl },
    { title: props.invoice.invoice_no, href: '#' },
]);

/**
 * What the step lands on, told plainly enough to be worth reading before
 * clicking: which invoice, and what the list it comes from is narrowed to.
 *
 * @param {string} direction Which way the step goes.
 * @param {object|null} neighbour The invoice that way, if there is one.
 * @returns {string[]} The lines of the tooltip.
 */
const tooltipLines = (direction, neighbour) => {
    if (neighbour === null) {
        return [
            props.filterSummary.length > 0
                ? `No ${direction} invoice in the filtered list`
                : `No ${direction} invoice`,
        ];
    }

    return [
        `${direction === 'previous' ? 'Previous' : 'Next'}: ${neighbour.invoice_no}`,
        `Dated ${neighbour.date}`,
    ];
};
</script>

<template>
    <Head :title="`Invoice ${invoice.invoice_no}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="`Invoice ${invoice.invoice_no}`"
                :description="`Dated ${invoice.date}. Every report recorded against this invoice.`"
            />

            <TooltipProvider :delay-duration="200">
                <div class="flex shrink-0 items-center gap-2">
                    <!-- What the steps are moving through, said once beside
                         them rather than only inside a tooltip. -->
                    <Tooltip v-if="filterSummary.length > 0">
                        <TooltipTrigger as-child>
                            <Badge variant="secondary" class="gap-1">
                                <Filter class="size-3" />
                                {{ filterSummary.length }} filtered
                            </Badge>
                        </TooltipTrigger>
                        <TooltipContent>
                            <span class="block font-medium">
                                Stepping through invoices where
                            </span>
                            <span
                                v-for="line in filterSummary"
                                :key="line"
                                class="block"
                            >
                                {{ line }}
                            </span>
                        </TooltipContent>
                    </Tooltip>

                    <Tooltip>
                        <TooltipTrigger as-child>
                            <!-- A span so the tooltip still opens on hover
                                 when there is nowhere to go. -->
                            <span>
                                <Button
                                    v-if="previous"
                                    as-child
                                    variant="outline"
                                    size="icon-sm"
                                    class="active:scale-[0.97]"
                                >
                                    <Link
                                        :href="previous.url"
                                        aria-label="Previous invoice"
                                    >
                                        <ChevronLeft class="size-4" />
                                    </Link>
                                </Button>
                                <Button
                                    v-else
                                    variant="outline"
                                    size="icon-sm"
                                    disabled
                                    aria-label="No previous invoice"
                                >
                                    <ChevronLeft class="size-4" />
                                </Button>
                            </span>
                        </TooltipTrigger>
                        <TooltipContent>
                            <span
                                v-for="line in tooltipLines(
                                    'previous',
                                    previous,
                                )"
                                :key="line"
                                class="block"
                            >
                                {{ line }}
                            </span>
                        </TooltipContent>
                    </Tooltip>

                    <Tooltip>
                        <TooltipTrigger as-child>
                            <span>
                                <Button
                                    v-if="next"
                                    as-child
                                    variant="outline"
                                    size="icon-sm"
                                    class="active:scale-[0.97]"
                                >
                                    <Link
                                        :href="next.url"
                                        aria-label="Next invoice"
                                    >
                                        <ChevronRight class="size-4" />
                                    </Link>
                                </Button>
                                <Button
                                    v-else
                                    variant="outline"
                                    size="icon-sm"
                                    disabled
                                    aria-label="No next invoice"
                                >
                                    <ChevronRight class="size-4" />
                                </Button>
                            </span>
                        </TooltipTrigger>
                        <TooltipContent>
                            <span
                                v-for="line in tooltipLines('next', next)"
                                :key="line"
                                class="block"
                            >
                                {{ line }}
                            </span>
                        </TooltipContent>
                    </Tooltip>
                </div>
            </TooltipProvider>
        </div>

        <InvoiceSummary
            :invoice="invoice"
            :core-veneer="coreVeneer"
            :face-veneer="faceVeneer"
            :dimension-rows="dimensionRows"
            :static-bending="staticBending"
            :production="production"
            :production-defaults="productionDefaults"
            :recorded="recorded"
            :bending-classes="bendingClasses"
            :consignees="consignees"
            :dimensions="dimensions"
            :core-veneer-species="coreVeneerSpecies"
            :face-veneer-species="faceVeneerSpecies"
            :face-veneer-suppliers="faceVeneerSuppliers"
        />
    </div>
</template>
