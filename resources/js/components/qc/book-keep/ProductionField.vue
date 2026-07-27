<script setup>
import FormCombobox from '@/components/form/FormCombobox.vue';
import FormSelect from '@/components/form/FormSelect.vue';
import { Input } from '@/components/ui/input';

// The production report being built, so the fields entered here write
// straight back to it.
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    // One field of the report: what it is called, how it is controlled,
    // and the value it shows when it is not typed in.
    field: { type: Object, required: true },
    speciesOptions: { type: Array, default: () => [] },
    bendingClassOptions: { type: Array, default: () => [] },
});

// How a field reads when the value in it is outside what passes.
const FAILED = 'border-destructive bg-destructive/10';

const onInput = (value) => {
    model.value[props.field.key] = value;
};
</script>

<template>
    <div :class="field.width">
        <FormCombobox
            v-if="field.control === 'combobox'"
            v-model="model[field.key]"
            :options="speciesOptions"
            placeholder="Select species"
            search-placeholder="Search species..."
            empty-text="No face veneer species yet."
        />

        <FormSelect
            v-else-if="field.control === 'select'"
            v-model="model[field.key]"
            :options="bendingClassOptions"
            placeholder="Select a bending class..."
        />

        <Input
            v-else
            :model-value="field.editable ? model[field.key] : field.value"
            :type="field.type"
            :step="field.step"
            :min="field.editable && field.type === 'number' ? 0 : undefined"
            :readonly="!field.editable && !field.disabled"
            :disabled="field.disabled"
            :class="[
                field.numeric && 'text-right tabular-nums',
                field.invalid && FAILED,
            ]"
            :aria-label="field.label"
            @update:model-value="field.editable && onInput($event)"
        />
    </div>
</template>
