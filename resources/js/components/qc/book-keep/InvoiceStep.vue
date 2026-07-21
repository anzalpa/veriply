<script setup>
import { useHttp } from '@inertiajs/vue3';
import { CloudUpload, FileText, PencilLine, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import InfoBanner from '@/components/form/InfoBanner.vue';
import InvoiceForm from '@/components/qc/book-keep/InvoiceForm.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { parse as invoiceParse } from '@/routes/qc/book-keep/invoices';

defineProps({
    nextInvoiceNumber: { type: String, default: null },
    consignees: { type: Array, default: () => [] },
    dimensions: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const emit = defineEmits(['saved', 'cleared']);

const MAX_FILE_SIZE = 10 * 1024 * 1024;

// The invoice step moves through these states: waiting for input
// ('empty', uploading or entering manually), reading an upload on the
// server ('parsing'), filling in the form ('form'), or done ('saved').
const status = ref('empty');

// Whether the invoice is uploaded as a PDF or entered manually.
const mode = ref('upload');

const modes = [
    {
        value: 'upload',
        title: 'Upload PDF',
        description: 'Read the details from the invoice automatically.',
        icon: CloudUpload,
    },
    {
        value: 'manual',
        title: 'Enter manually',
        description: 'Type the invoice details and line items yourself.',
        icon: PencilLine,
    },
];

// The invoice number confirmed once the invoice is saved.
const savedInvoiceNo = ref('');

const onSaved = (savedInvoice) => {
    savedInvoiceNo.value = savedInvoice.invoice_no;
    status.value = 'saved';
    // Passed on whole: the report steps measure its sheet sizes.
    emit('saved', savedInvoice);
};

const file = ref(null);
const fileError = ref('');
const isDraggingOver = ref(false);
const fileInput = ref(null);

// The form values read from the uploaded PDF, the consignee named on it,
// and the name the PDF is waiting under on the server, all filled in
// once parsing succeeds.
const parsedInvoice = ref(null);
const parsedConsignee = ref(null);
const parsedUpload = ref(null);

const http = useHttp({ invoice: null });

const formatFileSize = (bytes) =>
    bytes < 1024 * 1024
        ? `${Math.round(bytes / 1024)} KB`
        : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;

// Sheet sizes that are not on record yet come back without a dimension,
// so those lines need one picked before the invoice can be saved.
const unmatchedDimensionCount = computed(
    () =>
        parsedInvoice.value?.items.filter((item) => item.dimension_id === null)
            .length ?? 0,
);

const acceptFile = (candidate) => {
    fileError.value = '';

    if (!candidate) {
        return;
    }

    if (candidate.type !== 'application/pdf') {
        fileError.value = 'Only PDF invoices are accepted.';

        return;
    }

    if (candidate.size > MAX_FILE_SIZE) {
        fileError.value = 'The invoice must be smaller than 10 MB.';

        return;
    }

    file.value = candidate;
    status.value = 'parsing';

    http.invoice = candidate;
    http.post(invoiceParse.url(), {
        onSuccess: (data) => {
            parsedInvoice.value = data.invoice;
            parsedConsignee.value = data.consignee;
            parsedUpload.value = data.upload;
            status.value = 'form';
        },
        onError: (errors) => {
            file.value = null;
            status.value = 'empty';
            fileError.value =
                errors.invoice ?? 'The invoice could not be processed.';
        },
    });
};

const onFileSelected = (event) => {
    acceptFile(event.target.files?.[0]);
    event.target.value = '';
};

const onDrop = (event) => {
    isDraggingOver.value = false;
    acceptFile(event.dataTransfer?.files?.[0]);
};

const removeFile = () => {
    file.value = null;
    status.value = 'empty';
    fileError.value = '';
    parsedInvoice.value = null;
    parsedConsignee.value = null;
    parsedUpload.value = null;
    emit('cleared');
};
</script>

<template>
    <div class="space-y-6">
        <InfoBanner v-if="status === 'saved'" variant="success">
            Invoice {{ savedInvoiceNo }} has been recorded. Continue with the
            test reports.
        </InfoBanner>

        <!-- Mode switch: upload the PDF or type the invoice in. -->
        <div
            v-if="status === 'empty'"
            role="radiogroup"
            aria-label="Invoice entry mode"
            class="grid gap-3 sm:grid-cols-2"
        >
            <button
                v-for="option in modes"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="mode === option.value"
                class="flex items-start gap-3 rounded-xl border p-4 text-left transition-colors"
                :class="
                    mode === option.value
                        ? 'border-primary bg-primary/5 ring-1 ring-primary'
                        : 'border-border bg-card hover:bg-muted/50'
                "
                @click="mode = option.value"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                    :class="
                        mode === option.value
                            ? 'bg-primary/10 text-primary'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    <component :is="option.icon" class="size-5" />
                </span>
                <span class="space-y-0.5">
                    <span class="block text-sm font-medium text-foreground">
                        {{ option.title }}
                    </span>
                    <span class="block text-sm text-muted-foreground">
                        {{ option.description }}
                    </span>
                </span>
            </button>
        </div>

        <!-- Manual entry: the same form, with nothing filled in. -->
        <InvoiceForm
            v-if="status === 'empty' && mode === 'manual'"
            :next-invoice-number="nextInvoiceNumber"
            :consignees="consignees"
            :dimensions="dimensions"
            :countries="countries"
            :states="states"
            :districts="districts"
            @saved="onSaved"
        />

        <!-- Upload zone -->
        <div v-if="status === 'empty' && mode === 'upload'">
            <button
                type="button"
                class="flex w-full flex-col items-center justify-center gap-3 rounded-2xl border border-dashed p-10 text-center transition-colors"
                :class="
                    isDraggingOver
                        ? 'border-primary bg-primary/5'
                        : 'border-border bg-muted/40 hover:bg-muted/60'
                "
                @click="fileInput?.click()"
                @dragover.prevent="isDraggingOver = true"
                @dragleave.prevent="isDraggingOver = false"
                @drop.prevent="onDrop"
            >
                <span
                    class="flex size-12 items-center justify-center rounded-full bg-primary/10 text-primary"
                >
                    <CloudUpload class="size-6" />
                </span>
                <span class="space-y-1">
                    <span class="block text-sm font-medium text-foreground">
                        Upload the invoice
                    </span>
                    <span class="block text-sm text-muted-foreground">
                        Drag and drop the PDF here, or click to browse. One
                        invoice per book keep entry, up to 10 MB.
                    </span>
                </span>
            </button>
            <input
                ref="fileInput"
                type="file"
                accept="application/pdf"
                class="hidden"
                aria-label="Upload invoice PDF"
                @change="onFileSelected"
            />
            <p v-if="fileError" class="mt-2 text-sm text-destructive">
                {{ fileError }}
            </p>
        </div>

        <!-- Selected file -->
        <div
            v-else-if="status === 'parsing' || status === 'form'"
            class="flex items-center gap-3 rounded-xl border border-border bg-card p-4"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
            >
                <FileText class="size-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-foreground">
                    {{ file.name }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ formatFileSize(file.size) }}
                </p>
            </div>
            <div
                v-if="status === 'parsing'"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Spinner class="size-4" />
                Reading invoice...
            </div>
            <Button
                v-else
                variant="ghost"
                size="icon"
                aria-label="Remove invoice"
                @click="removeFile"
            >
                <X class="size-4" />
            </Button>
        </div>

        <!-- Uploaded invoice: the same form, filled in from the PDF. -->
        <div v-if="status === 'form' && parsedInvoice" class="space-y-6">
            <InfoBanner>
                These details were read from the invoice and nothing has been
                saved yet. Correct anything the PDF got wrong
                <template v-if="unmatchedDimensionCount > 0">
                    — including
                    {{ unmatchedDimensionCount }} line{{
                        unmatchedDimensionCount === 1 ? '' : 's'
                    }}
                    whose size is not on record yet —
                </template>
                then save the invoice.
            </InfoBanner>

            <InvoiceForm
                :initial="parsedInvoice"
                :consignee-draft="parsedConsignee"
                :upload="parsedUpload"
                :next-invoice-number="nextInvoiceNumber"
                :consignees="consignees"
                :dimensions="dimensions"
                :countries="countries"
                :states="states"
                :districts="districts"
                @saved="onSaved"
            />
        </div>
    </div>
</template>
