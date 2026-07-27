<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps({
    // Rendered in the sticky action bar at the top of the form.
    title: { type: String, required: true },
    description: { type: String, default: '' },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
    // The consignee being edited; null when creating a new one.
    consignee: { type: Object, default: null },
    action: { type: String, required: true },
    method: { type: String, default: 'post' },
    submitLabel: { type: String, required: true },
    processingLabel: { type: String, required: true },
    cancelHref: { type: String, required: true },
});

const asOption = (record) => ({ value: String(record.id), label: record.name });

const countryOptions = computed(() => props.countries.map(asOption));

// The default country when creating: India is the only one for now.
const defaultCountryId = computed(() =>
    props.countries.length === 1 ? String(props.countries[0].id) : '',
);

const form = useForm({
    name: props.consignee?.name ?? '',
    address: props.consignee?.address ?? '',
    country_id: props.consignee
        ? String(props.consignee.country_id ?? '')
        : defaultCountryId.value,
    state_id: props.consignee ? String(props.consignee.state_id ?? '') : '',
    district_id: props.consignee
        ? String(props.consignee.district_id ?? '')
        : '',
    city: props.consignee?.city ?? '',
    pincode: props.consignee?.pincode ?? '',
    telephone: props.consignee?.telephone ?? '',
    mobile: props.consignee?.mobile ?? '',
    email: props.consignee?.email ?? '',
});

// States belong to the chosen country; districts to the chosen state.
const stateOptions = computed(() =>
    props.states
        .filter((state) => String(state.country_id) === form.country_id)
        .map(asOption),
);

const districtOptions = computed(() =>
    props.districts
        .filter((district) => String(district.state_id) === form.state_id)
        .map(asOption),
);

// Clear the dependent selections whenever a parent selection changes, so a
// stale state/district can never be submitted for a new country/state.
watch(
    () => form.country_id,
    (value, previous) => {
        if (previous !== undefined && value !== previous) {
            form.state_id = '';
            form.district_id = '';
        }
    },
);

watch(
    () => form.state_id,
    (value, previous) => {
        if (previous !== undefined && value !== previous) {
            form.district_id = '';
        }
    },
);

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
            title="Consignee details"
            description="The name and address of the delivery recipient."
        >
            <FormGroupRow
                label="Name"
                description="The consignee's name."
                html-for="name"
                :error="form.errors.name"
            >
                <Input
                    id="name"
                    v-model="form.name"
                    required
                    autofocus
                    placeholder="Consignee name"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Address"
                description="Street address of the consignee."
                html-for="address"
                :error="form.errors.address"
            >
                <textarea
                    id="address"
                    v-model="form.address"
                    required
                    rows="2"
                    placeholder="Address"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors hover:border-ring focus:border-ring focus:ring-[3px] focus:ring-ring/50 focus:outline-none dark:bg-input/30"
                />
            </FormGroupRow>
        </FormGroup>

        <FormGroup
            title="Location"
            description="Country, state and district cascade from your selection."
        >
            <FormGroupRow
                label="Country"
                description="The consignee's country."
                :error="form.errors.country_id"
            >
                <FormCombobox
                    v-model="form.country_id"
                    :options="countryOptions"
                    placeholder="Select a country..."
                    search-placeholder="Search countries..."
                    empty-text="No countries found."
                />
            </FormGroupRow>

            <FormGroupRow
                label="State"
                description="States of the selected country."
                :error="form.errors.state_id"
            >
                <FormCombobox
                    v-model="form.state_id"
                    :options="stateOptions"
                    :disabled="!form.country_id"
                    placeholder="Select a state..."
                    search-placeholder="Search states..."
                    empty-text="No states found."
                />
            </FormGroupRow>

            <FormGroupRow
                label="District"
                description="Districts of the selected state."
                :error="form.errors.district_id"
            >
                <FormCombobox
                    v-model="form.district_id"
                    :options="districtOptions"
                    :disabled="!form.state_id"
                    placeholder="Select a district..."
                    search-placeholder="Search districts..."
                    empty-text="No districts found."
                />
            </FormGroupRow>

            <FormGroupRow
                label="City"
                description="City or town of the consignee."
                html-for="city"
                :error="form.errors.city"
            >
                <Input
                    id="city"
                    v-model="form.city"
                    required
                    placeholder="City"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Pincode"
                description="The 6-digit postal code."
                html-for="pincode"
                :error="form.errors.pincode"
            >
                <Input
                    id="pincode"
                    v-model="form.pincode"
                    required
                    inputmode="numeric"
                    placeholder="e.g. 682001"
                    class="max-w-40"
                />
            </FormGroupRow>
        </FormGroup>

        <FormGroup
            title="Contact"
            description="How to reach the consignee (optional)."
        >
            <FormGroupRow
                label="Telephone"
                description="Landline number."
                html-for="telephone"
                :error="form.errors.telephone"
            >
                <Input
                    id="telephone"
                    v-model="form.telephone"
                    placeholder="e.g. 0484 2345678"
                    class="max-w-64"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Mobile"
                description="Mobile number."
                html-for="mobile"
                :error="form.errors.mobile"
            >
                <Input
                    id="mobile"
                    v-model="form.mobile"
                    placeholder="e.g. 9876543210"
                    class="max-w-64"
                />
            </FormGroupRow>

            <FormGroupRow
                label="Email"
                description="Email address."
                html-for="email"
                :error="form.errors.email"
            >
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="name@example.com"
                    class="max-w-96"
                />
            </FormGroupRow>
        </FormGroup>
    </form>
</template>
