<script setup>
import { Check, ChevronDown, Search } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, ref } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    // [{ value, label }]
    options: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: 'Select...',
    },
    searchPlaceholder: {
        type: String,
        default: 'Search...',
    },
    emptyText: {
        type: String,
        default: 'No results found.',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    // Match options loosely: every word of the search must appear in the
    // label ignoring case and spacing, so "6mm" finds "6MM 2.44X1.22".
    fuzzy: {
        type: Boolean,
        default: false,
    },
    // Extra classes for the trigger, e.g. to blend into a table cell.
    triggerClass: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const searchTerm = ref('');

const normalize = (value) => value.toLowerCase().replace(/\s+/g, '');

const filteredOptions = computed(() => {
    if (!props.fuzzy || searchTerm.value.trim() === '') {
        return props.options;
    }

    const tokens = searchTerm.value.toLowerCase().split(/\s+/).filter(Boolean);

    return props.options.filter((option) => {
        const label = normalize(option.label);

        return tokens.every((token) => label.includes(normalize(token)));
    });
});

const onOpenChange = (value) => {
    open.value = value;
    searchTerm.value = '';
};

// reka-ui makes the trigger tabindex="-1" (it expects an input anchor), so
// the field would be skipped when tabbing. Keep the trigger in the natural
// tab order and open it from the keyboard like a native select.
const onTriggerKeydown = (event) => {
    if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
        event.preventDefault();
        open.value = true;
    }
};

const selectedValue = computed({
    get: () => (props.modelValue === '' ? undefined : props.modelValue),
    set: (value) => emit('update:modelValue', value ?? ''),
});

const selectedLabel = computed(
    () =>
        props.options.find((option) => option.value === props.modelValue)
            ?.label ?? '',
);
</script>

<template>
    <ComboboxRoot
        :model-value="selectedValue"
        :open="open"
        :disabled="disabled"
        :ignore-filter="fuzzy"
        :reset-search-term-on-blur="true"
        @update:model-value="(value) => (selectedValue = value)"
        @update:open="onOpenChange"
    >
        <ComboboxAnchor as-child>
            <ComboboxTrigger
                :tabindex="disabled ? -1 : 0"
                :class="
                    cn(
                        'flex h-9 w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors hover:border-ring focus:border-ring focus:ring-[3px] focus:ring-ring/50 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 data-[state=open]:border-ring dark:bg-input/30',
                        triggerClass,
                    )
                "
                @keydown="onTriggerKeydown"
            >
                <span
                    :class="
                        selectedLabel
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                    class="truncate"
                >
                    {{ selectedLabel || placeholder }}
                </span>
                <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
            </ComboboxTrigger>
        </ComboboxAnchor>

        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="4"
                class="z-50 max-h-72 w-[var(--reka-combobox-trigger-width)] overflow-hidden rounded-md border border-border bg-popover text-popover-foreground shadow-md data-[state=open]:animate-in data-[state=open]:fade-in-0"
            >
                <div
                    class="flex items-center gap-2 border-b border-border px-3"
                >
                    <Search class="size-4 shrink-0 text-muted-foreground" />
                    <ComboboxInput
                        :placeholder="searchPlaceholder"
                        :display-value="() => ''"
                        class="h-9 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                        @input="searchTerm = $event.target.value"
                    />
                </div>

                <ComboboxEmpty
                    v-if="!fuzzy"
                    class="px-3 py-6 text-center text-sm text-muted-foreground"
                >
                    {{ emptyText }}
                </ComboboxEmpty>
                <div
                    v-else-if="filteredOptions.length === 0"
                    class="px-3 py-6 text-center text-sm text-muted-foreground"
                >
                    {{ emptyText }}
                </div>

                <ComboboxViewport class="max-h-56 overflow-y-auto p-1">
                    <ComboboxItem
                        v-for="option in filteredOptions"
                        :key="option.value"
                        :value="option.value"
                        class="flex cursor-pointer items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm outline-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground data-[state=checked]:font-medium"
                    >
                        <span class="truncate">{{ option.label }}</span>
                        <ComboboxItemIndicator>
                            <Check class="size-4 text-primary" />
                        </ComboboxItemIndicator>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
