<script setup lang="ts">
import AdminLayout from '@core/layouts/AdminLayout.vue';
import AppLayout from '@core/layouts/AppLayout.vue';
import { formatDateTime } from '@core/lib/icons';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Check, Copy, KeyRound, Pencil, Plus, RefreshCw, Shield, Trash2, Users, X } from '@lucide/vue';
import { computed, ref } from 'vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string | null;
    owned_counts: Array<{ label: string; count: number }>;
}

const props = defineProps<{
    users: UserRow[];
    stats: {
        total_users: number;
        admin_count: number;
        domain_activity: number;
        registration_mode: string;
    };
}>();

const page = usePage<any>();
const currentUserId = computed<number | null>(() => page.props.auth?.user?.id ?? null);
const adminTimezone = computed<string>(() => page.props.app?.adminTimezone ?? 'Pacific/Auckland');
const searchQuery = ref('');
const copiedField = ref<string | null>(null);

const showCreateModal = ref(false);
const editingUser = ref<UserRow | null>(null);
const resetUser = ref<UserRow | null>(null);
const deletingUser = ref<UserRow | null>(null);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_admin: false,
});

const editForm = useForm({
    name: '',
    email: '',
    is_admin: false,
});

const resetForm = useForm({
    password: '',
    password_confirmation: '',
});

const filteredUsers = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.users;
    return props.users.filter(
        (u) => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q),
    );
});

function isLastAdmin(user: UserRow): boolean {
    return user.is_admin && props.stats.admin_count <= 1;
}

function generateStrongPassword(): string {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*';
    const bytes = new Uint32Array(16);
    crypto.getRandomValues(bytes);
    return Array.from(bytes, (b) => chars[b % chars.length]).join('');
}

async function copyPassword(value: string, key: string) {
    if (!value) return;
    try {
        await navigator.clipboard.writeText(value);
        copiedField.value = key;
        setTimeout(() => {
            if (copiedField.value === key) copiedField.value = null;
        }, 1800);
    } catch {
        // Ignore clipboard errors in insecure contexts
    }
}

function openCreate() {
    createForm.reset();
    createForm.clearErrors();
    showCreateModal.value = true;
}

function fillCreatePassword() {
    const pwd = generateStrongPassword();
    createForm.password = pwd;
    createForm.password_confirmation = pwd;
}

function submitCreate() {
    createForm.post('/admin/users', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}

function openEdit(user: UserRow) {
    editingUser.value = user;
    editForm.clearErrors();
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.is_admin = user.is_admin;
}

function submitEdit() {
    if (!editingUser.value) return;
    editForm.patch(`/admin/users/${editingUser.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
}

function openReset(user: UserRow) {
    resetUser.value = user;
    resetForm.reset();
    resetForm.clearErrors();
}

function fillResetPassword() {
    const pwd = generateStrongPassword();
    resetForm.password = pwd;
    resetForm.password_confirmation = pwd;
}

function submitReset() {
    if (!resetUser.value) return;
    resetForm.post(`/admin/users/${resetUser.value.id}/reset-password`, {
        preserveScroll: true,
        onSuccess: () => {
            resetUser.value = null;
            resetForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deletingUser.value) return;
    router.delete(`/admin/users/${deletingUser.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deletingUser.value = null;
        },
    });
}
</script>

