<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { KeyRound, Shield, Trash2, UserPlus } from '@lucide/vue';
import * as adminUserRoutes from '@routes/admin/users';
import { ref } from 'vue';

interface AdminUserRow {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    recipes_count: number;
    recipe_logs_count: number;
    created_at: string;
}

defineProps<{
    users: AdminUserRow[];
}>();

const page = usePage<SharedPageProps>();
const currentUserId = page.props.auth.user?.id;

const inviteForm = useForm({
    name: '',
    email: '',
    password: '',
    is_admin: false,
});

const resetTarget = ref<AdminUserRow | null>(null);
const resetForm = useForm({
    password: '',
});

function inviteUser() {
    inviteForm.post(adminUserRoutes.store.url(), {
        onSuccess: () => inviteForm.reset(),
    });
}

function toggleAdmin(user: AdminUserRow) {
    router.patch(adminUserRoutes.toggleAdmin.url(user.id));
}

function openReset(user: AdminUserRow) {
    resetTarget.value = user;
    resetForm.reset();
}

function submitReset() {
    if (!resetTarget.value) return;
    resetForm.put(adminUserRoutes.resetPassword.url(resetTarget.value.id), {
        onSuccess: () => {
            resetTarget.value = null;
            resetForm.reset();
        },
    });
}

function removeUser(user: AdminUserRow) {
    if (!confirm(`Remove ${user.name} (${user.email})? Their recipes will stay in the shared cookbook.`)) return;
    router.delete(adminUserRoutes.destroy.url(user.id));
}
</script>

<template>
    <Head title="Admin · Users" />
    <AppLayout title="Admin">
        <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Family & Users</h1>
                <p class="text-sm text-muted-foreground">
                    Yum is invite-only. Add family members and friends here so they can browse, add, and log recipes together.
                </p>
            </div>

            <Card class="p-6">
                <h2 class="flex items-center gap-2 text-base font-semibold">
                    <UserPlus class="h-4 w-4" />
                    Invite Family Member or Friend
                </h2>
                <form class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="inviteUser">
                    <div class="space-y-1.5">
                        <Label for="invite_name">Name</Label>
                        <Input id="invite_name" v-model="inviteForm.name" placeholder="Mum" required />
                        <p v-if="inviteForm.errors.name" class="text-xs text-destructive">{{ inviteForm.errors.name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="invite_email">Email</Label>
                        <Input id="invite_email" v-model="inviteForm.email" type="email" placeholder="mum@example.com" required />
                        <p v-if="inviteForm.errors.email" class="text-xs text-destructive">{{ inviteForm.errors.email }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="invite_password">Temporary Password</Label>
                        <Input id="invite_password" v-model="inviteForm.password" type="password" placeholder="Min 8 chars" required />
                        <p v-if="inviteForm.errors.password" class="text-xs text-destructive">{{ inviteForm.errors.password }}</p>
                    </div>
                    <div class="flex flex-col justify-end gap-2">
                        <label class="flex items-center gap-2 text-xs text-muted-foreground">
                            <input v-model="inviteForm.is_admin" type="checkbox" class="h-4 w-4 rounded accent-primary" />
                            Grant Admin role
                        </label>
                        <Button type="submit" :disabled="inviteForm.processing">Create Account</Button>
                    </div>
                </form>
            </Card>

            <Card class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Member</th>
                                <th class="px-4 py-3 font-medium">Role</th>
                                <th class="px-4 py-3 font-medium">Contributions</th>
                                <th class="px-4 py-3 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="u in users" :key="u.id">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ u.name }}</div>
                                    <div class="text-xs text-muted-foreground">{{ u.email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge :variant="u.is_admin ? 'default' : 'secondary'">
                                        {{ u.is_admin ? 'Admin' : 'Member' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ u.recipes_count }} recipes · {{ u.recipe_logs_count }} logs
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1.5">
                                        <Button variant="outline" size="sm" @click="toggleAdmin(u)">
                                            <Shield class="h-3.5 w-3.5" />
                                            {{ u.is_admin ? 'Revoke Admin' : 'Make Admin' }}
                                        </Button>
                                        <Button variant="outline" size="sm" @click="openReset(u)">
                                            <KeyRound class="h-3.5 w-3.5" />
                                            Reset PW
                                        </Button>
                                        <Button
                                            v-if="u.id !== currentUserId"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Delete user"
                                            @click="removeUser(u)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>

        <Dialog
            :open="resetTarget !== null"
            :title="`Reset password for ${resetTarget?.name ?? ''}`"
            description="Set a new password (minimum 8 characters)."
            @update:open="(v) => !v && (resetTarget = null)"
        >
            <form class="space-y-4" @submit.prevent="submitReset">
                <div class="space-y-1.5">
                    <Label for="reset_pw">New Password</Label>
                    <Input id="reset_pw" v-model="resetForm.password" type="password" required />
                    <p v-if="resetForm.errors.password" class="text-xs text-destructive">{{ resetForm.errors.password }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="resetTarget = null">Cancel</Button>
                    <Button type="submit" :disabled="resetForm.processing">Save Password</Button>
                </div>
            </form>
        </Dialog>
        </AdminLayout>
    </AppLayout>
</template>
