<script setup>
import { ChevronDown, PencilLine, TriangleAlert } from '@lucide/vue';
import { watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

// Whether the section is expanded, held by the summary so it can open or
// shut every section at once.
const open = defineModel('open', { type: Boolean, default: true });

const props = defineProps({
    // The step this section reads back, which its edit control returns to.
    // Null on an invoice already saved, which has no step to return to and
    // so shows no edit control.
    step: { type: Number, default: null },
    title: { type: String, required: true },
    // The step's own icon, so a section and the step it belongs to read as
    // the same thing.
    icon: { type: [Object, Function], required: true },
    // A one-line gist of what is inside, so a shut section still says
    // something worth reading.
    summary: { type: String, default: '' },
    // The messages of the failed save that belong to this section.
    errors: { type: Array, default: () => [] },
});

const emit = defineEmits(['edit']);

// A section the save tripped over cannot stay shut: what went wrong has to
// be in sight, next to the values it is about.
watch(
    () => props.errors.length,
    (count) => {
        if (count > 0) {
            open.value = true;
        }
    },
    { immediate: true },
);
</script>

<template>
    <Collapsible
        v-model:open="open"
        as="section"
        class="overflow-hidden rounded-xl border bg-card transition-colors"
        :class="
            errors.length > 0
                ? 'border-destructive/50 bg-destructive/[0.03]'
                : 'border-border'
        "
    >
        <div class="flex items-center gap-1 pr-2">
            <CollapsibleTrigger
                class="flex flex-1 cursor-pointer items-center gap-3 rounded-lg px-3 py-3 text-left transition-colors outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50"
            >
                <ChevronDown
                    class="size-4 shrink-0 text-muted-foreground transition-transform duration-200 ease-out motion-reduce:transition-none"
                    :class="open && 'rotate-180'"
                />

                <!-- The icon the stepper gives this step, repeated here so
                     the section is recognised before it is read. -->
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted/60 text-muted-foreground"
                >
                    <component :is="icon" class="size-4" />
                </span>

                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-foreground">
                            {{ title }}
                        </span>

                        <slot name="status" />

                        <!-- Rendered as a span: the header of a section is
                             a button, which may hold no block element. -->
                        <Badge
                            v-if="errors.length > 0"
                            as="span"
                            variant="destructive"
                            class="gap-1"
                        >
                            <TriangleAlert class="size-3" />
                            {{ errors.length }}
                            {{ errors.length === 1 ? 'problem' : 'problems' }}
                        </Badge>
                    </span>

                    <span
                        v-if="summary"
                        class="mt-0.5 block truncate text-xs text-muted-foreground"
                    >
                        {{ summary }}
                    </span>
                </span>
            </CollapsibleTrigger>

            <!-- Kept out of the trigger: opening the step and shutting the
                 section are two different things, so they get two controls. -->
            <Button
                v-if="step !== null"
                variant="ghost"
                size="sm"
                class="shrink-0 text-muted-foreground hover:text-foreground active:scale-[0.97]"
                :aria-label="`Edit ${title} on step ${step}`"
                @click="emit('edit')"
            >
                <PencilLine class="size-3.5" />
                <span class="hidden sm:inline">Edit</span>
            </Button>
        </div>

        <CollapsibleContent
            class="overflow-hidden data-[state=closed]:animate-collapsible-up data-[state=open]:animate-collapsible-down motion-reduce:animate-none"
        >
            <div class="space-y-4 border-t border-border p-4">
                <ul
                    v-if="errors.length > 0"
                    class="list-inside list-disc space-y-1 rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive"
                >
                    <li v-for="message in errors" :key="message">
                        {{ message }}
                    </li>
                </ul>

                <slot />
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
