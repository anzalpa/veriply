<script setup>
import { reactive } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    nextReportNumber: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:open', 'saved']);

const testTypes = [
    'Viscosity Test',
    'Density Test',
    'Hardness Test',
    'Moisture Content',
];

const results = ['Passed', 'Failed', 'Pending'];

const form = reactive({
    reportNumber: '',
    batchNumber: '',
    testDate: new Date().toISOString().slice(0, 10),
    testType: testTypes[0],
    result: results[0],
    testedBy: '',
    observations: '',
});

const submit = () => {
    emit('saved', {
        id: Date.now(),
        reportNumber: form.reportNumber || props.nextReportNumber,
        batchNumber: form.batchNumber,
        testDate: form.testDate,
        testType: form.testType,
        result: form.result,
        testedBy: form.testedBy,
        observations: form.observations || '—',
    });

    emit('update:open', false);

    form.reportNumber = '';
    form.batchNumber = '';
    form.testedBy = '';
    form.observations = '';
};

const selectClasses =
    'border-input bg-transparent dark:bg-input/30 h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring/50';
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-[540px]">
            <DialogHeader>
                <DialogTitle>Add resin report</DialogTitle>
                <DialogDescription>
                    Record a new lab test result. It will appear at the top of
                    the table.
                </DialogDescription>
            </DialogHeader>

            <form
                novalidate
                class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                @submit.prevent="submit"
            >
                <div class="space-y-1.5">
                    <Label for="report-number">Report number</Label>
                    <Input
                        id="report-number"
                        v-model="form.reportNumber"
                        :placeholder="nextReportNumber"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <Label for="batch-number">Batch number</Label>
                    <Input
                        id="batch-number"
                        v-model="form.batchNumber"
                        placeholder="BTH-000"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <Label for="test-date">Test date</Label>
                    <Input
                        id="test-date"
                        v-model="form.testDate"
                        type="date"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <Label for="test-type">Test type</Label>
                    <select
                        id="test-type"
                        v-model="form.testType"
                        :class="selectClasses"
                    >
                        <option v-for="type in testTypes" :key="type">
                            {{ type }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <Label for="result">Result</Label>
                    <select
                        id="result"
                        v-model="form.result"
                        :class="selectClasses"
                    >
                        <option v-for="result in results" :key="result">
                            {{ result }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <Label for="tested-by">Tested by</Label>
                    <Input
                        id="tested-by"
                        v-model="form.testedBy"
                        placeholder="Full name"
                        required
                    />
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <Label for="observations">Observations</Label>
                    <textarea
                        id="observations"
                        v-model="form.observations"
                        rows="3"
                        placeholder="Notes from the lab…"
                        class="w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring/50 dark:bg-input/30"
                    />
                </div>

                <DialogFooter class="sm:col-span-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="emit('update:open', false)"
                    >
                        Cancel
                    </Button>
                    <Button type="submit">Save report</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
