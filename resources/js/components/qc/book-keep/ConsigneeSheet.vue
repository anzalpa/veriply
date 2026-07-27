<script setup>
import { useHttp } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { store as consigneeStore } from '@/routes/qc/book-keep/consignees';

const props = defineProps({
    open: { type: Boolean, required: true },
    // The details read from an uploaded invoice, used to prefill the form
    // so an unknown consignee can be added without retyping it.
    initial: { type: Object, default: null },
    countries: { type: Array, default: () => [] },
    states: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:open', 'created']);

const asOption = (record) => ({ value: String(record.id), label: record.name });

// The default country when creating: India is the only one for now.
const defaultCountryId = () =>
    props.countries.length === 1 ? String(props.countries[0].id) : '';

const http = useHttp({
    name: '',
    address: '',
    country_id: defaultCountryId(),
    state_id: '',
    district_id: '',
    city: '',
    pincode: '',
    telephone: '',
    mobile: '',
    email: '',
});

const countryOptions = computed(() => props.countries.map(asOption));

// States belong to the chosen country; districts to the chosen state.
const stateOptions = computed(() =>
    props.states
        .filter((state) => String(state.country_id) === http.country_id)
        .map(asOption),
);

const districtOptions = computed(() =>
    props.districts
        .filter((district) => String(district.state_id) === http.state_id)
        .map(asOption),
);

// Clear the dependent selections whenever a parent selection changes, so a
// stale state/district can never be submitted for a new country/state.
watch(
    () => http.country_id,
    (value, previous) => {
        if (previous !== undefined && value !== previous) {
            http.state_id = '';
            http.district_id = '';
        }
    },
);

watch(
    () => http.state_id,
    (value, previous) => {
        if (previous !== undefined && value !== previous) {
            http.district_id = '';
        }
    },
);

// Fill the form from the invoice the first time the sheet is opened, so
// a consignee read from a PDF but not yet on record can be added as is.
// Anything already typed is left alone.
const prefill = async () => {
    if (props.initial === null || http.name !== '') {
        return;
    }

    http.name = props.initial.name;
    http.address = props.initial.address;
    http.pincode = props.initial.pincode ?? '';
    http.country_id =
        props.initial.country_id === null
            ? defaultCountryId()
            : String(props.initial.country_id);

    // Changing the country clears the state, so set the state after that
    // watcher has run.
    await nextTick();

    http.state_id =
        props.initial.state_id === null ? '' : String(props.initial.state_id);
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            prefill();
        }
    },
    { immediate: true },
);

const submit = () => {
    http.post(consigneeStore.url(), {
        onSuccess: (data) => {
            emit('created', data.consignee);
            emit('update:open', false);
            http.reset();
            http.clearErrors();
            http.country_id = defaultCountryId();
        },
    });
};

// The sheet is resizable: dragging the handle on its left edge adjusts
// the width between sensible bounds.
const sheetWidth = ref(620);

const startResize = (event) => {
    event.preventDefault();

    const onMove = (moveEvent) => {
        const width = window.innerWidth - moveEvent.clientX;
        sheetWidth.value = Math.min(
            Math.max(width, 420),
            window.innerWidth * 0.95,
        );
    };

    const onUp = () => {
        window.removeEventListener('mousemove', onMove);
        window.removeEventListener('mouseup', onUp);
    };

    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', onUp);
};

onBeforeUnmount(() => {
    // Drop any in-flight drag listeners with a synthetic mouse up.
    window.dispatchEvent(new MouseEvent('mouseup'));
});
</script>

