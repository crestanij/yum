<script setup lang="ts">
import AuthLayout from '@core/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Create account" />
    <AuthLayout title="Create account" description="The first account becomes the administrator">
        <form class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-medium">Name</label>
                <input
                    id="name"
                    type="text"
                    required
                    autocomplete="name"
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="form.name"
                    @input="form.name = ($event.target as HTMLInputElement).value"
                />
                <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
            </div>

            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-medium">Email</label>
                <input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="form.email"
                    @input="form.email = ($event.target as HTMLInputElement).value"
                />
                <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-medium">Password</label>
                <input
                    id="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="form.password"
                    @input="form.password = ($event.target as HTMLInputElement).value"
                />
                <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-medium">Confirm password</label>
                <input
                    id="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="form.password_confirmation"
                    @input="form.password_confirmation = ($event.target as HTMLInputElement).value"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-50 cursor-pointer"
            >
                {{ form.processing ? 'Creating account...' : 'Create account' }}
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-muted-foreground">
            Already have an account?
            <Link href="/login" class="font-medium text-foreground underline underline-offset-4">
                Sign in
            </Link>
        </p>
    </AuthLayout>
</template>
