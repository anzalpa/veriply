<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div
        class="rounded-xl bg-form-group p-1"
        style="
            --tw-shadow: 0px 0px 1.5px 0.5px var(--tw-shadow-color, #0000001f)
                inset;
            box-shadow:
                var(--tw-inset-shadow), var(--tw-inset-ring-shadow),
                var(--tw-ring-offset-shadow), var(--tw-ring-shadow),
                var(--tw-shadow);
        "
    >
        <div class="px-5 py-5">
            <h2 class="text-medium font-medium text-foreground">{{ title }}</h2>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <div
            class="[&>div+div]:border-t-0 [&>div:first-child]:rounded-t-xl [&>div:last-child]:rounded-b-xl"
        >
            <slot />
        </div>
    </div>
</template>
