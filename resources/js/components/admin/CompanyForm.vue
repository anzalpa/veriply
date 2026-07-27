<script setup>
import { useForm } from '@inertiajs/vue3';
import FormColorPicker from '@/components/form/FormColorPicker.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps({
    // The company being edited; null when creating a new one.
    company: {
        type: Object,
        default: null,
    },
    // URL the company form submits to.
    action: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        default: 'post',
    },
    // When true, the server redirects back instead of to the companies
    // index, so inline flows (e.g. a sheet) keep the current page.
    stay: {
        type: Boolean,
        default: false,
    },
    submitLabel: {
        type: String,
        default: 'Create company',
    },
    processingLabel: {
        type: String,
        default: 'Creating...',
    },
});

const form = useForm({
    name: props.company?.name ?? '',
    color: props.company?.color ?? '',
    stay: props.stay,
});

const submit = () => {
    if (props.method === 'put') {
        form.put(props.action, { preserveScroll: true });

        return;
    }

    form.post(props.action, {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'color'),
    });
};
</script>

<template>
    <form novalidate class="space-y-6" @submit.prevent="submit">
        <FormGroup
            title="Company details"
            description="Basic information about the company."
        >
            <FormGroupRow
                label="Name"
                description="The company's display name across the application."
                html-for="company-name"
                :error="form.errors.name"
            >
                <Input
                    id="company-name"
                    v-model="form.name"
                    required
                    placeholder="Company name"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Color"
                description="The color of the company's chip in the header."
                :error="form.errors.color"
            >
                <FormColorPicker
                    v-model="form.color"
                    :preview-name="form.name"
                />
            </FormGroupRow>
        </FormGroup>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? processingLabel : submitLabel }}
            </Button>
            <slot name="secondary-action" />
        </div>
    </form>
</template>
