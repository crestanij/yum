<script setup lang="ts">
import AdminLayout from '@core/layouts/AdminLayout.vue';
import AppLayout from '@core/layouts/AppLayout.vue';
import { formatDateTime } from '@core/lib/icons';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    logs: {
        data: Array<{
            id: number;
            email: string;
            status: string;
            auth_method: string;
            failure_reason: string | null;
            ip_address: string | null;
            created_at: string;
        }>;
    };
    filters: {
        status: string;
        search: string;
    };
    stats: {
        total: number;
        success_30d: number;
        failed_30d: number;
        unique_ips_30d: number;
    };
}>();

const page = usePage<any>();
const adminTimezone = computed<string>(() => page.props.app?.adminTimezone ?? 'Pacific/Auckland');
const statusFilter = ref(props.filters.status);
const search = ref(props.filters.search);

function applyFilters(nextStatus = statusFilter.value) {
    statusFilter.value = nextStatus;
    router.get(
        '/admin/login-logs',
        { status: statusFilter.value || undefined, search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function clearLogs() {
    if (!window.confirm('Clear all login audit logs?')) return;
    router.delete('/admin/login-logs', { preserveScroll: true });
}
</script>

<template>
    <Head title="Admin · Login Logs" />
    <AppLayout title="Login Logs">
        <AdminLayout>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Total Logged</p>
                    <p class="mt-1 text-2xl font-semibold">{{ stats.total }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Success (30d)</p>
                    <p class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ stats.success_30d }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Failed / Throttled (30d)</p>
                    <p class="mt-1 text-2xl font-semibold text-destructive">{{ stats.failed_30d }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Unique IPs (30d)</p>
                    <p class="mt-1 text-2xl font-semibold">{{ stats.unique_ips_30d }}</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="s in ['', 'success', 'failed', 'throttled']"
                        :key="s || 'all'"
                        type="button"
                        class="min-h-10 rounded-md border px-3 text-xs font-medium capitalize cursor-pointer"
                        :class="statusFilter === s ? 'border-primary bg-primary/10 text-foreground' : 'border-border text-muted-foreground'"
                        @click="applyFilters(s)"
                    >
                        {{ s || 'All' }}
                    </button>
                    <input
                        type="search"
                        placeholder="Email or IP..."
                        class="h-10 rounded-md border border-input bg-background px-3 text-xs"
                        :value="search"
                        @input="search = ($event.target as HTMLInputElement).value"
                        @keydown.enter="applyFilters()"
                    />
                </div>
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md border border-destructive/30 px-3 text-xs font-medium text-destructive hover:bg-destructive/10 cursor-pointer"
                    @click="clearLogs"
                >
                    <Trash2 class="size-3.5" />
                    Clear Logs
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-border bg-card">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted/50 text-muted-foreground">
                        <tr>
                            <th class="px-3 py-2.5 font-medium">Time ({{ adminTimezone }})</th>
                            <th class="px-3 py-2.5 font-medium">Email</th>
                            <th class="px-3 py-2.5 font-medium">Status</th>
                            <th class="px-3 py-2.5 font-medium">Method</th>
                            <th class="px-3 py-2.5 font-medium">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="whitespace-nowrap px-3 py-2.5 text-muted-foreground">{{ formatDateTime(log.created_at, adminTimezone) }}</td>
                            <td class="px-3 py-2.5 font-medium">{{ log.email }}</td>
                            <td class="px-3 py-2.5">
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px] font-medium capitalize"
                                    :class="
                                        log.status === 'success'
                                            ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-destructive/12 text-destructive'
                                    "
                                >
                                    {{ log.status }}
                                </span>
                                <span v-if="log.failure_reason" class="ml-1 text-[11px] text-muted-foreground">
                                    ({{ log.failure_reason }})
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-muted-foreground">{{ log.auth_method }}</td>
                            <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ log.ip_address || '—' }}</td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="5" class="px-3 py-8 text-center text-muted-foreground">No login events recorded.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AdminLayout>
    </AppLayout>
</template>
