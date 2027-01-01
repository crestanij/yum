<script setup lang="ts">
import AdminLayout from '@core/layouts/AdminLayout.vue';
import AppLayout from '@core/layouts/AppLayout.vue';
import { formatBytes, formatDateTime } from '@core/lib/icons';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Archive, Database, Download, FileJson, HardDrive, Plus, Upload } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    backups: Array<{
        filename: string;
        size_bytes: number;
        created_at: string;
        kind: string;
    }>;
    backupDir: string;
    appSlug: string;
    storage: {
        db_path: string;
        db_size_bytes: number;
        wal_size_bytes: number;
        uploads_size_bytes: number;
        backup_dir: string;
        disk_free_bytes: number | null;
        disk_total_bytes: number | null;
    };
    exporters: Array<{
        key: string;
        label: string;
        description: string;
    }>;
    tableCounts: Record<string, number>;
}>();

const page = usePage<any>();
const adminTimezone = computed<string>(() => page.props.app?.adminTimezone ?? 'Pacific/Auckland');

const restoreForm = useForm({
    backup_file: null as File | null,
    password: '',
});

function createSnapshot() {
    router.post('/admin/backups', {}, { preserveScroll: true });
}

function onFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    restoreForm.backup_file = input.files?.[0] ?? null;
}

function submitRestore() {
    restoreForm.post('/admin/backups/restore', {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            restoreForm.password = '';
        },
    });
}
</script>

<template>
    <Head title="Admin · Data & Backups" />
    <AppLayout title="Data & Backups">
        <AdminLayout>
            <!-- Storage KPIs -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">SQLite Database</p>
                    <p class="mt-1 text-xl font-semibold">{{ formatBytes(storage.db_size_bytes) }}</p>
                    <p class="text-[11px] text-muted-foreground">WAL: {{ formatBytes(storage.wal_size_bytes) }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Uploaded Storage</p>
                    <p class="mt-1 text-xl font-semibold">{{ formatBytes(storage.uploads_size_bytes) }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Saved Snapshots</p>
                    <p class="mt-1 text-xl font-semibold">{{ backups.length }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Disk Free</p>
                    <p class="mt-1 text-xl font-semibold">
                        {{ storage.disk_free_bytes !== null ? formatBytes(storage.disk_free_bytes) : '—' }}
                    </p>
                </div>
            </div>

            <!-- Export & Snapshot Actions -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-4">
                <div>
                    <h2 class="text-base font-semibold">Create & Export Backups</h2>
                    <p class="text-xs text-muted-foreground">
                        Uses atomic SQLite <code class="font-mono">VACUUM INTO</code> snapshots safe to run while users are online.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 cursor-pointer"
                        @click="createSnapshot"
                    >
                        <Plus class="size-4" />
                        Create Snapshot Now
                    </button>
                    <a
                        href="/admin/backups/download-fresh"
                        class="inline-flex min-h-11 items-center gap-2 rounded-md border border-border bg-background px-4 text-sm font-medium hover:bg-accent"
                    >
                        <Archive class="size-4" />
                        Download Full Backup (.zip)
                    </a>
                    <a
                        href="/admin/backups/export-json"
                        class="inline-flex min-h-11 items-center gap-2 rounded-md border border-border bg-background px-4 text-sm font-medium hover:bg-accent"
                    >
                        <FileJson class="size-4" />
                        Export All Data (.json)
                    </a>
                    <a
                        v-for="exp in exporters"
                        :key="exp.key"
                        :href="`/admin/backups/export/${exp.key}`"
                        :title="exp.description"
                        class="inline-flex min-h-11 items-center gap-2 rounded-md border border-border bg-background px-4 text-sm font-medium hover:bg-accent"
                    >
                        <Download class="size-4" />
                        {{ exp.label }}
                    </a>
                </div>
            </section>

            <!-- Restore from Backup Upload -->
            <section class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <AlertTriangle class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div>
                        <h2 class="text-base font-semibold">Restore Instance from Backup (.zip)</h2>
                        <p class="text-xs text-muted-foreground">
                            Verifies <code class="font-mono">app_slug={{ appSlug }}</code> and runs <code class="font-mono">PRAGMA integrity_check</code>
                            before touching live data. A pre-restore safety snapshot is saved automatically first.
                        </p>
                    </div>
                </div>

                <form class="grid gap-3 md:grid-cols-3 md:items-end" @submit.prevent="submitRestore">
                    <div class="space-y-1.5">
                        <label for="backup-file" class="block text-xs font-medium">Backup Archive (.zip)</label>
                        <input
                            id="backup-file"
                            type="file"
                            accept=".zip,application/zip"
                            required
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-xs file:mr-2 file:rounded file:border-0 file:bg-muted file:px-2 file:py-1 file:text-xs"
                            @change="onFileChange"
                        />
                        <p v-if="restoreForm.errors.backup_file" class="text-xs text-destructive">{{ restoreForm.errors.backup_file }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="restore-password" class="block text-xs font-medium">Confirm Admin Password</label>
                        <input
                            id="restore-password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                            :value="restoreForm.password"
                            @input="restoreForm.password = ($event.target as HTMLInputElement).value"
                        />
                        <p v-if="restoreForm.errors.password" class="text-xs text-destructive">{{ restoreForm.errors.password }}</p>
                    </div>
                    <button
                        type="submit"
                        :disabled="restoreForm.processing || !restoreForm.backup_file"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-amber-600 px-4 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50 cursor-pointer"
                    >
                        <Upload class="size-4" />
                        {{ restoreForm.processing ? 'Restoring...' : 'Verify & Restore' }}
                    </button>
                </form>
            </section>

            <!-- Snapshot History -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">Saved Snapshots</h2>
                    <code class="text-[11px] text-muted-foreground">{{ backupDir }}</code>
                </div>

                <div v-if="backups.length === 0" class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
                    <HardDrive class="mx-auto mb-2 size-5 opacity-50" />
                    No snapshots created yet.
                </div>

                <div v-else class="divide-y divide-border rounded-lg border border-border">
                    <div
                        v-for="item in backups"
                        :key="item.filename"
                        class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-mono text-xs font-medium">{{ item.filename }}</p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ formatDateTime(item.created_at, adminTimezone) }} · {{ formatBytes(item.size_bytes) }} · {{ item.kind }}
                            </p>
                        </div>
                        <a
                            :href="`/admin/backups/download/${encodeURIComponent(item.filename)}`"
                            class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md border border-border px-3 text-xs font-medium hover:bg-accent"
                        >
                            <Download class="size-3.5" />
                            Download
                        </a>
                    </div>
                </div>
            </section>

            <!-- Database Table Row Counts -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-3">
                <div class="flex items-center gap-2">
                    <Database class="size-4 text-muted-foreground" />
                    <h2 class="text-base font-semibold">Table Row Counts</h2>
                </div>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="(count, table) in tableCounts" :key="table" class="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2 text-xs">
                        <span class="truncate font-mono text-muted-foreground">{{ table }}</span>
                        <span class="font-semibold">{{ count }}</span>
                    </div>
                </div>
            </section>
        </AdminLayout>
    </AppLayout>
</template>
