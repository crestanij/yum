<script setup lang="ts">
import AdminLayout from '@core/layouts/AdminLayout.vue';
import AppLayout from '@core/layouts/AppLayout.vue';
import { formatDateTime } from '@core/lib/icons';
import { Head } from '@inertiajs/vue3';

defineProps<{
    about: {
        app_name: string;
        app_slug: string;
        app_version: string;
        chassis_version: string;
        build_sha: string;
        build_date: string;
        environment: string;
        admin_timezone: string;
        registration_mode: string;
        cf_access_enabled: boolean;
        healthcheck_path: string;
        php_version: string;
        laravel_version: string;
        sqlite_version: string;
        table_counts: Record<string, number>;
    };
}>();
</script>

<template>
    <Head title="Admin · About" />
    <AppLayout title="About">
        <AdminLayout>
            <div class="grid gap-4 md:grid-cols-2">
                <section class="rounded-xl border border-border bg-card p-5 space-y-3">
                    <h2 class="text-base font-semibold">Release & Chassis</h2>
                    <dl class="divide-y divide-border text-sm">
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Application</dt>
                            <dd class="font-medium">{{ about.app_name }} ({{ about.app_slug }})</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">App Version</dt>
                            <dd class="font-mono font-semibold">v{{ about.app_version }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Chassis</dt>
                            <dd class="font-mono font-semibold">v{{ about.chassis_version }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Build SHA</dt>
                            <dd class="font-mono text-xs">{{ about.build_sha ? about.build_sha.slice(0, 12) : 'local' }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Build Date</dt>
                            <dd class="text-xs">{{ about.build_date ? formatDateTime(about.build_date, about.admin_timezone) : '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-xl border border-border bg-card p-5 space-y-3">
                    <h2 class="text-base font-semibold">Runtime & Auth</h2>
                    <dl class="divide-y divide-border text-sm">
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Environment</dt>
                            <dd class="capitalize">{{ about.environment }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">PHP</dt>
                            <dd class="font-mono text-xs">{{ about.php_version }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Laravel</dt>
                            <dd class="font-mono text-xs">{{ about.laravel_version }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">SQLite</dt>
                            <dd class="font-mono text-xs">{{ about.sqlite_version }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Admin Timezone</dt>
                            <dd class="font-mono text-xs">{{ about.admin_timezone }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Auth Mode</dt>
                            <dd class="capitalize">{{ about.registration_mode.replace('_', '-') }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Cloudflare Access</dt>
                            <dd>{{ about.cf_access_enabled ? 'Enabled' : 'Disabled' }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-muted-foreground">Healthcheck</dt>
                            <dd class="font-mono text-xs">{{ about.healthcheck_path }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </AdminLayout>
    </AppLayout>
</template>
