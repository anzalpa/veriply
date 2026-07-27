<script setup>
import { CheckCircle2, XCircle } from '@lucide/vue';
import FormCombobox from '@/components/form/FormCombobox.vue';
import FormSelect from '@/components/form/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';

// The record this field writes into: the report itself, or one row of it.
const model = defineModel({ type: Object, required: true });

defineProps({
    // One field of a report: what it is called, how it is controlled, and
    // the value it shows when it is not typed in.
    field: { type: Object, required: true },
});

// How a field reads when the value in it is outside what passes.
const FAILED = 'border-destructive bg-destructive/10';
</script>

<template>
    <div :class="field.width">
        <FormCombobox
            v-if="field.control === 'combobox'"
            v-model="model[field.key]"
            :options="field.options ?? []"
            :fuzzy="field.fuzzy"
            :placeholder="field.placeholder"
            :search-placeholder="field.searchPlaceholder"
            :empty-text="field.emptyText"
        />

        <FormSelect
            v-else-if="field.control === 'select'"
            v-model="model[field.key]"
            :options="field.options ?? []"
            :placeholder="field.placeholder"
        />

        <!-- A measured range, entered as its two ends. -->
        <div
            v-else-if="field.control === 'range'"
            class="flex items-center gap-1"
        >
            <Input
                v-model="model[field.from]"
                type="number"
                :step="field.step"
                min="0"
                class="w-20 text-right tabular-nums"
                :class="field.invalidFrom && FAILED"
                :aria-label="`${field.label} minimum`"
            />
            <span class="text-muted-foreground">–</span>
            <Input
                v-model="model[field.to]"
                type="number"
                :step="field.step"
                min="0"
                class="w-20 text-right tabular-nums"
                :class="field.invalidTo && FAILED"
                :aria-label="`${field.label} maximum`"
            />
            <span v-if="field.suffix" class="text-muted-foreground">
                {{ field.suffix }}
            </span>
        </div>

        <Badge
            v-else-if="field.control === 'badge'"
            :variant="field.passed ? 'default' : 'destructive'"
            class="gap-1"
        >
            <component
                :is="field.passed ? CheckCircle2 : XCircle"
                class="size-3"
            />
            {{ field.passed ? 'Passed' : 'Failed' }}
        </Badge>

        <!-- Read straight off the invoice or the license, never typed. -->
        <div
            v-else-if="field.control === 'static'"
            class="py-1 text-sm"
            :class="field.numeric ? 'tabular-nums' : ''"
        >
            <span class="font-medium">{{ field.value }}</span>
            <span v-if="field.note" class="block text-xs text-muted-foreground">
                {{ field.note }}
            </span>
        </div>

        <div v-else class="flex items-center gap-1">
            <Input
                v-model="model[field.key]"
                :type="field.type"
                :step="field.step"
                :min="field.type === 'number' ? 0 : undefined"
                :class="[
                    field.numeric && 'text-right tabular-nums',
                    field.invalid && FAILED,
                ]"
                :aria-label="field.label"
            />
            <span v-if="field.suffix" class="text-muted-foreground">
                {{ field.suffix }}
            </span>
        </div>
    </div>
</template>
