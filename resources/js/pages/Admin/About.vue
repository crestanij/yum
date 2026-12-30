<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AiStatus } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ChefHat } from '@lucide/vue';

defineProps<{
    system: {
        app_name: string;
        version: string;
        build_sha: string;
        build_date: string;
        php_version: string;
        laravel_version: string;
        auth_mode: string;
        cloudflare_access_enabled: boolean;
        ai_status: AiStatus;
    };
    stats: {
        users: number;
        recipes: number;
        categories: number;
        sources: number;
        photos: number;
        logs: number;
    };
}>();
</script>

<template>
    <Head title="Admin · About" />
    <AppLayout title="Admin">
        <AdminLayout>
        <div class="space-y-6">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-600 text-white shadow-xs">
                    <ChefHat class="h-6 w-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ system.app_name }} v{{ system.version }}</h1>
                    <p class="text-sm text-muted-foreground">{{ system.auth_mode }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <Card v-for="(val, label) in stats" :key="label" class="p-4">
                    <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ label }}</div>
                    <div class="mt-1 text-2xl font-bold">{{ val }}</div>
                </Card>
            </div>

            <Card class="divide-y divide-border p-0">
                <div class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Application Version</span>
                    <span class="font-mono font-medium">v{{ system.version }}</span>
                </div>
                <div v-if="system.build_sha" class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Build Commit</span>
                    <span class="font-mono text-xs">{{ system.build_sha.slice(0, 10) }}</span>
                </div>
                <div v-if="system.build_date" class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Build Date</span>
                    <span class="text-xs">{{ system.build_date }}</span>
                </div>
                <div class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Runtime</span>
                    <span class="font-mono text-xs">PHP {{ system.php_version }} · Laravel {{ system.laravel_version }}</span>
                </div>
                <div class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Cloudflare Access SSO</span>
                    <Badge :variant="system.cloudflare_access_enabled ? 'default' : 'secondary'">
                        {{ system.cloudflare_access_enabled ? 'Enabled' : 'Disabled' }}
                    </Badge>
                </div>
                <div class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-muted-foreground">Photo-to-Recipe Vision</span>
                    <Badge :variant="system.ai_status.configured ? 'default' : 'secondary'">
                        {{ system.ai_status.configured ? `${system.ai_status.label} (${system.ai_status.model})` : 'Manual Fallback' }}
                    </Badge>
                </div>
            </Card>
        </div>
        </AdminLayout>
    </AppLayout>
</template>
