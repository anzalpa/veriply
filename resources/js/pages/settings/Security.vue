<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();
</script>

<template>
    <Head title="Security settings" />

    <SettingsLayout>
        <div class="space-y-6">
            <Form
                v-bind="SecurityController.update.form()"
                :options="{
                    preserveScroll: true,
                }"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <!-- Password Group -->
                <div class="rounded-xl bg-[#f9f9fb] p-1" style="--tw-shadow: 0px 0px 1.5px .5px var(--tw-shadow-color, #0000001f) inset; box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow);">
                    <div class="px-5 py-5">
                        <h2 class="text-lg font-semibold text-foreground">Update password</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Ensure your account is using a long, random password to stay secure.
                            <a href="#" class="text-blue-600 hover:underline">Learn more</a>
                        </p>
                    </div>

                    <div>
                        <!-- Current Password Field -->
                        <div class="rounded-t-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                            <div class="grid grid-cols-2 gap-8">
                                <div>
                                    <h3 class="text-sm font-semibold text-foreground">Current password</h3>
                                    <p class="mt-1 text-sm text-muted-foreground">
                                        Enter your current password to confirm changes.
                                    </p>
                                </div>
                                <div>
                                    <PasswordInput
                                        id="current_password"
                                        name="current_password"
                                        class="w-full"
                                        autocomplete="current-password"
                                        placeholder="Current password"
                                    />
                                    <InputError :message="errors.current_password" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <!-- New Password Field -->
                        <div class="border border-[rgba(0,6,46,0.196)] bg-white p-5">
                            <div class="grid grid-cols-2 gap-8">
                                <div>
                                    <h3 class="text-sm font-semibold text-foreground">New password</h3>
                                    <p class="mt-1 text-sm text-muted-foreground">
                                        Choose a strong password with at least 8 characters.
                                    </p>
                                </div>
                                <div>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        class="w-full"
                                        autocomplete="new-password"
                                        placeholder="New password"
                                        :passwordrules="props.passwordRules"
                                    />
                                    <InputError :message="errors.password" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <!-- Confirm Password Field -->
                        <div class="rounded-b-xl border border-[rgba(0,6,46,0.196)] bg-white p-5">
                            <div class="grid grid-cols-2 gap-8">
                                <div>
                                    <h3 class="text-sm font-semibold text-foreground">Confirm password</h3>
                                    <p class="mt-1 text-sm text-muted-foreground">
                                        Re-enter your new password to confirm.
                                    </p>
                                </div>
                                <div>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        class="w-full"
                                        autocomplete="new-password"
                                        placeholder="Confirm password"
                                        :passwordrules="props.passwordRules"
                                    />
                                    <InputError :message="errors.password_confirmation" class="mt-2" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-password-button"
                    >
                        Save changes
                    </Button>
                </div>
            </Form>

            <ManageTwoFactor
                :canManageTwoFactor="canManageTwoFactor"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />

            <ManagePasskeys
                :canManagePasskeys="canManagePasskeys"
                :passkeys="passkeys"
            />
        </div>
    </SettingsLayout>
</template>
