<script setup>
import { Head } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-6">
        <Heading title="Dashboard" description="Licenses assigned to you." />

        <Empty
            class="rounded-[14px] border border-dashed border-border bg-muted/40"
        >
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <KeyRound />
                </EmptyMedia>
                <EmptyTitle>No licenses assigned</EmptyTitle>
                <EmptyDescription>
                    Licenses assigned to you by your organisation admin will
                    show up here.
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    </div>
</template>
