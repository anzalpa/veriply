<script setup>
import InputError from '@/components/InputError.vue';

defineProps({
    label: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
    htmlFor: {
        type: String,
        default: null,
    },
    error: {
        type: String,
        default: null,
    },
    // Whether the value in the row falls outside what passes, which the
    // row is tinted to show.
    invalid: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        class="border p-5"
        :class="
            invalid
                ? 'border-destructive/40 bg-destructive/5'
                : 'border-form-group-border bg-card'
        "
    >
        <div class="grid grid-cols-2 gap-8">
            <div>
                <h3 class="text-sm font-medium">
                    <label v-if="htmlFor" :for="htmlFor">{{ label }}</label>
                    <template v-else>{{ label }}</template>
                </h3>
                <p
                    v-if="description"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <div>
                <slot />
                <InputError :message="error" class="mt-2" />
            </div>
        </div>
    </div>
</template>
