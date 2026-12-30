<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChefHat, Lock } from '@lucide/vue';
import * as rootRoutes from '@routes';
import * as loginRoutes from '@routes/login';

defineProps<{
    canRegister: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

function submit() {
    form.post(loginRoutes.store.url(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign In" />
    <div class="flex min-h-dvh flex-col items-center justify-center bg-background px-4 py-10">
        <div class="w-full max-w-sm space-y-6">
            <div class="flex flex-col items-center text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-600 text-white shadow-sm">
                    <ChefHat class="h-6 w-6" />
                </div>
                <h1 class="mt-4 text-2xl font-bold tracking-tight">Sign in to Yum</h1>
                <p class="mt-1 text-sm text-muted-foreground">Your shared family & friends recipe book</p>
            </div>

            <Card class="p-6">
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            placeholder="you@example.com"
                            required
                        />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="password">Password</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            required
                        />
                        <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-muted-foreground">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-input accent-primary"
                        />
                        Keep me signed in (30 days)
                    </label>

                    <Button type="submit" class="w-full" :disabled="form.processing">
                        <Lock class="h-4 w-4" />
                        {{ form.processing ? 'Signing in...' : 'Sign In' }}
                    </Button>
                </form>
            </Card>

            <div v-if="canRegister" class="text-center text-sm text-muted-foreground">
                First time setting up Yum?
                <Link :href="rootRoutes.register.url()" class="font-medium text-foreground underline underline-offset-4">
                    Create Admin Account
                </Link>
            </div>
            <p v-else class="text-center text-xs text-muted-foreground">
                Invite-only cookbook. Ask your family admin for an account.
            </p>
        </div>
    </div>
</template>
