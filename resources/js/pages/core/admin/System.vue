<script setup lang="ts">
import AdminLayout from '@core/layouts/AdminLayout.vue';
import AppLayout from '@core/layouts/AppLayout.vue';
import { formatDateTime } from '@core/lib/icons';
import { Head, router, usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, RotateCcw, Trash2 } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    diagnostics: {
        all_ok: boolean;
        checks: Array<{ name: string; ok: boolean; detail: string }>;
        workers: {
            queue_enabled: boolean;
            scheduler_enabled: boolean;
            pending_jobs: number;
            failed_jobs_count: number;
        };
    };
    failedJobs: Array<{
        id: number;
        uuid: string;
        queue: string;
        job: string;
        error: string;
        failed_at: string;
    }>;
}>();

const page = usePage<any>();
const adminTimezone = computed<string>(() => page.props.app?.adminTimezone ?? 'Pacific/Auckland');

function retryJob(id: number) {
    router.post(`/admin/system/failed-jobs/${id}/retry`, {}, { preserveScroll: true });
}

function retryAll() {
    router.post('/admin/system/failed-jobs/retry-all', {}, { preserveScroll: true });
}

function flushAll() {
    router.delete('/admin/system/failed-jobs', { preserveScroll: true });
}
</script>

<template>
    <Head title="Admin · System & Queue" />
    <AppLayout title="System Health">
        <AdminLayout>
            <!-- Health Checks -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-3">
                <h2 class="text-base font-semibold">Platform Health Checks</h2>
                <div class="divide-y divide-border rounded-lg border border-border">
                    <div
                        v-for="check in diagnostics.checks"
                        :key="check.name"
                        class="flex flex-col gap-1 p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-2">
                            <CheckCircle2 v-if="check.ok" class="size-4 shrink-0 text-emerald-500" />
                            <AlertCircle v-else class="size-4 shrink-0 text-destructive" />
                            <span class="text-sm font-medium">{{ check.name }}</span>
                        </div>
                        <code class="text-xs text-muted-foreground break-all">{{ check.detail }}</code>
                    </div>
                </div>
            </section>

            <!-- Workers Overview -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Queue Worker</p>
                    <p class="mt-1 text-lg font-semibold">{{ diagnostics.workers.queue_enabled ? 'Enabled' : 'Off' }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Scheduler</p>
                    <p class="mt-1 text-lg font-semibold">{{ diagnostics.workers.scheduler_enabled ? 'Enabled' : 'Off' }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Pending Jobs</p>
                    <p class="mt-1 text-lg font-semibold">{{ diagnostics.workers.pending_jobs }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Failed Jobs</p>
                    <p class="mt-1 text-lg font-semibold">{{ diagnostics.workers.failed_jobs_count }}</p>
                </div>
            </div>

            <!-- Failed Jobs -->
            <section class="rounded-xl border border-border bg-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">Failed Queue Jobs</h2>
                    <div v-if="failedJobs.length > 0" class="flex gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border px-3 text-xs font-medium hover:bg-accent cursor-pointer"
                            @click="retryAll"
                        >
                            <RotateCcw class="size-3.5" />
                            Retry All
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-destructive/30 px-3 text-xs font-medium text-destructive hover:bg-destructive/10 cursor-pointer"
                            @click="flushAll"
                        >
                            <Trash2 class="size-3.5" />
                            Clear All
                        </button>
                    </div>
                </div>

                <div v-if="failedJobs.length === 0" class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
                    No failed jobs. Queue is healthy.
                </div>

                <div v-else class="divide-y divide-border rounded-lg border border-border">
                    <div v-for="job in failedJobs" :key="job.uuid" class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-sm font-medium">{{ job.job }} <span class="text-xs text-muted-foreground">({{ job.queue }})</span></p>
                            <p class="truncate font-mono text-xs text-destructive">{{ job.error }}</p>
                            <p class="text-[11px] text-muted-foreground">{{ formatDateTime(job.failed_at, adminTimezone) }}</p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border px-3 text-xs font-medium hover:bg-accent cursor-pointer"
                            @click="retryJob(job.id)"
                        >
                            <RotateCcw class="size-3.5" />
                            Retry
                        </button>
                    </div>
                </div>
            </section>
        </AdminLayout>
    </AppLayout>
</template>
