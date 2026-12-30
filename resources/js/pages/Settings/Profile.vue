<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import { useAppearance, type Appearance } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import type { UserSummary } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Monitor, Moon, Save, Sun } from '@lucide/vue';
import * as profileRoutes from '@routes/profile';

const props = defineProps<{
    user: UserSummary;
}>();

const { appearance, updateAppearance } = useAppearance();

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const themeOptions: Array<{ value: Appearance; label: string }> = [
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
    { value: 'system', label: 'System' },
];

function saveProfile() {
    profileForm.patch(profileRoutes.update.url());
}

function savePassword() {
    passwordForm.put(profileRoutes.password.url(), {
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Profile & Preferences" />
    <AppLayout title="Profile">
        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Profile & Preferences</h1>
                <p class="text-sm text-muted-foreground">Manage your account details, password, and display theme.</p>
            </div>

            <Card class="p-6">
                <h2 class="text-base font-semibold">Appearance</h2>
                <p class="mt-1 text-sm text-muted-foreground">Choose how Yum looks on this device.</p>
                <div class="mt-4 grid grid-cols-3 gap-2">
                    <Button
                        v-for="opt in themeOptions"
                        :key="opt.value"
                        :variant="appearance === opt.value ? 'default' : 'outline'"
                        @click="updateAppearance(opt.value)"
                    >
                        <Sun v-if="opt.value === 'light'" class="h-4 w-4" />
                        <Moon v-else-if="opt.value === 'dark'" class="h-4 w-4" />
                        <Monitor v-else class="h-4 w-4" />
                        {{ opt.label }}
                    </Button>
                </div>
            </Card>

            <Card class="p-6">
                <h2 class="text-base font-semibold">Account Information</h2>
                <form class="mt-4 space-y-4" @submit.prevent="saveProfile">
                    <div class="space-y-1.5">
                        <Label for="name">Name</Label>
                        <Input id="name" v-model="profileForm.name" required />
                        <p v-if="profileForm.errors.name" class="text-xs text-destructive">{{ profileForm.errors.name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="profileForm.email" type="email" required />
                        <p v-if="profileForm.errors.email" class="text-xs text-destructive">{{ profileForm.errors.email }}</p>
                    </div>
                    <Button type="submit" :disabled="profileForm.processing">
                        <Save class="h-4 w-4" />
                        Save Profile
                    </Button>
                </form>
            </Card>

            <Card class="p-6">
                <h2 class="text-base font-semibold">Change Password</h2>
                <form class="mt-4 space-y-4" @submit.prevent="savePassword">
                    <div class="space-y-1.5">
                        <Label for="current_password">Current Password</Label>
                        <Input id="current_password" v-model="passwordForm.current_password" type="password" required />
                        <p v-if="passwordForm.errors.current_password" class="text-xs text-destructive">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="new_password">New Password</Label>
                        <Input id="new_password" v-model="passwordForm.password" type="password" required />
                        <p v-if="passwordForm.errors.password" class="text-xs text-destructive">{{ passwordForm.errors.password }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="confirm_password">Confirm New Password</Label>
                        <Input id="confirm_password" v-model="passwordForm.password_confirmation" type="password" required />
                    </div>
                    <Button type="submit" :disabled="passwordForm.processing">
                        Update Password
                    </Button>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
