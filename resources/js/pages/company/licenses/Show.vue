<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import CopyButton from '@/components/CopyButton.vue';
import LetterChip from '@/components/LetterChip.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import {
    index as licensesIndex,
    show as licenseShow,
} from '@/routes/company/licenses';

const props = defineProps({
    company: {
        type: Object,
        required: true,
    },
    companies: {
        type: Array,
        default: () => [],
    },
    license: {
        type: Object,
        required: true,
    },
    licenses: {
        type: Array,
        default: () => [],
    },
});

setLayoutProps({
    contextCompany: {
        name: props.company.name,
        href: licensesIndex.url(props.company.id),
        color: props.company.color,
    },
    contextCompanies: props.companies.map((company) => ({
        id: company.id,
        name: company.name,
        href: licensesIndex.url(company.id),
        color: company.color,
    })),
    // The license switcher shows the Indian Standard rather than the CML number.
    contextLicense: {
        name: props.license.standard,
        href: licenseShow.url({
            company: props.company.id,
            license: props.license.id,
        }),
        color: props.license.color,
    },
    contextLicenses: props.licenses.map((license) => ({
        id: license.id,
        name: license.standard,
        href: licenseShow.url({
            company: props.company.id,
            license: license.id,
        }),
        color: license.color,
    })),
});

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: props.company.name, href: licensesIndex.url(props.company.id) },
    { title: 'Licenses', href: licensesIndex.url(props.company.id) },
    {
        title: props.license.standard,
        href: licenseShow.url({
            company: props.company.id,
            license: props.license.id,
        }),
    },
];

const formatDate = (date) =>
    date ? new Date(date).toLocaleDateString() : 'Never';
</script>

<template>
    <Head :title="`${license.standard} · ${company.name}`" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading :title="license.standard" :description="license.standard_name">
            <template #prefix>
                <LetterChip
                    :name="license.standard"
                    :color="license.color"
                    size="md"
                />
            </template>
        </Heading>

        <div class="rounded-xl border border-border bg-card p-6">
            <dl class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted-foreground">CML number</dt>
                    <dd class="mt-1 flex items-center gap-1.5">
                        <span class="font-medium text-foreground tabular-nums">
                            {{ license.cml_number ?? '—' }}
                        </span>
                        <CopyButton
                            v-if="license.cml_number"
                            :value="license.cml_number"
                            label="Copy CML number"
                        />
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-muted-foreground">Scale</dt>
                    <dd class="mt-1 font-medium text-foreground">
                        {{ license.scale ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-muted-foreground">Granted</dt>
                    <dd class="mt-1 font-medium text-foreground tabular-nums">
                        {{ formatDate(license.granted_at) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-muted-foreground">Next renewal</dt>
                    <dd class="mt-1 font-medium text-foreground tabular-nums">
                        {{ formatDate(license.expires_at) }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-sm text-muted-foreground">Brand names</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        <Badge
                            v-for="brand in license.brands"
                            :key="brand"
                            variant="secondary"
                        >
                            {{ brand }}
                        </Badge>
                        <span
                            v-if="license.brands.length === 0"
                            class="font-medium text-foreground"
                        >
                            —
                        </span>
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</template>
