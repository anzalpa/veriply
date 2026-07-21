<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { GripVertical, Leaf, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    reorder as speciesReorder,
    store as speciesStore,
    update as speciesUpdate,
    destroy as speciesDestroy,
} from '@/routes/qc/companies/species';

const props = defineProps({
    companyId: { type: [Number, String], required: true },
    // The species type this list manages, e.g. 'core_veneer'.
    type: { type: String, required: true },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    placeholder: { type: String, default: 'Add a species' },
    emptyDescription: { type: String, required: true },
    species: { type: Array, default: () => [] },
});

// A local, reorderable copy that re-syncs whenever the server sends fresh
// data (after add, rename, delete or reorder).
const items = ref([...props.species]);

watch(
    () => props.species,
    (value) => {
        items.value = [...value];
    },
);

const addForm = useForm({ name: '', type: props.type });

const addSpecies = () => {
    addForm.post(speciesStore.url(props.companyId), {
        preserveScroll: true,
        onSuccess: () => addForm.reset('name'),
    });
};

const renameSpecies = (species, name) => {
    const trimmed = name.trim();

    if (trimmed === '' || trimmed === species.name) {
        return;
    }

    router.put(
        speciesUpdate.url({ company: props.companyId, species: species.id }),
        { name: trimmed },
        { preserveScroll: true },
    );
};

const removeSpecies = (species) => {
    router.delete(
        speciesDestroy.url({ company: props.companyId, species: species.id }),
        { preserveScroll: true },
    );
};

// Pointer-based reordering: while dragging the grip, a floating clone of
// the row follows the cursor and the list slides underneath it.
const listRef = ref(null);
const dragging = ref(null);
const pointer = ref({ x: 0, y: 0 });
const grabOffset = ref({ x: 0, y: 0 });
const rowWidth = ref(0);
let orderAtStart = [];

const draggingIndex = computed(() =>
    dragging.value === null
        ? -1
        : items.value.findIndex((species) => species.id === dragging.value.id),
);

const onHandlePointerDown = (event, species) => {
    if (event.button !== 0) {
        return;
    }

    const index = items.value.findIndex((entry) => entry.id === species.id);
    const row = listRef.value?.children[index];

    if (!row) {
        return;
    }

    const rect = row.getBoundingClientRect();

    grabOffset.value = {
        x: event.clientX - rect.left,
        y: event.clientY - rect.top,
    };
    rowWidth.value = rect.width;
    pointer.value = { x: event.clientX, y: event.clientY };
    dragging.value = { id: species.id, name: species.name };
    orderAtStart = items.value.map((entry) => entry.id);

    document.body.style.userSelect = 'none';

    // Keep pointer events flowing to the handle even when the cursor leaves
    // it; harmless if the environment rejects the capture.
    try {
        event.currentTarget.setPointerCapture(event.pointerId);
    } catch {
        // Ignore environments that don't support pointer capture.
    }
};

const onHandlePointerMove = (event) => {
    if (dragging.value === null) {
        return;
    }

    pointer.value = { x: event.clientX, y: event.clientY };

    const rows = [...(listRef.value?.children ?? [])];
    let target = rows.length - 1;

    for (let index = 0; index < rows.length; index += 1) {
        const rect = rows[index].getBoundingClientRect();

        if (event.clientY < rect.top + rect.height / 2) {
            target = index;
            break;
        }
    }

    const current = draggingIndex.value;

    if (current !== -1 && target !== current) {
        const [moved] = items.value.splice(current, 1);
        items.value.splice(target, 0, moved);
    }
};

const onHandlePointerUp = () => {
    if (dragging.value === null) {
        return;
    }

    document.body.style.userSelect = '';

    const changed =
        orderAtStart.join(',') !==
        items.value.map((entry) => entry.id).join(',');

    dragging.value = null;

    if (changed) {
        router.put(
            speciesReorder.url(props.companyId),
            { ids: items.value.map((species) => species.id) },
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-base font-medium text-foreground">{{ title }}</h2>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <form class="flex items-start gap-2" @submit.prevent="addSpecies">
            <div class="max-w-sm flex-1">
                <Input
                    v-model="addForm.name"
                    :placeholder="placeholder"
                    aria-label="Species name"
                />
                <InputError class="mt-1.5" :message="addForm.errors.name" />
            </div>
            <Button type="submit" :disabled="addForm.processing">
                <Plus class="size-4" />
                Add
            </Button>
        </form>

        <ul v-if="items.length > 0" ref="listRef" class="max-w-xl space-y-2">
            <li
                v-for="(species, index) in items"
                :key="species.id"
                class="flex items-center gap-2 rounded-lg border border-border bg-card p-2 transition-[opacity,box-shadow]"
                :class="
                    dragging && dragging.id === species.id
                        ? 'opacity-40'
                        : 'opacity-100'
                "
            >
                <span
                    class="flex size-8 shrink-0 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground hover:bg-muted active:cursor-grabbing"
                    aria-label="Drag to reorder"
                    @pointerdown.prevent="onHandlePointerDown($event, species)"
                    @pointermove="onHandlePointerMove"
                    @pointerup="onHandlePointerUp"
                >
                    <GripVertical class="size-4" />
                </span>
                <span
                    class="w-6 text-center text-sm font-medium text-muted-foreground tabular-nums"
                >
                    {{ index + 1 }}
                </span>
                <Input
                    :default-value="species.name"
                    class="flex-1 border-transparent bg-transparent shadow-none hover:border-input focus-visible:border-input"
                    :aria-label="`Species ${index + 1} name`"
                    @blur="renameSpecies(species, $event.target.value)"
                    @keydown.enter.prevent="$event.target.blur()"
                />
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Remove ${species.name}`"
                    @click="removeSpecies(species)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
        </ul>

        <Empty
            v-else
            class="max-w-xl rounded-[14px] border border-dashed border-border bg-muted/40"
        >
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Leaf />
                </EmptyMedia>
                <EmptyTitle>No species yet</EmptyTitle>
                <EmptyDescription>{{ emptyDescription }}</EmptyDescription>
            </EmptyHeader>
        </Empty>

        <!-- The floating clone that tracks the cursor while dragging. -->
        <Teleport to="body">
            <div
                v-if="dragging"
                class="pointer-events-none fixed z-50 flex scale-[1.02] items-center gap-2 rounded-lg border border-primary/40 bg-card p-2 shadow-2xl ring-1 ring-primary/20"
                :style="{
                    left: `${pointer.x - grabOffset.x}px`,
                    top: `${pointer.y - grabOffset.y}px`,
                    width: `${rowWidth}px`,
                }"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-md text-primary"
                >
                    <GripVertical class="size-4" />
                </span>
                <span
                    class="w-6 text-center text-sm font-medium text-muted-foreground tabular-nums"
                >
                    {{ draggingIndex + 1 }}
                </span>
                <span class="flex-1 truncate px-3 text-sm text-foreground">
                    {{ dragging.name }}
                </span>
            </div>
        </Teleport>
    </section>
</template>
