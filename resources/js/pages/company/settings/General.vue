<script setup>
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import SettingsController from '@/actions/App/Http/Controllers/Company/SettingsController';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import FormColorPicker from '@/components/form/FormColorPicker.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import CompanySettingsLayout from '@/layouts/CompanySettingsLayout.vue';
import { dashboard } from '@/routes';
import { index as companyLicenses } from '@/routes/company/licenses';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
});

// ISO-8601 weekday numbers, used for generated test dates.
const weekdays = [
    { value: 1, label: 'Monday' },
    { value: 2, label: 'Tuesday' },
    { value: 3, label: 'Wednesday' },
    { value: 4, label: 'Thursday' },
    { value: 5, label: 'Friday' },
    { value: 6, label: 'Saturday' },
    { value: 7, label: 'Sunday' },
];

const isWorkingDay = (value) =>
    (props.company.working_days ?? []).includes(value);

setLayoutProps({
    contextCompany: {
        name: props.company.name,
        href: companyLicenses.url(props.company.id),
        color: props.company.color,
    },
    contextCompanies: props.companies.map((company) => ({
        id: company.id,
        name: company.name,
        href: companyLicenses.url(company.id),
        color: company.color,
    })),
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: props.company.name, href: companyLicenses.url(props.company.id) },
    { title: 'Settings', href: SettingsController.edit.url(props.company.id) },
];
</script>

<template>
    <Head :title="`Settings - ${company.name}`" />

    <CompanySettingsLayout :company="company">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="General"
                :description="`Manage ${company.name} details.`"
            />

            <Form
                v-bind="SettingsController.update.form(company.id)"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <FormGroup
                    title="Company details"
                    description="Basic information about the company."
                >
                    <FormGroupRow
                        label="Name"
                        description="The company's display name across the application."
                        html-for="name"
                        :error="errors.name"
                    >
                        <Input
                            id="name"
                            name="name"
                            :default-value="company.name"
                            required
                            placeholder="Company name"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Color"
                        description="The color of the company's chip in the header."
                        :error="errors.color"
                    >
                        <FormColorPicker
                            :default-value="company.color"
                            :preview-name="company.name"
                        />
                    </FormGroupRow>
                </FormGroup>

                <FormGroup
                    title="Working days"
                    description="Days the company operates. Generated test dates are placed on a working day."
                >
                    <FormGroupRow
                        label="Working days"
                        description="Pick the days the company works."
                        :error="errors.working_days"
                    >
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="day in weekdays"
                                :key="day.value"
                                class="flex cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary/5"
                            >
                                <input
                                    type="checkbox"
                                    name="working_days[]"
                                    :value="day.value"
                                    :checked="isWorkingDay(day.value)"
                                    class="size-4 accent-primary"
                                />
                                {{ day.label }}
                            </label>
                        </div>
                    </FormGroupRow>
                </FormGroup>

                <Button type="submit" :disabled="processing">
                    {{ processing ? 'Saving...' : 'Save changes' }}
                </Button>
            </Form>
        </div>
    </CompanySettingsLayout>
</template>
