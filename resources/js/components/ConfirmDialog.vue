<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { buttonVariants } from '@/components/ui/button';

type Props = {
    open?: boolean;
    title?: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    /** Styles the confirm button as a destructive action. */
    destructive?: boolean;
    /** The subject of the confirmation, handed back with the confirm event. */
    payload?: unknown;
};

const props = withDefaults(defineProps<Props>(), {
    open: false,
    title: 'Are you sure?',
    description: '',
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    destructive: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [payload: unknown];
}>();

/**
 * The payload as it was when the dialog opened. Confirming closes the
 * dialog first, which usually clears whatever the parent used to open it,
 * so the value has to be captured up front to survive the round trip.
 */
const capturedPayload = ref<unknown>(null);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            capturedPayload.value = props.payload ?? null;
        }
    },
    { immediate: true },
);

const confirmClass = computed(() =>
    props.destructive ? buttonVariants({ variant: 'destructive' }) : undefined,
);
</script>

<template>
    <AlertDialog
        :open="open"
        @update:open="(value) => emit('update:open', value)"
    >
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="description">
                    {{ description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>{{ cancelLabel }}</AlertDialogCancel>
                <AlertDialogAction
                    :class="confirmClass"
                    @click="emit('confirm', capturedPayload)"
                >
                    {{ confirmLabel }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
