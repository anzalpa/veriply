<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { send } from '@/routes/verification';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Profile settings" />

    <SettingsLayout>
        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <!-- Profile Information Group -->
            <div class="rounded-xl bg-[#f9f9fb] p-1" style="--tw-shadow: 0px 0px 1.5px .5px var(--tw-shadow-color, #0000001f) inset; box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow);">
                <div class="px-5 py-5">
                    <h2 class="text-lg font-semibold text-foreground">Profile information</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Update your name and email address.
                        <a href="#" class="text-blue-600 hover:underline">Learn more</a>
                    </p>
                </div>

                <div>
                    <!-- Name Field -->
                    <div class="rounded-t-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Name</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    Your full name as it will appear throughout the application.
                                </p>
                            </div>
                            <div>
                                <Input
                                    id="name"
                                    class="w-full"
                                    name="name"
                                    :default-value="user.name"
                                    required
                                    autocomplete="name"
                                    placeholder="Full name"
                                />
                                <InputError :message="errors.name" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <!-- Email Field -->
                    <div class="rounded-b-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                        <div class="grid grid-cols-2 gap-8">
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">Email address</h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    Your email address used for notifications and account recovery.
                                </p>
                            </div>
                            <div>
                                <Input
                                    id="email"
                                    type="email"
                                    class="w-full"
                                    name="email"
                                    :default-value="user.email"
                                    required
                                    autocomplete="username"
                                    placeholder="Email address"
                                />
                                <InputError :message="errors.email" class="mt-2" />

                                <div v-if="page.props.mustVerifyEmail && !user.email_verified_at" class="mt-2">
                                    <p class="text-sm text-muted-foreground">
                                        Your email address is unverified.
                                        <Link
                                            :href="send()"
                                            as="button"
                                            class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                        >
                                            Click here to re-send the verification email.
                                        </Link>
                                    </p>

                                    <div
                                        v-if="page.props.status === 'verification-link-sent'"
                                        class="mt-2 text-sm font-medium text-green-600"
                                    >
                                        A new verification link has been sent to your email address.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button">
                    Save changes
                </Button>
            </div>
        </Form>

        <DeleteUser />
    </SettingsLayout>
</template>
