<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import SpeciesList from '@/components/qc/SpeciesList.vue';
import { index as speciesIndex } from '@/routes/qc/companies/species';

const props = defineProps({
    company: { type: Object, required: true },
    // The list this page keeps: 'core_veneer' or 'face_veneer'.
    activeType: { type: String, default: 'core_veneer' },
    species: { type: Array, default: () => [] },
});

// The two lists are kept on their own pages, so each names itself rather
// than being told apart by a tab.
const COPY = {
    core_veneer: {
        title: 'Core veneer species',
        description:
            'The timber species this company uses for core veneer. Drag to order the list by usage — the most-used first.',
        placeholder: 'Add a core veneer species, e.g. Rubberwood',
        emptyDescription:
            'Add the timber species used for core veneer so they are ready to pick when recording reports.',
    },
    face_veneer: {
        title: 'Face veneer species',
        description:
            'The timber species this company uses for face veneer. Drag to order the list by usage — the most-used first.',
        placeholder: 'Add a face veneer species, e.g. Gurjan',
        emptyDescription:
            'Add the timber species used for face veneer so they are ready to pick when recording reports.',
    },
};

const copy = computed(() => COPY[props.activeType] ?? COPY.core_veneer);

const breadcrumbs = computed(() => [
    {
        title: copy.value.title,
        href: speciesIndex.url(props.company.id, {
            query: { type: props.activeType },
        }),
    },
]);
</script>

<template>
    <Head :title="copy.title" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading :title="copy.title" :description="copy.description" />

        <SpeciesList
            :key="activeType"
            :company-id="company.id"
            :type="activeType"
            :placeholder="copy.placeholder"
            :empty-description="copy.emptyDescription"
            :species="species"
        />
    </div>
</template>
