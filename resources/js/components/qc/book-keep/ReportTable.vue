<script setup>
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import ReportField from '@/components/qc/book-keep/ReportField.vue';

const props = defineProps({
    // One entry per line of the table: the record it writes into and the
    // groups of fields it shows. Every line shares the same shape, so the
    // first one settles the columns.
    lines: { type: Array, required: true },
    // Whether the group titles get a header row of their own above the
    // columns they hold.
    grouped: { type: Boolean, default: false },
});

const groups = computed(() => props.lines[0]?.groups ?? []);

const columns = computed(() => groups.value.flatMap((group) => group.fields));
</script>

<template>
    <!-- The scrollbar sits below the row rather than over it, so the last
         line of the report is never hidden behind it. -->
    <div class="overflow-x-auto rounded-xl border border-border bg-card pb-4">
        <table class="w-full border-collapse text-sm">
            <thead>
                <!-- The groups of the stacked form, kept here as a heading
                     over the columns they hold. -->
                <tr
                    v-if="grouped"
                    class="divide-x divide-border border-b border-border bg-muted/50 text-left"
                >
                    <th
                        v-for="group in groups"
                        :key="group.key ?? group.title"
                        :colspan="group.fields.length"
                        class="px-3 py-2 font-semibold whitespace-nowrap text-foreground"
                    >
                        {{ group.title }}
                    </th>
                </tr>
                <tr
                    class="divide-x divide-border border-b border-border bg-muted/50 text-left align-top"
                >
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        class="px-3 py-2 font-medium"
                    >
                        <span class="block whitespace-nowrap text-foreground">
                            {{ column.label }}
                        </span>
                        <!-- Only what the value has to reach, where there
                             is such a value. -->
                        <span
                            v-if="column.hint"
                            class="block text-xs font-normal whitespace-nowrap text-muted-foreground"
                        >
                            {{ column.hint }}
                        </span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="line in lines"
                    :key="line.key"
                    class="divide-x divide-border border-b border-border align-top transition-colors last:border-b-0"
                    :class="line.class"
                >
                    <td
                        v-for="field in line.groups.flatMap(
                            (group) => group.fields,
                        )"
                        :key="field.key"
                        class="p-2"
                    >
                        <ReportField v-model="line.record" :field="field" />
                        <span
                            v-if="field.pass"
                            class="mt-1 block text-xs whitespace-nowrap text-muted-foreground tabular-nums"
                        >
                            {{ field.pass }}
                        </span>
                        <InputError class="mt-1" :message="field.error" />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
