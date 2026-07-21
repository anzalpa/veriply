<script setup>
import { Head } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import Heading from '@/components/Heading.vue';
import SpeciesList from '@/components/qc/SpeciesList.vue';
import { Separator } from '@/components/ui/separator';
import { index as speciesIndex } from '@/routes/qc/companies/species';

const props = defineProps({
    company: { type: Object, required: true },
    coreVeneerSpecies: { type: Array, default: () => [] },
    faceVeneerSpecies: { type: Array, default: () => [] },
});

const breadcrumbs = [
    { title: 'Species', href: speciesIndex.url(props.company.id) },
];
</script>

<template>
    <Head title="Species" />

    <div class="space-y-6">
        <Breadcrumbs :breadcrumbs="breadcrumbs" class="pb-2" />

        <Heading
            title="Species"
            description="The timber species this company uses, kept as separate lists for core veneer and face veneer. Drag to order each list by usage — the most-used first."
        />

        <SpeciesList
            :company-id="company.id"
            type="core_veneer"
            title="Core veneer species"
            description="Species used to make the core veneer."
            placeholder="Add a core veneer species, e.g. Rubberwood"
            empty-description="Add the timber species used for core veneer so they are ready to pick when recording reports."
            :species="coreVeneerSpecies"
        />

        <Separator />

        <SpeciesList
            :company-id="company.id"
            type="face_veneer"
            title="Face veneer species"
            description="Species used to make the face veneer."
            placeholder="Add a face veneer species, e.g. Gurjan"
            empty-description="Add the timber species used for face veneer so they are ready to pick when recording reports."
            :species="faceVeneerSpecies"
        />
    </div>
</template>
