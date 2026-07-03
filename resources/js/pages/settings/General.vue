<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

type Props = {
    environment: {
        name: string;
        handle: string;
        color: string;
        gitBranch: string;
        phpVersion: string;
        nodeVersion: string;
    };
};

const props = defineProps<Props>();

const form = useForm({
    name: props.environment.name,
    handle: props.environment.handle,
    color: props.environment.color,
    gitBranch: props.environment.gitBranch,
    phpVersion: props.environment.phpVersion,
    nodeVersion: props.environment.nodeVersion,
});

const colors = [
    { value: 'blue', color: '#3b82f6' },
    { value: 'green', color: '#22c55e' },
    { value: 'orange', color: '#f97316' },
    { value: 'purple', color: '#a855f7' },
    { value: 'red', color: '#ef4444' },
    { value: 'yellow', color: '#eab308' },
    { value: 'cyan', color: '#06b6d4' },
    { value: 'gray', color: '#6b7280' },
];

const gitBranches = ['main', 'develop', 'staging'];
const phpVersions = ['PHP 8.4', 'PHP 8.3', 'PHP 8.2', 'PHP 8.1'];
const nodeVersions = ['Node 22', 'Node 20', 'Node 18'];

const handleSubmit = () => {
    form.post('/settings/general', {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Settings - General" />

    <SettingsLayout>
        <form @submit.prevent="handleSubmit" class="space-y-6">
            <!-- General Settings Group -->
            <div class="rounded-xl bg-[#f9f9fb] p-1" style="--tw-shadow: 0px 0px 1.5px .5px var(--tw-shadow-color, #0000001f) inset; box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow);">
                <div class="px-5 py-5">
                    <h2 class="text-lg font-semibold text-foreground">General settings</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        General settings for this environment.
                        <a href="#" class="text-blue-600 hover:underline">Learn more</a>
                    </p>
                </div>

                <div>
                    <!-- Environment Name Field -->
                    <div class="rounded-t-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Environment name</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    The name used to identify your environment.
                                </p>
                            </div>
                            <div>
                                <Input
                                    v-model="form.name"
                                    type="text"
                                    class="w-full"
                                    required
                                />
                                <p class="mt-2 text-sm text-muted-foreground">
                                    The handle is {{ form.handle }}.
                                    <a href="#" class="text-foreground hover:underline">Change</a>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Environment Color Field -->
                    <div class="rounded-b-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Environment color</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    Select a color to identify your environment.
                                </p>
                            </div>
                            <div>
                                <div class="flex gap-2">
                                    <button
                                        v-for="colorOption in colors"
                                        :key="colorOption.value"
                                        type="button"
                                        @click="form.color = colorOption.value"
                                        :class="[
                                            'h-5 w-5 rounded-md transition-all',
                                            form.color === colorOption.value
                                                ? 'ring-2 ring-black ring-offset-2'
                                                : 'ring-1 ring-gray-300'
                                        ]"
                                        :style="{ backgroundColor: colorOption.color }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Git Group -->
            <div class="rounded-xl bg-[#f9f9fb] p-1" style="--tw-shadow: 0px 0px 1.5px .5px var(--tw-shadow-color, #0000001f) inset; box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow);">
                <div class="px-5 py-5">
                    <h2 class="text-lg font-semibold text-foreground">Git</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Manage your Git settings.
                        <a href="#" class="text-blue-600 hover:underline">Learn more</a>
                    </p>
                </div>

                <div>
                    <!-- Git Branch Field -->
                    <div class="rounded-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Git branch</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    The git branch used for your environment's deployments.
                                </p>
                            </div>
                            <div>
                                <Select v-model="form.gitBranch">
                                    <SelectTrigger class="w-full">
                                        <div class="flex items-center gap-2">
                                            <svg class="h-4 w-4 text-muted-foreground" viewBox="0 0 16 16" fill="currentColor">
                                                <path fill-rule="evenodd" d="M11.75 2.5a.75.75 0 100 1.5.75.75 0 000-1.5zm-2.25.75a2.25 2.25 0 113 2.122V6A2.5 2.5 0 0110 8.5H6a1 1 0 00-1 1v1.128a2.251 2.251 0 11-1.5 0V5.372a2.25 2.25 0 111.5 0v1.836A2.492 2.492 0 016 7h4a1 1 0 001-1v-.628A2.25 2.25 0 019.5 3.25zM4.25 12a.75.75 0 100 1.5.75.75 0 000-1.5zM3.5 3.25a.75.75 0 111.5 0 .75.75 0 01-1.5 0z"></path>
                                            </svg>
                                            <SelectValue />
                                        </div>
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="branch in gitBranches" :key="branch" :value="branch">
                                            {{ branch }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>

                    <!-- Info Banner -->
                    <div class="-mt-3 flex items-start gap-3 rounded-b-xl border border-[rgba(0,6,46,0.196)] bg-blue-50 p-4 text-sm text-blue-900">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
                        </svg>
                        <p>
                            You're using a legacy GitHub integration. To keep things running smoothly,
                            <a href="#" class="font-medium underline hover:no-underline">reconnect your repo</a>.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Environment Group -->
            <div class="rounded-xl bg-[#f9f9fb] p-1" style="--tw-shadow: 0px 0px 1.5px .5px var(--tw-shadow-color, #0000001f) inset; box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-shadow), var(--tw-shadow);">
                <div class="px-5 py-5">
                    <h2 class="text-lg font-semibold text-foreground">Environment</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Manage your environment settings.
                        <a href="#" class="text-blue-600 hover:underline">Learn more</a>
                    </p>
                </div>

                <div>
                    <!-- PHP Version Field -->
                    <div class="rounded-t-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">PHP version</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    The PHP version that will be used by your environment.
                                </p>
                            </div>
                            <div>
                                <Select v-model="form.phpVersion">
                                    <SelectTrigger class="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="version in phpVersions" :key="version" :value="version">
                                            {{ version }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>

                    <!-- Node Version Field -->
                    <div class="rounded-b-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Node version</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    The Node version that will be used by your environment.
                                </p>
                            </div>
                            <div>
                                <Select v-model="form.nodeVersion">
                                    <SelectTrigger class="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="version in nodeVersions" :key="version" :value="version">
                                            {{ version }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </SettingsLayout>
</template>
