<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, onUnmounted, ref } from 'vue';
import CompanyForm from '@/components/admin/CompanyForm.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import FormGroupRow from '@/components/form/FormGroupRow.vue';
import FormSelect from '@/components/form/FormSelect.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    ResizableHandle,
    ResizablePanel,
    ResizablePanelGroup,
} from '@/components/ui/resizable';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

const props = defineProps({
    organisation: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
    // URL the user form posts to.
    action: {
        type: String,
        required: true,
    },
    // URL the inline company sheet posts to.
    companyAction: {
        type: String,
        required: true,
    },
    cancelHref: {
        type: String,
        required: true,
    },
});

const roleOptions = [
    { value: 'organisation-admin', label: 'Organisation admin' },
    { value: 'quality-controller', label: 'Quality controller' },
];

const companySheetOpen = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: '',
    company_id: '',
});

const isQualityController = computed(() => form.role === 'quality-controller');
const hasCompanies = computed(() => props.companies.length > 0);
const companyOptions = computed(() =>
    props.companies.map((company) => ({
        value: String(company.id),
        label: company.name,
    })),
);
const cannotSubmit = computed(
    () => form.processing || (isQualityController.value && !hasCompanies.value),
);

const submit = () => {
    form.transform((data) => ({
        ...data,
        company_id: data.role === 'quality-controller' ? data.company_id : null,
    })).post(props.action);
};

// When a company is created from the sheet, the server flashes its id:
// select it and close the sheet.
const removeFlashListener = router.on('flash', (event) => {
    const createdCompanyId = event.detail?.flash?.createdCompanyId;

    if (createdCompanyId) {
        form.company_id = String(createdCompanyId);
        companySheetOpen.value = false;
    }
});

onUnmounted(removeFlashListener);
</script>

<template>
    <div>
        <form novalidate class="space-y-6" @submit.prevent="submit">
            <FormGroup
                title="User details"
                description="The user's account information."
            >
                <FormGroupRow
                    label="Name"
                    description="The user's full name."
                    html-for="name"
                    :error="form.errors.name"
                >
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        autofocus
                        placeholder="Full name"
                    />
                </FormGroupRow>

                <FormGroupRow
                    label="Email"
                    description="Used to log in and receive notifications."
                    html-for="email"
                    :error="form.errors.email"
                >
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        placeholder="email@example.com"
                    />
                </FormGroupRow>

                <FormGroupRow
                    label="Password"
                    description="The initial password for this user."
                    html-for="password"
                    :error="form.errors.password"
                >
                    <PasswordInput
                        id="password"
                        v-model="form.password"
                        required
                        placeholder="Password"
                    />
                </FormGroupRow>
            </FormGroup>

            <FormGroup
                title="Access"
                description="What this user can do within the organisation."
            >
                <FormGroupRow
                    label="Role"
                    description="Organisation admins manage the whole organisation. Quality controllers only access licenses assigned to them."
                    :error="form.errors.role"
                >
                    <FormSelect
                        v-model="form.role"
                        :options="roleOptions"
                        placeholder="Select a role..."
                    />
                </FormGroupRow>

                <FormGroupRow
                    v-if="isQualityController"
                    label="Company"
                    description="The company this quality controller works for."
                    :error="form.errors.company_id"
                >
                    <div v-if="hasCompanies" class="flex items-start gap-2">
                        <div class="flex-1">
                            <FormSelect
                                v-model="form.company_id"
                                :options="companyOptions"
                                placeholder="Select a company..."
                            />
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            @click="companySheetOpen = true"
                        >
                            <Plus />
                            New company
                        </Button>
                    </div>

                    <Empty
                        v-else
                        class="gap-4 rounded-lg border border-dashed border-border bg-muted/40 p-6 md:p-6"
                    >
                        <EmptyHeader>
                            <EmptyDescription>
                                {{ organisation.name }} has no companies yet. A
                                quality controller must belong to a company, so
                                create one first.
                            </EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="companySheetOpen = true"
                            >
                                <Plus />
                                New company
                            </Button>
                        </EmptyContent>
                    </Empty>
                </FormGroupRow>
            </FormGroup>

            <div class="flex gap-2">
                <Button type="submit" :disabled="cannotSubmit">
                    {{ form.processing ? 'Creating...' : 'Create user' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="cancelHref">Cancel</Link>
                </Button>
            </div>
        </form>

        <Sheet v-model:open="companySheetOpen">
            <SheetContent
                side="right"
                class="w-full gap-0 border-0 bg-transparent p-0 shadow-none sm:max-w-[760px]"
            >
                <ResizablePanelGroup direction="horizontal" class="h-full">
                    <ResizablePanel
                        :default-size="20"
                        :min-size="0"
                        class="pointer-events-none"
                    />

                    <ResizableHandle with-handle class="pointer-events-auto" />

                    <ResizablePanel
                        :default-size="80"
                        :min-size="45"
                        class="pointer-events-auto border-l border-border bg-background shadow-lg"
                    >
                        <div class="h-full overflow-y-auto p-6">
                            <SheetHeader class="p-0 pb-6 text-left">
                                <SheetTitle>New company</SheetTitle>
                                <SheetDescription>
                                    Create a company under
                                    {{ organisation.name }} without leaving this
                                    page.
                                </SheetDescription>
                            </SheetHeader>

                            <CompanyForm :action="companyAction" stay />
                        </div>
                    </ResizablePanel>
                </ResizablePanelGroup>
            </SheetContent>
        </Sheet>
    </div>
</template>
