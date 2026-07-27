<script setup>
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { Settings2 } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import FormGroup from '@/components/form/FormGroup.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { qcReportNavigationItems } from '@/components/layout/navigation';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import ReportsLayout from '@/layouts/ReportsLayout.vue';
import { dashboard } from '@/routes';
import { general as settingsGeneral } from '@/routes/settings';
import { show as qcLicenseShow } from '@/routes/qc/licenses';
import {
    create as reportCreate,
    index as reportsIndex,
    store as reportStore,
} from '@/routes/qc/licenses/static-bending-reports';

const props = defineProps({
    license: {
        type: Object,
        required: true,
    },
    // The license's bending class with its pass values; null until the
    // quality controller sets it in the settings.
    bendingClass: {
        type: Object,
        default: null,
    },
});

setLayoutProps({
    contextLicense: {
        name: props.license.standard,
        href: qcLicenseShow.url(props.license.id),
        color: props.license.color,
    },
});

const submenuItems = qcReportNavigationItems(props.license.id);

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Reports', href: reportsIndex.url(props.license.id) },
    { title: 'Static bending', href: reportsIndex.url(props.license.id) },
    { title: 'New report', href: reportCreate.url(props.license.id) },
];

const form = useForm({
    moe_along_average: '',
    moe_along_minimum: '',
    moe_across_average: '',
    moe_across_minimum: '',
    mor_along_average: '',
    mor_along_minimum: '',
    mor_across_average: '',
    mor_across_minimum: '',
});

const formatValue = (value) => Number(value).toLocaleString();

const sections = props.bendingClass
    ? [
          {
              title: 'Modulus of elasticity (MoE)',
              description: `Values in N/mm², tested per IS 1734 (Part 11) against ${props.bendingClass.name}.`,
              averageHint: `Pass: ${formatValue(props.bendingClass.moe_min_average)} or more`,
              minimumHint: `Pass: ${formatValue(props.bendingClass.moe_min_individual)} or more`,
              rows: [
                  {
                      label: 'Along the grain',
                      average: 'moe_along_average',
                      minimum: 'moe_along_minimum',
                  },
                  {
                      label: 'Across the grain',
                      average: 'moe_across_average',
                      minimum: 'moe_across_minimum',
                  },
              ],
          },
          {
              title: 'Modulus of rupture (MoR)',
              description: `Values in N/mm², tested per IS 1734 (Part 11) against ${props.bendingClass.name}.`,
              averageHint: `Pass: ${formatValue(props.bendingClass.mor_min_average)} or more`,
              minimumHint: `Pass: ${formatValue(props.bendingClass.mor_min_individual)} or more`,
              rows: [
                  {
                      label: 'Along the grain',
                      average: 'mor_along_average',
                      minimum: 'mor_along_minimum',
                  },
                  {
                      label: 'Across the grain',
                      average: 'mor_across_average',
                      minimum: 'mor_across_minimum',
                  },
              ],
          },
      ]
    : [];

const submit = () => {
    form.post(reportStore.url(props.license.id));
};
</script>

<template>
    <Head title="New static bending report" />

    <ReportsLayout :items="submenuItems">
        <div class="space-y-6">
            <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

            <Heading
                title="New static bending report"
                description="Record the static bending strength test results (IS 1734, Part 11)."
            />

            <form
                novalidate
                v-if="bendingClass"
                class="space-y-6"
                @submit.prevent="submit"
            >
                <FormGroup
                    v-for="section in sections"
                    :key="section.title"
                    :title="section.title"
                    :description="section.description"
                >
                    <div
                        class="rounded-xl border border-form-group-border bg-card p-5"
                    >
                        <Table>
                            <TableHeader>
                                <TableRow class="hover:bg-transparent">
                                    <TableHead class="w-40"
                                        >Direction</TableHead
                                    >
                                    <TableHead>
                                        Average
                                        <span
                                            class="block text-xs font-normal text-muted-foreground"
                                        >
                                            {{ section.averageHint }}
                                        </span>
                                    </TableHead>
                                    <TableHead>
                                        Minimum
                                        <span
                                            class="block text-xs font-normal text-muted-foreground"
                                        >
                                            {{ section.minimumHint }}
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="row in section.rows"
                                    :key="row.label"
                                    class="hover:bg-transparent"
                                >
                                    <TableCell class="font-medium">
                                        {{ row.label }}
                                    </TableCell>
                                    <TableCell
                                        v-for="field in [
                                            row.average,
                                            row.minimum,
                                        ]"
                                        :key="field"
                                        class="py-3"
                                    >
                                        <div class="flex w-44">
                                            <Input
                                                :id="field"
                                                v-model="form[field]"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                required
                                                class="rounded-r-none text-right"
                                                :aria-label="`${section.title} ${field.includes('average') ? 'average' : 'minimum'} ${row.label.toLowerCase()}`"
                                            />
                                            <span
                                                class="inline-flex items-center rounded-r-md border border-l-0 border-input bg-muted px-2.5 text-xs text-muted-foreground"
                                            >
                                                N/mm²
                                            </span>
                                        </div>
                                        <InputError
                                            :message="form.errors[field]"
                                            class="mt-1.5"
                                        />
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </FormGroup>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Creating...' : 'Create report' }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="reportsIndex(license.id)">Cancel</Link>
                    </Button>
                </div>
            </form>

            <Empty
                v-else
                class="rounded-[14px] border border-dashed border-border bg-muted/40"
            >
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <Settings2 />
                    </EmptyMedia>
                    <EmptyTitle>Bending class not set</EmptyTitle>
                    <EmptyDescription>
                        The pass values of this report depend on the license's
                        bending class. Set it in the license settings first.
                    </EmptyDescription>
                </EmptyHeader>
                <EmptyContent>
                    <Button as-child>
                        <Link :href="settingsGeneral()">
                            Open license settings
                        </Link>
                    </Button>
                </EmptyContent>
            </Empty>
        </div>
    </ReportsLayout>
</template>
