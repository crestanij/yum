<script setup lang="ts">
import { accentClasses, resolveCoreIcon } from '@core/lib/icons';
import { Link, usePage } from '@inertiajs/vue3';
import { Activity, HardDrive, Info, KeyRound, ShieldCheck, Users } from '@lucide/vue';
import { computed } from 'vue';

interface AdminTabConfig {
    title: string;
    href: string;
    icon?: string;
}

const page = usePage<any>();
const currentPath = computed(() => (page.url || '/').split('?')[0]);
const accent = computed(() => accentClasses(page.props.app?.accent));

const customTabs = computed<AdminTabConfig[]>(() => page.props.manifest?.admin_tabs ?? []);

const adminSections = computed(() => [
    { title: 'Users', href: '/admin/users', icon: Users },
    ...customTabs.value.map((tab) => ({
        title: tab.title,
        href: tab.href,
        icon: resolveCoreIcon(tab.icon),
    })),
    { title: 'Backups', href: '/admin/backups', icon: HardDrive },
    { title: 'System', href: '/admin/system', icon: Activity },
    { title: 'Login Logs', href: '/admin/login-logs', icon: KeyRound },
    { title: 'About', href: '/admin/about', icon: Info },
]);

function isSectionActive(href: string): boolean {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}
</script>

<template>
    <div class="flex min-w-0 flex-col gap-5">
        <div class="flex flex-col gap-3 border-b border-border/70 pb-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2.5">
                <div :class="['flex size-9 shrink-0 items-center justify-center rounded-lg border', accent.activeTab]">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold leading-tight">Admin Area</p>
                    <p class="text-xs text-muted-foreground">
                        Users, backups & restore, system health, login logs, and release info
                    </p>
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
                            ? accent.activeTab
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