<template>
    <Head title="Admin · Users" />
    <AppLayout title="Users">
        <AdminLayout>
            <!-- KPI Row -->
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs font-medium text-muted-foreground">Total Users</p>
                    <p class="mt-1 text-2xl font-semibold">{{ stats.total_users }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs font-medium text-muted-foreground">Administrators</p>
                    <p class="mt-1 text-2xl font-semibold">{{ stats.admin_count }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs font-medium text-muted-foreground">Registration Mode</p>
                    <p class="mt-1 text-lg font-semibold capitalize">
                        {{ stats.registration_mode.replace('_', '-') }}
                    </p>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <input
                    type="search"
                    placeholder="Search by name or email..."
                    class="flex h-11 w-full max-w-sm rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :value="searchQuery"
                    @input="searchQuery = ($event.target as HTMLInputElement).value"
                />
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 cursor-pointer"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    Create User
                </button>
            </div>

            <!-- User Cards -->
            <div class="grid gap-3">
                <article
                    v-for="user in filteredUsers"
                    :key="user.id"
                    class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-sm font-semibold">{{ user.name }}</p>
                            <span
                                v-if="user.is_admin"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-500/12 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-300"
                            >
                                <Shield class="size-3" />
                                Admin
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
                            >
                                User
                            </span>
                            <span
                                v-if="user.id === currentUserId"
                                class="inline-flex items-center rounded-full border border-border px-2 py-0.5 text-[11px] text-muted-foreground"
                            >
                                You
                            </span>
                        </div>
                        <p class="truncate text-xs text-muted-foreground">{{ user.email }}</p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-muted-foreground">
                            <span>Joined {{ formatDateTime(user.created_at, adminTimezone) }}</span>
                            <span v-for="item in user.owned_counts" :key="item.label">
                                {{ item.count }} {{ item.label }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium hover:bg-accent cursor-pointer"
                            @click="openEdit(user)"
                        >
                            <Pencil class="size-3.5" />
                            Edit
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium hover:bg-accent cursor-pointer"
                            @click="openReset(user)"
                        >
                            <KeyRound class="size-3.5" />
                            Reset Password
                        </button>
                        <button
                            type="button"
                            :disabled="user.id === currentUserId || isLastAdmin(user)"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-destructive/30 px-3 text-xs font-medium text-destructive hover:bg-destructive/10 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                            @click="deletingUser = user"
                        >
                            <Trash2 class="size-3.5" />
                            Delete
                        </button>
                    </div>
                </article>

                <div v-if="filteredUsers.length === 0" class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                    <Users class="mx-auto mb-2 size-6 opacity-50" />
                    No matching users found.
                </div>
            </div>

            <!-- Create User Modal -->
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">Create User Account</h2>
                        <button type="button" class="p-1 text-muted-foreground hover:text-foreground cursor-pointer" @click="showCreateModal = false">
                            <X class="size-4" />
                        </button>
                    </div>
                    <form class="space-y-3" @submit.prevent="submitCreate">
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Name</label>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                                :value="createForm.name"
                                @input="createForm.name = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="createForm.errors.name" class="text-xs text-destructive">{{ createForm.errors.name }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Email</label>
                            <input
                                type="email"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                                :value="createForm.email"
                                @input="createForm.email = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="createForm.errors.email" class="text-xs text-destructive">{{ createForm.errors.email }}</p>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-medium">Password</label>
                                <div class="flex items-center gap-2">
                                    <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline cursor-pointer" @click="fillCreatePassword">
                                        <RefreshCw class="size-3" />
                                        Generate
                                    </button>
                                    <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-foreground cursor-pointer" @click="copyPassword(createForm.password, 'create')">
                                        <Check v-if="copiedField === 'create'" class="size-3 text-emerald-500" />
                                        <Copy v-else class="size-3" />
                                        {{ copiedField === 'create' ? 'Copied' : 'Copy' }}
                                    </button>
                                </div>
                            </div>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 font-mono text-sm"
                                :value="createForm.password"
                                @input="createForm.password = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="createForm.errors.password" class="text-xs text-destructive">{{ createForm.errors.password }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Confirm Password</label>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 font-mono text-sm"
                                :value="createForm.password_confirmation"
                                @input="createForm.password_confirmation = ($event.target as HTMLInputElement).value"
                            />
                        </div>
                        <label class="flex items-center gap-2 pt-1 text-sm">
                            <input v-model="createForm.is_admin" type="checkbox" class="size-4 accent-primary" />
                            Administrator privileges
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="min-h-10 rounded-md border border-border px-4 text-sm cursor-pointer" @click="showCreateModal = false">
                                Cancel
                            </button>
                            <button type="submit" :disabled="createForm.processing" class="min-h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground cursor-pointer">
                                Create
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit User Modal -->
            <div v-if="editingUser" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">Edit Account</h2>
                        <button type="button" class="p-1 text-muted-foreground hover:text-foreground cursor-pointer" @click="editingUser = null">
                            <X class="size-4" />
                        </button>
                    </div>
                    <form class="space-y-3" @submit.prevent="submitEdit">
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Name</label>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                                :value="editForm.name"
                                @input="editForm.name = ($event.target as HTMLInputElement).value"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Email</label>
                            <input
                                type="email"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                                :value="editForm.email"
                                @input="editForm.email = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="editForm.errors.email" class="text-xs text-destructive">{{ editForm.errors.email }}</p>
                        </div>
                        <label class="flex items-center gap-2 pt-1 text-sm">
                            <input
                                v-model="editForm.is_admin"
                                type="checkbox"
                                :disabled="isLastAdmin(editingUser)"
                                class="size-4 accent-primary"
                            />
                            Administrator privileges
                        </label>
                        <p v-if="isLastAdmin(editingUser)" class="text-xs text-muted-foreground">
                            At least one administrator must remain.
                        </p>
                        <p v-if="editForm.errors.is_admin" class="text-xs text-destructive">{{ editForm.errors.is_admin }}</p>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="min-h-10 rounded-md border border-border px-4 text-sm cursor-pointer" @click="editingUser = null">
                                Cancel
                            </button>
                            <button type="submit" :disabled="editForm.processing" class="min-h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground cursor-pointer">
                                Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Reset Password Modal -->
            <div v-if="resetUser" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">Reset Password · {{ resetUser.name }}</h2>
                        <button type="button" class="p-1 text-muted-foreground hover:text-foreground cursor-pointer" @click="resetUser = null">
                            <X class="size-4" />
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">Active sessions for this account will be signed out immediately.</p>
                    <form class="space-y-3" @submit.prevent="submitReset">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-medium">New Password</label>
                                <div class="flex items-center gap-2">
                                    <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline cursor-pointer" @click="fillResetPassword">
                                        <RefreshCw class="size-3" />
                                        Generate
                                    </button>
                                    <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-foreground cursor-pointer" @click="copyPassword(resetForm.password, 'reset')">
                                        <Check v-if="copiedField === 'reset'" class="size-3 text-emerald-500" />
                                        <Copy v-else class="size-3" />
                                        {{ copiedField === 'reset' ? 'Copied' : 'Copy' }}
                                    </button>
                                </div>
                            </div>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 font-mono text-sm"
                                :value="resetForm.password"
                                @input="resetForm.password = ($event.target as HTMLInputElement).value"
                            />
                            <p v-if="resetForm.errors.password" class="text-xs text-destructive">{{ resetForm.errors.password }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-medium">Confirm Password</label>
                            <input
                                type="text"
                                required
                                class="flex h-11 w-full rounded-md border border-input bg-background px-3 font-mono text-sm"
                                :value="resetForm.password_confirmation"
                                @input="resetForm.password_confirmation = ($event.target as HTMLInputElement).value"
                            />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="min-h-10 rounded-md border border-border px-4 text-sm cursor-pointer" @click="resetUser = null">
                                Cancel
                            </button>
                            <button type="submit" :disabled="resetForm.processing" class="min-h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground cursor-pointer">
                                Reset & Revoke Sessions
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Delete Confirmation Modal -->
            <div v-if="deletingUser" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                    <h2 class="text-base font-semibold">Delete Account?</h2>
                    <p class="text-sm text-muted-foreground">
                        Are you sure you want to permanently delete <strong>{{ deletingUser.name }}</strong> ({{ deletingUser.email }})?
                    </p>
                    <div v-if="deletingUser.owned_counts.length > 0" class="rounded-lg bg-muted p-3 text-xs space-y-1">
                        <p class="font-medium">Associated records:</p>
                        <p v-for="c in deletingUser.owned_counts" :key="c.label">• {{ c.count }} {{ c.label }}</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="min-h-10 rounded-md border border-border px-4 text-sm cursor-pointer" @click="deletingUser = null">
                            Cancel
                        </button>
                        <button type="button" class="min-h-10 rounded-md bg-destructive px-4 text-sm font-medium text-destructive-foreground cursor-pointer" @click="confirmDelete">
                            Delete Account
                        </button>
                    </div>
                </div>
            </div>
        </AdminLayout>
    </AppLayout>
</template>
