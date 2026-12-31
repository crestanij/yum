<script setup lang="ts">
import { useAppearance } from '@core/composables/useAppearance';
import { accentClasses, resolveCoreIcon } from '@core/lib/icons';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, LogOut, Menu, Moon, Settings, ShieldCheck, Sun, X } from '@lucide/vue';
import { computed, ref } from 'vue';

export interface BreadcrumbItem {
    title: string;
    href?: string;
}

interface NavItemConfig {
    label: string;
    href: string;
    icon?: string;
}

defineProps<{
    title?: string;
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage<any>();
const { toggleDark } = useAppearance();
const mobileMenuOpen = ref(false);

const appMeta = computed(() => page.props.app ?? { name: 'App', tagline: '', accent: 'emerald', icon: 'Gauge' });
const user = computed(() => page.props.auth?.user ?? null);
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);
const flashStatus = computed(() => page.props.flash?.status ?? null);

const accent = computed(() => accentClasses(appMeta.value.accent));
const brandIcon = computed(() => resolveCoreIcon(appMeta.value.icon));

const sidebarNav = computed<NavItemConfig[]>(() => page.props.manifest?.navigation?.sidebar ?? []);
const mobileNav = computed<NavItemConfig[]>(() => (page.props.manifest?.navigation?.mobile ?? []).slice(0, 5));

const mobileGridClass = computed(() => {
    const count = Math.max(1, mobileNav.value.length);
    if (count === 1) return 'grid-cols-1';
    if (count === 2) return 'grid-cols-2';
    if (count === 3) return 'grid-cols-3';
    if (count === 4) return 'grid-cols-4';
    return 'grid-cols-5';
});

const currentPath = computed(() => {
    const url = page.url || '/';
    return url.split('?')[0];
});

function isActive(href: string): boolean {
    if (href === '/') return currentPath.value === '/';
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}

