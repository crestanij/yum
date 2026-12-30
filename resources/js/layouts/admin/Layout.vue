<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Info, KeyRound, ShieldCheck, Sparkles, Users } from '@lucide/vue';
import * as adminRoutes from '@routes/admin';
import * as adminLoginLogRoutes from '@routes/admin/login-logs';
import * as adminSettingRoutes from '@routes/admin/settings';
import * as adminUserRoutes from '@routes/admin/users';
import { computed } from 'vue';

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);

const adminSections = [
    {
        title: 'Users',
        href: adminUserRoutes.index.url(),
        icon: Users,
    },
    {
        title: 'AI Vision',
        href: adminSettingRoutes.edit.url(),
        icon: Sparkles,
    },
    {
        title: 'Login Logs',
        href: adminLoginLogRoutes.index.url(),
        icon: KeyRound,
    },
    {
        title: 'About',
        href: adminRoutes.about.url(),
        icon: Info,
    },
];

function isSectionActive(href: string): boolean {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5">
        <div class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5">
                <div class="flex size-9 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-400">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold leading-tight">Admin Area</p>
                    <p class="text-xs text-muted-foreground">Family accounts, AI Vision settings, login logs, and release info</p>
                </div>
            </div>

            <nav aria-label="Admin sections" class="flex flex-wrap items-center gap-1.5">
                <Link
                    v-for="item in adminSections"
                    :key="item.href"
                    :href="item.href"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        isSectionActive(item.href)
                            ? 'border-amber-500/40 bg-amber-500/12 text-amber-700 dark:text-amber-300'
                            : 'border-transparent text-muted-foreground hover:border-border hover:bg-muted/60 hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
        </div>

        <slot />
    </div>
</template>
