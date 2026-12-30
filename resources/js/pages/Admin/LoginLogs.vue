<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

interface AttemptRow {
    id: number;
    email: string;
    user_name: string | null;
    status: string;
    auth_method: string;
    failure_reason: string | null;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string;
}

defineProps<{
    attempts: AttemptRow[];
}>();

function formatDate(iso: string): string {
    try {
        return new Date(iso).toLocaleString();
    } catch {
        return iso;
    }
}
</script>

<template>
    <Head title="Admin · Login Logs" />
    <AppLayout title="Admin">
        <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Login Audit Logs</h1>
                <p class="text-sm text-muted-foreground">
                    Recent password and Cloudflare Access sign-in attempts (capturing CF-Connecting-IP when behind Cloudflare).
                </p>
            </div>

            <Card class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">When</th>
                                <th class="px-4 py-3 font-medium">Email</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Method</th>
                                <th class="px-4 py-3 font-medium">IP</th>
                                <th class="px-4 py-3 font-medium">Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="!attempts.length">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No login attempts recorded yet.</td>
                            </tr>
                            <tr v-for="a in attempts" :key="a.id">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-muted-foreground">{{ formatDate(a.created_at) }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ a.email }}</div>
                                    <div v-if="a.user_name" class="text-xs text-muted-foreground">{{ a.user_name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge :variant="a.status === 'success' ? 'default' : 'destructive'">
                                        {{ a.status }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">{{ a.auth_method }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ a.ip_address || '-' }}</td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">{{ a.failure_reason || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>
        </AdminLayout>
    </AppLayout>
</template>
