<script setup lang="ts">
import AuthLayout from '@core/layouts/AuthLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{
    registrationOpen: boolean;
}>();

const page = usePage<any>();
const status = computed(() => page.props.flash?.status ?? null);

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />
    <AuthLayout title="Sign in" :description="page.props.app?.tagline || 'Access your workspace'">
        <div
            v-if="status"
            class="mb-4 rounded-lg border border-border bg-muted px-3 py-2 text-xs text-foreground"
        >
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-medium">Email</label>
                <input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="you@example.com"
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
                    autocomplete="current-password"
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="form.password"
                    @input="form.password = ($event.target as HTMLInputElement).value"
                />
                <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-muted-foreground">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-4 rounded border-input accent-primary"
                />
                Keep me signed in
            </label>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-50 cursor-pointer"
            >
                {{ form.processing ? 'Signing in...' : 'Sign in' }}
            </button>
        </form>

        <p v-if="registrationOpen" class="mt-4 text-center text-xs text-muted-foreground">
            First time here?
            <Link href="/register" class="font-medium text-foreground underline underline-offset-4">
                Create account
            </Link>
        </p>
    </AuthLayout>
</template>
