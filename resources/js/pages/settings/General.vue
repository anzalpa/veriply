<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import LicenseForm from '@/components/company/LicenseForm.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { dashboard } from '@/routes';
import { update as qcLicenseUpdate } from '@/routes/qc/licenses';

const props = defineProps({
    license: {
        type: Object,
        default: null,
    },
    standards: {
        type: Array,
        default: () => [],
    },
    bendingClasses: {
        type: Array,
        default: () => [],
    },
    scales: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Settings - General" />

    <SettingsLayout>
        <div class="space-y-6">
            <Heading
                title="License"
                description="Maintain the details of the license assigned to you."
            />

            <LicenseForm
                v-if="license"
                :standards="standards"
                :scales="scales"
                :bending-classes="bendingClasses"
                :license="license"
                :action="qcLicenseUpdate.url(license.id)"
                method="put"
                submit-label="Save changes"
                processing-label="Saving..."
                :cancel-href="dashboard().url"
            />

            <Empty
                v-else
                class="rounded-[14px] border border-dashed border-border bg-muted/40"
            >
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <KeyRound />
                    </EmptyMedia>
                    <EmptyTitle>No license assigned</EmptyTitle>
                    <EmptyDescription>
                        License settings become available once a license is
                        assigned to you.
                    </EmptyDescription>
                </EmptyHeader>
                <EmptyContent>
                    <Button variant="outline" as-child>
                        <Link :href="dashboard()">Back to dashboard</Link>
                    </Button>
                </EmptyContent>
            </Empty>
        </div>
    </SettingsLayout>
</template>
