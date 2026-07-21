<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import FormCombobox from '@/components/form/FormCombobox.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps({
    // Rendered in the sticky action bar at the top of the form.
    title: { type: String, required: true },
    description: { type: String, default: '' },
    supplierTypes: { type: Array, default: () => [] },
    // The supplier being edited; null when creating a new one.
    supplier: { type: Object, default: null },
    action: { type: String, required: true },
    method: { type: String, default: 'post' },
    submitLabel: { type: String, required: true },
    processingLabel: { type: String, required: true },
    cancelHref: { type: String, required: true },
});

const form = useForm({
    name: props.supplier?.name ?? '',
    type: props.supplier?.type ?? '',
});

const submit = () => {
    if (props.method === 'put') {
        form.put(props.action, { preserveScroll: true });

        return;
    }

    form.post(props.action, { preserveScroll: true });
};
</script>

<template>
    <form novalidate class="space-y-6" @submit.prevent="submit">
        <!-- Sticky action bar: title on the left, actions pinned top-right. -->
        <div
            class="sticky top-0 z-20 flex flex-col gap-3 border-b border-border bg-page-background py-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1
                    class="truncate text-xl font-semibold tracking-tight text-foreground"
                >
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-0.5 truncate text-sm text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <div class="flex shrink-0 gap-2">
                <Button variant="outline" as-child>
                    <Link :href="cancelHref">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? processingLabel : submitLabel }}
                </Button>
            </div>
        </div>

        <FormGroup
            title="Supplier details"
            description="The name and type of the supplier."
        >
            <FormGroupRow
                label="Name"
                description="The supplier's name."
                html-for="name"
                :error="form.errors.name"
            >
                <Input
                    id="name"
                    v-model="form.name"
                    required
                    autofocus
                    placeholder="Supplier name"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Type"
                description="What type of supplier this is."
                :error="form.errors.type"
            >
                <FormCombobox
                    v-model="form.type"
                    :options="supplierTypes"
                    placeholder="Select a supplier type..."
                    search-placeholder="Search types..."
                    empty-text="No types found."
                />
            </FormGroupRow>
        </FormGroup>
    </form>
</template>
