<script setup lang="ts">
import { useAppearance, type Appearance } from '@core/composables/useAppearance';
import AppLayout from '@core/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Monitor, Moon, Sun } from '@lucide/vue';

const props = defineProps<{
    profile: {
        id: number;
        name: string;
        email: string;
        is_admin: boolean;
        created_at: string | null;
    };
}>();

const { appearance, setAppearance } = useAppearance();

const profileForm = useForm({
    name: props.profile.name,
    email: props.profile.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const themeOptions: Array<{ value: Appearance; label: string; icon: typeof Sun }> = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];

function saveProfile() {
    profileForm.patch('/settings/profile', { preserveScroll: true });
}

function savePassword() {
    passwordForm.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Settings" />
    <AppLayout title="Settings">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Account Settings</h1>
                <p class="text-sm text-muted-foreground">Manage your profile, password, and display appearance.</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Profile Card -->
                <section class="rounded-xl border border-border bg-card p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold">Profile</h2>
                        <p class="text-xs text-muted-foreground">Update your display name and email address.</p>
                    </div>
                    <form class="space-y-4" @submit.prevent="saveProfile">
                        <div class="space-y-1.5">
                            <label for="profile-name" class="block text-sm font-medium">Name</label>
                            <input
                                id="profile-name"
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :value="profileForm.name"
                                @input="profileForm.name = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="profileForm.errors.name" class="text-xs text-destructive">{{ profileForm.errors.name }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="profile-email" class="block text-sm font-medium">Email</label>
                            <input
                                id="profile-email"
                                type="email"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :value="profileForm.email"
                                @input="profileForm.email = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="profileForm.errors.email" class="text-xs text-destructive">{{ profileForm.errors.email }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="profileForm.processing"
                            class="inline-flex min-h-11 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50 cursor-pointer"
                        >
                            Save profile
                        </button>
                    </form>
                </section>

                <!-- Password Card -->
                <section class="rounded-xl border border-border bg-card p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold">Change Password</h2>
                        <p class="text-xs text-muted-foreground">Use a strong password of at least 8 characters.</p>
                    </div>
                    <form class="space-y-4" @submit.prevent="savePassword">
                        <div class="space-y-1.5">
                            <label for="current-password" class="block text-sm font-medium">Current password</label>
                            <input
                                id="current-password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :value="passwordForm.current_password"
                                @input="passwordForm.current_password = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="passwordForm.errors.current_password" class="text-xs text-destructive">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="new-password" class="block text-sm font-medium">New password</label>
                            <input
                                id="new-password"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :value="passwordForm.password"
                                @input="passwordForm.password = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="passwordForm.errors.password" class="text-xs text-destructive">
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="confirm-password" class="block text-sm font-medium">Confirm new password</label>
                            <input
                                id="confirm-password"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :value="passwordForm.password_confirmation"
                                @input="passwordForm.password_confirmation = ($event.target as HTMLInputElement).value"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="inline-flex min-h-11 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50 cursor-pointer"
                        >
                            Update password
                        </button>
                    </form>
                </section>
            </div>

            <!-- Appearance Card -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-4">
                <div>
                    <h2 class="text-base font-semibold">Appearance</h2>
                    <p class="text-xs text-muted-foreground">Choose how this application looks on your device.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="opt in themeOptions"
                        :key="opt.value"
                        type="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition-colors cursor-pointer"
                        :class="
                            appearance === opt.value
                                ? 'border-primary bg-primary/10 text-foreground'
                                : 'border-border bg-background text-muted-foreground hover:text-foreground'
                        "
                        @click="setAppearance(opt.value)"
                    >
                        <component :is="opt.icon" class="size-4" />
                        {{ opt.label }}
                    </button>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
