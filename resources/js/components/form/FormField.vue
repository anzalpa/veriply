<script setup lang="ts">
type Props = {
    label: string;
    description?: string;
    htmlFor?: string;
    error?: string;
    hint?: string;
};

defineProps<Props>();
</script>

<template>
    <div class="space-y-3">
        <!-- Label and Description -->
        <div class="space-y-1">
            <label
                v-if="label"
                :for="htmlFor"
                class="block text-sm font-medium text-foreground"
            >
                {{ label }}
            </label>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <!-- Input Slot -->
        <div>
            <slot />
        </div>

        <!-- Hint or Error -->
        <p
            v-if="hint && !error"
            class="text-sm text-muted-foreground"
        >
            {{ hint }}
        </p>
        <p
            v-if="error"
            class="text-sm text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>