function handleLogout() {
    mobileMenuOpen.value = false;
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-dvh bg-background text-foreground md:flex">
        <!-- Desktop Sidebar -->
        <aside
            class="no-print hidden md:sticky md:top-0 md:z-20 md:flex md:h-dvh md:w-64 md:shrink-0 md:flex-col md:border-r md:border-sidebar-border md:bg-sidebar md:text-sidebar-foreground"
        >
            <Link href="/" class="flex h-14 items-center gap-2.5 border-b border-sidebar-border px-4">
                <div :class="['flex size-8 shrink-0 items-center justify-center rounded-lg', accent.badgeBg]">
                    <component :is="brandIcon" class="size-4" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold leading-tight">{{ appMeta.name }}</p>
                    <p v-if="appMeta.tagline" class="truncate text-[11px] text-muted-foreground">
                        {{ appMeta.tagline }}
                    </p>
                </div>
            </Link>

            <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                <Link
                    v-for="item in sidebarNav"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex min-h-10 items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors',
                        isActive(item.href)
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-foreground',
                    ]"
                >
                    <component :is="resolveCoreIcon(item.icon)" class="size-4 shrink-0" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>

                <div v-if="user?.is_admin" class="pt-4">
                    <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                        Admin
                    </p>
                    <Link
                        href="/admin"
                        :class="[
                            'flex min-h-10 items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin')
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-foreground',
                        ]"
                    >
                        <ShieldCheck class="size-4 shrink-0" />
                        <span class="truncate">Admin</span>
                    </Link>
                </div>
            </nav>

            <div class="border-t border-sidebar-border p-3 space-y-1">
                <div class="mb-2 flex items-center justify-between gap-2 px-1">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium">{{ user?.name }}</p>
                        <p class="truncate text-[11px] text-muted-foreground">{{ user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-sidebar-accent hover:text-foreground cursor-pointer"
                        title="Toggle Dark / Light mode"
                        @click="toggleDark"
                    >
                        <Sun class="hidden size-4 dark:block" />
                        <Moon class="size-4 dark:hidden" />
                    </button>
                </div>
                <Link
                    href="/settings/profile"
                    :class="[
                        'flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-xs font-medium transition-colors',
                        isActive('/settings')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground',
                    ]"
                >
                    <Settings class="size-3.5" />
                    Settings
                </Link>
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-xs font-medium text-muted-foreground hover:bg-sidebar-accent hover:text-foreground cursor-pointer"
                    @click="handleLogout"
                >
                    <LogOut class="size-3.5" />
                    Sign out
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Mobile Sticky Header -->
            <header
                class="no-print sticky top-0 z-20 flex h-14 items-center justify-between border-b border-border bg-background px-4 md:hidden"
            >
                <Link href="/" class="flex items-center gap-2">
                    <div :class="['flex size-8 items-center justify-center rounded-lg', accent.badgeBg]">
                        <component :is="brandIcon" class="size-4" />
                    </div>
                    <span class="text-sm font-semibold">{{ appMeta.name }}</span>
                </Link>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                        aria-label="Toggle theme"
                        @click="toggleDark"
                    >
                        <Sun class="hidden size-5 dark:block" />
                        <Moon class="size-5 dark:hidden" />
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                        aria-label="Open menu"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="size-5" />
                        <Menu v-else class="size-5" />
                    </button>
                </div>
            </header>

            <!-- Mobile Slide-Down Drawer -->
            <div v-if="mobileMenuOpen" class="no-print border-b border-border bg-card px-4 py-3 space-y-2 md:hidden">
                <div class="flex items-center justify-between pb-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ user?.name }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border px-3 text-xs font-medium"
                        @click="handleLogout"
                    >
                        <LogOut class="size-3.5" />
                        Sign out
                    </button>
                </div>
                <div class="grid gap-2 border-t border-border pt-3">
                    <Link
                        href="/settings/profile"
                        :class="[
                            'flex min-h-11 items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/settings') ? accent.activeTab : 'border-border bg-background text-foreground',
                        ]"
                        @click="mobileMenuOpen = false"
                    >
                        <Settings class="size-4" />
                        <span>Settings</span>
                    </Link>
                    <Link
                        v-if="user?.is_admin"
                        href="/admin"
                        :class="[
                            'flex min-h-11 items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin') ? accent.activeTab : 'border-border bg-background text-foreground',
                        ]"
                        @click="mobileMenuOpen = false"
                    >
                        <ShieldCheck class="size-4" />
                        <span>Admin Area</span>
                    </Link>
                </div>
            </div>

            <!-- Page Content -->
            <main class="min-w-0 flex-1 px-4 py-5 pb-24 md:px-8 md:py-6 md:pb-8">
                <div class="mx-auto w-full max-w-6xl min-w-0 space-y-5">
                    <nav
                        v-if="breadcrumbs && breadcrumbs.length > 0"
                        aria-label="Breadcrumb"
                        class="no-print flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
                    >
                        <template v-for="(crumb, idx) in breadcrumbs" :key="`${crumb.title}-${idx}`">
                            <ChevronRight v-if="idx > 0" class="size-3.5 opacity-60" />
                            <Link
                                v-if="crumb.href && idx < breadcrumbs.length - 1"
                                :href="crumb.href"
                                class="hover:text-foreground transition-colors"
                            >
                                {{ crumb.title }}
                            </Link>
                            <span v-else class="font-medium text-foreground">{{ crumb.title }}</span>
                        </template>
                    </nav>

                    <div
                        v-if="flashSuccess"
                        class="no-print rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300"
                    >
                        {{ flashSuccess }}
                    </div>
                    <div
                        v-if="flashError"
                        class="no-print rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                    >
                        {{ flashError }}
                    </div>
                    <div
                        v-if="flashStatus"
                        class="no-print rounded-lg border border-border bg-muted px-4 py-3 text-sm text-foreground"
                    >
                        {{ flashStatus }}
                    </div>

                    <slot />
                </div>
            </main>
        </div>

        <!-- Android / Mobile Fixed Solid Bottom Navigation Bar -->
        <nav
            v-if="mobileNav.length > 0"
            class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            <div :class="['grid', mobileGridClass]">
                <Link
                    v-for="item in mobileNav"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-1.5 text-[11px] font-medium transition-colors',
                        isActive(item.href) ? accent.mobileActive : 'text-muted-foreground',
                    ]"
                >
                    <component :is="resolveCoreIcon(item.icon)" class="size-5" />
                    <span class="truncate max-w-full">{{ item.label }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
