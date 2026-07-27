<script setup>
import { Form, Head, Link } from '@inertiajs/vue3';
import OrganisationController from '@/actions/App/Http/Controllers/Admin/OrganisationController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import FormColorPicker from '@/components/form/FormColorPicker.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const breadcrumbs = [
    { title: 'Organisations', href: OrganisationController.index.url() },
    { title: 'New organisation', href: OrganisationController.create.url() },
];
</script>

<template>
    <Head title="New organisation" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="New organisation"
            description="Create an organisation. You can add its companies and users afterwards."
        />

        <Form
            v-bind="OrganisationController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <FormGroup
                title="Organisation details"
                description="Basic information about the organisation."
            >
                <FormGroupRow
                    label="Name"
                    description="The organisation's display name across the application."
                    html-for="name"
                    :error="errors.name"
                >
                    <Input
                        id="name"
                        name="name"
                        autofocus
                        placeholder="Organisation name"
                    />
                </FormGroupRow>

                <FormGroupRow
                    label="Color"
                    description="The color of the organisation's chip in the header."
                    :error="errors.color"
                >
                    <FormColorPicker />
                </FormGroupRow>
            </FormGroup>

            <div class="flex gap-2">
                <Button type="submit" :disabled="processing">
                    {{ processing ? 'Creating...' : 'Create organisation' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="OrganisationController.index()">Cancel</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
