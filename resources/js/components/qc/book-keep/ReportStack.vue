<script setup>
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import ReportField from '@/components/qc/book-keep/ReportField.vue';

defineProps({
    // The report as groups of fields: a group per section of the stacked
    // form, holding the same fields the table lays out as columns. Each
    // group carries the record its fields write into, so a report with a
    // row per sheet size stacks as a group per size.
    groups: { type: Array, required: true },
});
</script>

<template>
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <FormGroup
            v-for="group in groups"
            :key="group.key ?? group.title"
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
                <ReportField v-model="group.record" :field="field" />
            </FormGroupRow>
        </FormGroup>
    </div>
</template>