<template>
    <Sheet :open="open" @update:open="(value) => emit('update:open', value)">
        <SheetContent
            side="right"
            class="flex w-full flex-col gap-0 p-0 sm:max-w-none"
            :style="{ width: `${sheetWidth}px` }"
        >
            <!-- Drag handle to resize the sheet. -->
            <div
                class="absolute inset-y-0 left-0 z-10 hidden w-1.5 cursor-ew-resize hover:bg-primary/30 sm:block"
                role="separator"
                aria-orientation="vertical"
                aria-label="Resize panel"
                @mousedown="startResize"
            />

            <SheetHeader class="border-b border-border px-6 py-4">
                <SheetTitle>New consignee</SheetTitle>
                <SheetDescription>
                    Add a consignee for this company without leaving the book
                    keep page.
                </SheetDescription>
            </SheetHeader>

            <form
                id="new-consignee-form"
                novalidate
                class="flex-1 space-y-6 overflow-y-auto px-6 py-6"
                @submit.prevent="submit"
            >
                <FormGroup
                    title="Consignee details"
                    description="The name and address of the delivery recipient."
                >
                    <FormGroupRow
                        label="Name"
                        description="The consignee's name."
                        html-for="sheet-consignee-name"
                        :error="http.errors.name"
                    >
                        <Input
                            id="sheet-consignee-name"
                            v-model="http.name"
                            required
                            placeholder="Consignee name"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Address"
                        description="Street address of the consignee."
                        html-for="sheet-consignee-address"
                        :error="http.errors.address"
                    >
                        <textarea
                            id="sheet-consignee-address"
                            v-model="http.address"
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
                        :error="http.errors.country_id"
                    >
                        <FormCombobox
                            v-model="http.country_id"
                            :options="countryOptions"
                            placeholder="Select a country..."
                            search-placeholder="Search countries..."
                            empty-text="No countries found."
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="State"
                        description="States of the selected country."
                        :error="http.errors.state_id"
                    >
                        <FormCombobox
                            v-model="http.state_id"
                            :options="stateOptions"
                            :disabled="!http.country_id"
                            placeholder="Select a state..."
                            search-placeholder="Search states..."
                            empty-text="No states found."
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="District"
                        description="Districts of the selected state."
                        :error="http.errors.district_id"
                    >
                        <FormCombobox
                            v-model="http.district_id"
                            :options="districtOptions"
                            :disabled="!http.state_id"
                            placeholder="Select a district..."
                            search-placeholder="Search districts..."
                            empty-text="No districts found."
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="City"
                        description="City or town of the consignee."
                        html-for="sheet-consignee-city"
                        :error="http.errors.city"
                    >
                        <Input
                            id="sheet-consignee-city"
                            v-model="http.city"
                            required
                            placeholder="City"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Pincode"
                        description="The 6-digit postal code."
                        html-for="sheet-consignee-pincode"
                        :error="http.errors.pincode"
                    >
                        <Input
                            id="sheet-consignee-pincode"
                            v-model="http.pincode"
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
                        html-for="sheet-consignee-telephone"
                        :error="http.errors.telephone"
                    >
                        <Input
                            id="sheet-consignee-telephone"
                            v-model="http.telephone"
                            placeholder="e.g. 0484 2345678"
                            class="max-w-64"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Mobile"
                        description="Mobile number."
                        html-for="sheet-consignee-mobile"
                        :error="http.errors.mobile"
                    >
                        <Input
                            id="sheet-consignee-mobile"
                            v-model="http.mobile"
                            placeholder="e.g. 9876543210"
                            class="max-w-64"
                        />
                    </FormGroupRow>

                    <FormGroupRow
                        label="Email"
                        description="Email address."
                        html-for="sheet-consignee-email"
                        :error="http.errors.email"
                    >
                        <Input
                            id="sheet-consignee-email"
                            v-model="http.email"
                            type="email"
                            placeholder="e.g. consignee@example.com"
                            class="max-w-64"
                        />
                    </FormGroupRow>
                </FormGroup>
            </form>

            <SheetFooter
                class="flex-row justify-end gap-2 border-t border-border px-6 py-4"
            >
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    Cancel
                </Button>
                <Button
                    type="submit"
                    form="new-consignee-form"
                    :disabled="http.processing"
                >
                    {{ http.processing ? 'Saving...' : 'Save consignee' }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
