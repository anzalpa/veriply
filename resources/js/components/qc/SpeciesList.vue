<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { GripVertical, Leaf, Plus, Trash2 } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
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
    placeholder: { type: String, default: 'Add a species' },
    emptyDescription: { type: String, required: true },
    species: { type: Array, default: () => [] },
});

// A local, reorderable copy that re-syncs whenever the server sends fresh
// data (after add, rename, delete or reorder) — except mid-drag, where the
// pointer owns the order.
const items = ref([...props.species]);

watch(
    () => props.species,
    (value) => {
        if (dragging.value === null) {
            items.value = [...value];
        }
    },
);

const addForm = useForm({ name: '', type: props.type });

const addSpecies = () => {
    addForm.post(speciesStore.url(props.companyId), {
        preserveScroll: true,
        preserveState: true,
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
        { preserveScroll: true, preserveState: true },
    );
};

const removeSpecies = (species) => {
    router.delete(
        speciesDestroy.url({ company: props.companyId, species: species.id }),
        { preserveScroll: true, preserveState: true },
    );
};

/*
 * Reordering.
 *
 * The row geometry is measured once, when the drag starts, and every frame
 * after that is pure arithmetic against those fixed numbers. Nothing is read
 * back from the DOM mid-drag and the array is left untouched until the drop,
 * so the rows never fight the layout they are being measured against.
 *
 * While dragging, the rows slide via `translateY` and a floating clone
 * follows the cursor; the array is reordered once, on drop, at which point
 * every row already sits where its new index puts it.
 */
const listRef = ref(null);
const dragging = ref(null);
const targetIndex = ref(-1);
const pointer = ref({ x: 0, y: 0 });
const grabOffset = ref({ x: 0, y: 0 });
const rowWidth = ref(0);

// Row centres at drag start, and the gap between two adjacent centres.
let centers = [];
let step = 0;
let rowHeight = 0;

const stopDragging = () => {
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerCancel);
    window.removeEventListener('keydown', onDragKeydown);
    document.body.style.userSelect = '';
    dragging.value = null;
    targetIndex.value = -1;
};

const startDragging = (event, index) => {
    const rows = [...(listRef.value?.children ?? [])];
    const row = rows[index];

    if (!row) {
        return;
    }

    const rect = row.getBoundingClientRect();

    centers = rows.map((entry) => {
        const bounds = entry.getBoundingClientRect();

        return bounds.top + bounds.height / 2;
    });
    rowHeight = rect.height;
    step = centers.length > 1 ? centers[1] - centers[0] : rowHeight;
    grabOffset.value = {
        x: event.clientX - rect.left,
        y: event.clientY - rect.top,
    };
    rowWidth.value = rect.width;
    pointer.value = { x: event.clientX, y: event.clientY };
    targetIndex.value = index;
    dragging.value = { id: items.value[index].id, startIndex: index };

    document.body.style.userSelect = 'none';

    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerCancel);
    window.addEventListener('keydown', onDragKeydown);
};

const onHandlePointerDown = (event, index) => {
    if (event.button !== 0 || dragging.value !== null) {
        return;
    }

    startDragging(event, index);
};

const onPointerMove = (event) => {
    if (dragging.value === null) {
        return;
    }

    pointer.value = { x: event.clientX, y: event.clientY };

    // Where the dragged row's own centre now sits, rather than the cursor,
    // so grabbing a row near its edge doesn't bias the drop slot.
    const center = event.clientY - grabOffset.value.y + rowHeight / 2;

    let next = dragging.value.startIndex;

    while (next < centers.length - 1 && center > centers[next + 1]) {
        next += 1;
    }

    while (next > 0 && center < centers[next - 1]) {
        next -= 1;
    }

    targetIndex.value = next;
};

const onPointerUp = () => {
    if (dragging.value === null) {
        return;
    }

    const from = dragging.value.startIndex;
    const to = targetIndex.value;

    stopDragging();

    if (to === from || to < 0) {
        return;
    }

    const reordered = [...items.value];
    const [moved] = reordered.splice(from, 1);
    reordered.splice(to, 0, moved);
    items.value = reordered;

    router.put(
        speciesReorder.url(props.companyId),
        { ids: items.value.map((species) => species.id) },
        { preserveScroll: true, preserveState: true },
    );
};

// Escape abandons the drag and leaves the list as it was.
const onDragKeydown = (event) => {
    if (event.key === 'Escape') {
        stopDragging();
    }
};

const onPointerCancel = () => {
    stopDragging();
};

/**
 * Move a species one slot up or down and save, so the list can be ordered
 * from the keyboard as well as by dragging.
 */
const nudgeSpecies = (index, offset) => {
    const to = index + offset;

    if (to < 0 || to >= items.value.length) {
        return;
    }

    const reordered = [...items.value];
    const [moved] = reordered.splice(index, 1);
    reordered.splice(to, 0, moved);
    items.value = reordered;

    router.put(
        speciesReorder.url(props.companyId),
        { ids: items.value.map((species) => species.id) },
        { preserveScroll: true, preserveState: true },
    );
};

/**
 * How far a row slides while a drag is in progress: every row between the
 * dragged one and its target shifts one slot to make room.
 */
const rowShift = (index) => {
    if (dragging.value === null) {
        return 0;
    }

    const from = dragging.value.startIndex;
    const to = targetIndex.value;

    if (index === from) {
        return (to - from) * step;
    }

    if (from < to && index > from && index <= to) {
        return -step;
    }

    if (from > to && index >= to && index < from) {
        return step;
    }

    return 0;
};

/**
 * The position number a row shows, following it as it slides rather than
 * waiting for the drop.
 */
const rowPosition = (index) => {
    if (dragging.value === null) {
        return index + 1;
    }

    const from = dragging.value.startIndex;
    const to = targetIndex.value;

    if (index === from) {
        return to + 1;
    }

    if (from < to && index > from && index <= to) {
        return index;
    }

    if (from > to && index >= to && index < from) {
        return index + 2;
    }

    return index + 1;
};

onBeforeUnmount(stopDragging);
</script>

<template>
    <section class="space-y-4">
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
                class="flex items-center gap-2 rounded-lg border border-border bg-card p-2"
                :class="[
                    dragging
                        ? 'transition-transform duration-200 ease-out'
                        : '',
                    dragging && dragging.id === species.id
                        ? 'invisible'
                        : 'visible',
                ]"
                :style="{ transform: `translateY(${rowShift(index)}px)` }"
            >
                <button
                    type="button"
                    class="flex size-8 shrink-0 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:cursor-grabbing"
                    :aria-label="`Reorder ${species.name}. Use the arrow keys to move it.`"
                    @pointerdown.prevent="onHandlePointerDown($event, index)"
                    @keydown.up.prevent="nudgeSpecies(index, -1)"
                    @keydown.down.prevent="nudgeSpecies(index, 1)"
                >
                    <GripVertical class="size-4" />
                </button>
                <span
                    class="w-6 text-center text-sm font-medium text-muted-foreground tabular-nums"
                >
                    {{ rowPosition(index) }}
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
                class="pointer-events-none fixed z-50 flex items-center gap-2 rounded-lg border border-primary/40 bg-card p-2 shadow-lg ring-1 ring-primary/20"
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
                    {{ targetIndex + 1 }}
                </span>
                <span class="flex-1 truncate px-3 text-sm text-foreground">
                    {{ items[dragging.startIndex]?.name }}
                </span>
            </div>
        </Teleport>
    </section>
</template>
