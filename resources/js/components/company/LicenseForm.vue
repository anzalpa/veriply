<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import FormColorPicker from '@/components/form/FormColorPicker.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import FormSelect from '@/components/form/FormSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps({
    standards: {
        type: Array,
        default: () => [],
    },
    scales: {
        type: Array,
        default: () => [],
    },
    // Bending classes to choose from; the field only renders when provided.
    bendingClasses: {
        type: Array,
        default: () => [],
    },
    // The license being edited; null when creating a new one.
    license: {
        type: Object,
        default: null,
    },
    // URL the form submits to.
    action: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        default: 'post',
    },
    submitLabel: {
        type: String,
        required: true,
    },
    processingLabel: {
        type: String,
        required: true,
    },
    cancelHref: {
        type: String,
        required: true,
    },
});

const standardOptions = props.standards.map((standard) => ({
    value: String(standard.id),
    label: `${standard.code} — ${standard.name}`,
}));

const scaleOptions = props.scales.map((scale) => ({
    value: scale.value,
    label: scale.label,
}));

const bendingClassOptions = props.bendingClasses.map((bendingClass) => ({
    value: String(bendingClass.id),
    label: bendingClass.name,
}));

const form = useForm({
    standard_id: props.license ? String(props.license.standard_id ?? '') : '',
    ...(props.bendingClasses.length > 0
        ? {
              bending_class_id: props.license
                  ? String(props.license.bending_class_id ?? '')
                  : '',
          }
        : {}),
    color: props.license?.color ?? '',
    cml_number: props.license?.cml_number ?? '',
    invoice_number_pattern: props.license?.invoice_number_pattern ?? '',
    granted_at: props.license?.granted_at ?? '',
    valid_till: props.license?.valid_till ?? '',
    scale: props.license?.scale ?? '',
    brands: [...(props.license?.brands ?? [])],
});

// The header shows a license by its standard, so the color swatches preview
// that same letter.
const previewName = computed(
    () =>
        props.standards.find(
            (standard) => String(standard.id) === form.standard_id,
        )?.code ?? '',
);

const addBrand = () => {
    form.brands.push('');
};

const removeBrand = (index) => {
    form.brands.splice(index, 1);
};

const submit = () => {
    if (props.method === 'put') {
        form.put(props.action);

        return;
    }

    form.post(props.action);
};
</script>

<template>
    <form novalidate class="space-y-6" @submit.prevent="submit">
        <FormGroup
            title="License details"
            description="The certification details as granted by the bureau."
        >
            <FormGroupRow
                label="Standard"
                description="The Indian Standard this license is issued under."
                :error="form.errors.standard_id"
            >
                <FormSelect
                    v-model="form.standard_id"
                    :options="standardOptions"
                    placeholder="Select a standard..."
                />
            </FormGroupRow>

            <FormGroupRow
                v-if="bendingClasses.length > 0"
                label="Bending class"
                description="Determines the pass values of the static bending strength tests."
                :error="form.errors.bending_class_id"
            >
                <FormSelect
                    v-model="form.bending_class_id"
                    :options="bendingClassOptions"
                    placeholder="Select a bending class..."
                />
            </FormGroupRow>

            <FormGroupRow
                label="Color"
                description="The color of the license's chip in the header."
                :error="form.errors.color"
            >
                <FormColorPicker
                    v-model="form.color"
                    :preview-name="previewName"
                />
            </FormGroupRow>

            <FormGroupRow
                label="CML number"
                description="The certification mark license number."
                html-for="cml_number"
                :error="form.errors.cml_number"
            >
                <Input
                    id="cml_number"
                    v-model="form.cml_number"
                    required
                    placeholder="e.g. 1234567"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Granted date"
                description="The date the license was granted."
                html-for="granted_at"
                :error="form.errors.granted_at"
            >
                <Input
                    id="granted_at"
                    v-model="form.granted_at"
                    type="date"
                    required
                />
            </FormGroupRow>

            <FormGroupRow
                label="Valid till"
                description="The date the license validity ends."
                html-for="valid_till"
                :error="form.errors.valid_till"
            >
                <Input
                    id="valid_till"
                    v-model="form.valid_till"
                    type="date"
                    required
                />
            </FormGroupRow>

            <FormGroupRow
                label="Scale"
                description="The scale of the licensed unit."
                :error="form.errors.scale"
            >
                <FormSelect
                    v-model="form.scale"
                    :options="scaleOptions"
                    placeholder="Select a scale..."
                />
            </FormGroupRow>

            <FormGroupRow
                label="Brand names"
                description="Optional brand names covered by this license."
                :error="form.errors.brands"
            >
                <div class="space-y-2">
                    <div
                        v-for="(brand, index) in form.brands"
                        :key="index"
                        class="space-y-1"
                    >
                        <div class="flex items-center gap-2">
                            <Input
                                v-model="form.brands[index]"
                                :placeholder="`Brand name ${index + 1}`"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                :aria-label="`Remove brand name ${index + 1}`"
                                @click="removeBrand(index)"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                        <InputError :message="form.errors[`brands.${index}`]" />
                    </div>

                    <Button type="button" variant="outline" @click="addBrand">
                        <Plus />
                        Add brand
                    </Button>
                </div>
            </FormGroupRow>
        </FormGroup>

        <FormGroup
            title="Invoice numbering"
            description="Used to suggest the next invoice number when book keeping."
        >
            <FormGroupRow
                label="Invoice number pattern"
                description="Use X where the sequential number goes, e.g. APB-X. Leave blank to disable auto-numbering."
                html-for="invoice_number_pattern"
                :error="form.errors.invoice_number_pattern"
            >
                <Input
                    id="invoice_number_pattern"
                    v-model="form.invoice_number_pattern"
                    placeholder="e.g. APB-X"
                    class="max-w-64"
                />
            </FormGroupRow>
        </FormGroup>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? processingLabel : submitLabel }}
            </Button>
            <Button variant="outline" as-child>
                <Link :href="cancelHref">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
