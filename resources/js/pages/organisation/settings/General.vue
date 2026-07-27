<script setup>
import { Form, Head } from '@inertiajs/vue3';
import SettingsController from '@/actions/App/Http/Controllers/Organisation/SettingsController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import FormColorPicker from '@/components/form/FormColorPicker.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import OrganisationSettingsLayout from '@/layouts/OrganisationSettingsLayout.vue';
import { dashboard } from '@/routes';

defineProps({
    organisation: {
        type: Object,
        required: true,
    },
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Settings', href: SettingsController.edit.url() },
];
</script>

<template>
    <Head title="Organisation settings" />

    <OrganisationSettingsLayout>
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="General"
                description="Manage your organisation details."
            />

            <Form
                v-bind="SettingsController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <FormGroup
                    title="Organisation details"
                    description="Basic information about your organisation."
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
                            :default-value="organisation.name"
                            required
                            placeholder="Organisation name"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Color"
                        description="The color of the organisation's chip in the header."
                        :error="errors.color"
                    >
                        <FormColorPicker
                            :default-value="organisation.color"
                            :preview-name="organisation.name"
                        />
                    </FormGroupRow>
                </FormGroup>

                <Button type="submit" :disabled="processing">
                    {{ processing ? 'Saving...' : 'Save changes' }}
                </Button>
            </Form>
        </div>
    </OrganisationSettingsLayout>
</template>
