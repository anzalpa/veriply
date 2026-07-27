<script setup>
import { Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import CopyButton from '@/components/CopyButton.vue';
import LetterChip from '@/components/LetterChip.vue';
import {
    edit as licenseEdit,
    show as licenseShow,
} from '@/routes/company/licenses';

const props = defineProps({
    companyId: {
        type: [Number, String],
        required: true,
    },
    license: {
        type: Object,
        required: true,
    },
});

const formatDate = (date) =>
    date ? new Date(date).toLocaleDateString() : 'Never';
</script>

<template>
    <div
        class="group relative rounded-xl border border-border bg-card p-5 transition-colors hover:border-primary/40 hover:shadow-sm"
    >
        <!-- Whole tile is clickable and opens the license room -->
        <Link
            :href="licenseShow({ company: companyId, license: license.id })"
            class="absolute inset-0 rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :aria-label="`Open ${license.standard ?? 'license'}`"
        />

        <!-- Edit pencil sits above the tile link -->
        <Link
            :href="licenseEdit({ company: companyId, license: license.id })"
            class="absolute top-3 right-3 z-10 inline-flex size-7 items-center justify-center rounded-md text-muted-foreground opacity-0 transition-colors group-hover:opacity-100 hover:bg-muted hover:text-foreground focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            aria-label="Edit license"
        >
            <Pencil class="size-4" />
        </Link>

        <div class="pointer-events-none relative z-10 space-y-3 pr-8">
            <div>
                <p
                    class="flex items-center gap-2 text-lg font-bold text-foreground"
                >
                    <LetterChip
                        :name="license.standard ?? '—'"
                        :color="license.color"
                        size="md"
                    />
                    {{ license.standard ?? '—' }}
                </p>
                <div
                    class="pointer-events-auto mt-1 flex w-fit items-center gap-1.5"
                >
                    <span class="text-sm text-muted-foreground tabular-nums">
                        {{ license.cml_number ?? '—' }}
                    </span>
                    <CopyButton
                        v-if="license.cml_number"
                        :value="license.cml_number"
                        label="Copy CML number"
                    />
                </div>
            </div>

            <div class="text-sm">
                <span class="text-muted-foreground">Next renewal: </span>
                <span class="font-medium text-foreground tabular-nums">
                    {{ formatDate(license.expires_at) }}
                </span>
            </div>
        </div>
    </div>
</template>
