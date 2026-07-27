<script setup>
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { Building2 } from '@lucide/vue';
import CopyButton from '@/components/CopyButton.vue';
import LetterChip from '@/components/LetterChip.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { show as qcLicenseShow } from '@/routes/qc/licenses';

const props = defineProps({
    license: {
        type: Object,
        required: true,
    },
    company: {
        type: Object,
        default: null,
    },
});

// Mark the viewed license (and its company) as the current header context;
// the switcher lists themselves come from the shared QC context.
setLayoutProps({
    contextCompany: props.company
        ? { name: props.company.name, href: null, color: props.company.color }
        : null,
    contextLicense: {
        name: props.license.standard,
        href: qcLicenseShow.url(props.license.id),
        color: props.license.color,
    },
});

const formatDate = (date) =>
    date ? new Date(date).toLocaleDateString() : 'Never';
</script>

<template>
    <Head :title="`${license.standard} · ${company?.name ?? 'License'}`" />

    <div class="space-y-6">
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
            <div
                class="mb-6 flex items-center gap-2 border-b border-border pb-4"
            >
                <Building2 class="size-4 text-muted-foreground" />
                <span class="text-sm text-muted-foreground">Company</span>
                <span
                    class="flex items-center gap-2 font-medium text-foreground"
                >
                    <LetterChip
                        v-if="company"
                        :name="company.name"
                        :color="company.color"
                    />
                    {{ company?.name ?? '—' }}
                </span>
            </div>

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
