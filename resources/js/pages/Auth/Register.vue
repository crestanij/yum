<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChefHat, ShieldCheck } from '@lucide/vue';
import * as rootRoutes from '@routes';
import * as registerRoutes from '@routes/register';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(registerRoutes.store.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Setup Admin Account" />
    <div class="flex min-h-dvh flex-col items-center justify-center bg-background px-4 py-10">
        <div class="w-full max-w-sm space-y-6">
            <div class="flex flex-col items-center text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-600 text-white shadow-sm">
                    <ChefHat class="h-6 w-6" />
                </div>
                <h1 class="mt-4 text-2xl font-bold tracking-tight">Welcome to Yum</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Create the first Administrator account. Public signup closes automatically afterwards.
                </p>
            </div>

            <Card class="p-6">
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <Label for="name">Your Name</Label>
                        <Input id="name" v-model="form.name" type="text" autocomplete="name" placeholder="Jeremy" required />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="form.email" type="email" autocomplete="email" required />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="password">Password (min 8 chars)</Label>
                        <Input id="password" v-model="form.password" type="password" autocomplete="new-password" required />
                        <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="password_confirmation">Confirm Password</Label>
                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                        />
                    </div>

                    <Button type="submit" class="w-full" :disabled="form.processing">
                        <ShieldCheck class="h-4 w-4" />
                        {{ form.processing ? 'Creating Admin...' : 'Create Admin Account' }}
                    </Button>
                </form>
            </Card>

            <div class="text-center text-sm text-muted-foreground">
                Already have an account?
                <Link :href="rootRoutes.login.url()" class="font-medium text-foreground underline underline-offset-4">
                    Sign In
                </Link>
            </div>
        </div>
    </div>
</template>
