<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import type { SharedPageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Camera,
    ChefHat,
    FolderKanban,
    Info,
    LogOut,
    Menu,
    Moon,
    PanelLeftClose,
    PanelLeftOpen,
    PlusCircle,
    ScrollText,
    Settings,
    Sparkles,
    Sun,
    User,
    Users,
    UsersRound,
    X,
} from '@lucide/vue';
import * as rootRoutes from '@routes';
import * as adminRoutes from '@routes/admin';
import * as adminLoginLogRoutes from '@routes/admin/login-logs';
import * as adminSettingRoutes from '@routes/admin/settings';
import * as adminUserRoutes from '@routes/admin/users';
import * as categoryRoutes from '@routes/categories';
import * as importRoutes from '@routes/import';
import * as profileRoutes from '@routes/profile';
import * as recipeRoutes from '@routes/recipes';
import * as sourceRoutes from '@routes/sources';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    title?: string;
}>();

const page = usePage<SharedPageProps>();
const { cycleAppearance } = useAppearance();

const collapsed = ref(false);
const mobileMenuOpen = ref(false);
const dismissedFlash = ref<string | null>(null);

const user = computed(() => page.props.auth.user);
const appName = computed(() => page.props.app?.name || 'Yum');
const currentUrl = computed(() => page.url);

const flashMessage = computed(() => {
    const f = page.props.flash;
    const msg = f?.success || f?.error || f?.status || null;
    if (!msg || msg === dismissedFlash.value) return null;
    return {
        text: msg,
        type: f?.error ? 'error' : f?.success ? 'success' : 'info',
    };
});

watch(
    () => [page.props.flash?.success, page.props.flash?.error, page.props.flash?.status],
    () => {
        dismissedFlash.value = null;
    },
);

function isActive(prefix: string, exact = false): boolean {
    const path = currentUrl.value.split('?')[0];
    if (exact) return path === prefix;
    return path === prefix || path.startsWith(prefix + '/');
}

function closeMobileMenu() {
    mobileMenuOpen.value = false;
}

function handleLogout() {
    closeMobileMenu();
    router.post(rootRoutes.logout.url());
}
</script>

<template>
    <div class="flex min-h-dvh bg-background text-foreground">
        <!-- Desktop Collapsible Sidebar -->
        <aside
            :class="[
                'no-print fixed inset-y-0 left-0 z-20 hidden flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-[width] duration-200 md:flex',
                collapsed ? 'w-[var(--sidebar-width-icon)]' : 'w-[var(--sidebar-width)]',
            ]"
        >
            <div class="flex h-14 items-center justify-between border-b border-sidebar-border px-3">
                <Link
                    :href="recipeRoutes.index.url()"
                    class="flex items-center gap-2.5 overflow-hidden rounded-md px-1 py-1 font-semibold tracking-tight"
                >
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white shadow-xs">
                        <ChefHat class="h-4.5 w-4.5" />
                    </span>
                    <span v-if="!collapsed" class="truncate text-lg font-bold tracking-tight">{{ appName }}</span>
                </Link>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                    :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                    @click="collapsed = !collapsed"
                >
                    <PanelLeftOpen v-if="collapsed" class="h-4 w-4" />
                    <PanelLeftClose v-else class="h-4 w-4" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-3">
                <Link
                    :href="recipeRoutes.index.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/', true) || isActive('/recipes') && !isActive('/recipes/create')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <BookOpen class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">Cookbook</span>
                </Link>

                <Link
                    :href="importRoutes.index.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/import')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <Camera class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                    <span v-if="!collapsed" class="truncate">Import Photo / URL</span>
                </Link>

                <Link
                    :href="recipeRoutes.create.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/recipes/create', true)
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <PlusCircle class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">New Recipe</span>
                </Link>

                <Link
                    :href="sourceRoutes.index.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/sources')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <UsersRound class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">People & Sources</span>
                </Link>

                <Link
                    :href="categoryRoutes.index.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/categories')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <FolderKanban class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">Categories & Tags</span>
                </Link>

                <template v-if="user?.is_admin">
                    <div v-if="!collapsed" class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                        Admin
                    </div>
                    <div v-else class="my-3 border-t border-sidebar-border" />

                    <Link
                        :href="adminUserRoutes.index.url()"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin/users')
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                        ]"
                    >
                        <Users class="h-4 w-4 shrink-0" />
                        <span v-if="!collapsed" class="truncate">Family & Users</span>
                    </Link>

                    <Link
                        :href="adminSettingRoutes.edit.url()"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin/settings')
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                        ]"
                    >
                        <Sparkles class="h-4 w-4 shrink-0" />
                        <span v-if="!collapsed" class="truncate">AI Vision Settings</span>
                    </Link>

                    <Link
                        :href="adminLoginLogRoutes.index.url()"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin/login-logs')
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                        ]"
                    >
                        <ScrollText class="h-4 w-4 shrink-0" />
                        <span v-if="!collapsed" class="truncate">Login Logs</span>
                    </Link>

                    <Link
                        :href="adminRoutes.about.url()"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive('/admin/about')
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                        ]"
                    >
                        <Info class="h-4 w-4 shrink-0" />
                        <span v-if="!collapsed" class="truncate">About Yum</span>
                    </Link>
                </template>
            </nav>

            <div class="border-t border-sidebar-border p-2 space-y-1">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground"
                    @click="cycleAppearance"
                >
                    <Sun class="h-4 w-4 shrink-0 hidden dark:block" />
                    <Moon class="h-4 w-4 shrink-0 block dark:hidden" />
                    <span v-if="!collapsed" class="truncate">Toggle Theme</span>
                </button>

                <Link
                    :href="profileRoutes.edit.url()"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive('/settings/profile')
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ]"
                >
                    <User class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">{{ user?.name ?? 'Account' }}</span>
                </Link>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed" class="truncate">Sign Out</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace Pane -->
        <div
            :class="[
                'flex min-w-0 flex-1 flex-col transition-[padding] duration-200',
                collapsed ? 'md:pl-[var(--sidebar-width-icon)]' : 'md:pl-[var(--sidebar-width)]',
            ]"
        >
            <!-- Mobile Top Header (solid bg-background, no backdrop-blur for smooth Android scroll) -->
            <header class="no-print sticky top-0 z-20 flex h-14 items-center justify-between border-b border-border bg-background px-4 md:hidden">
                <Link :href="recipeRoutes.index.url()" class="flex items-center gap-2 font-bold">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-600 text-white">
                        <ChefHat class="h-4 w-4" />
                    </span>
                    <span class="text-lg tracking-tight">{{ appName }}</span>
                </Link>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent"
                        aria-label="Toggle theme"
                        @click="cycleAppearance"
                    >
                        <Sun class="h-5 w-5 hidden dark:block" />
                        <Moon class="h-5 w-5 block dark:hidden" />
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent"
                        aria-label="Open menu"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>
                </div>
            </header>

            <!-- Flash Notification Banner -->
            <div v-if="flashMessage" class="no-print mx-auto w-full max-w-7xl px-4 pt-4 md:px-6">
                <div
                    :class="[
                        'flex items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm',
                        flashMessage.type === 'error'
                            ? 'border-destructive/30 bg-destructive/10 text-destructive'
                            : flashMessage.type === 'success'
                              ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                              : 'border-border bg-muted text-foreground',
                    ]"
                >
                    <span>{{ flashMessage.text }}</span>
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md hover:bg-black/5 dark:hover:bg-white/10"
                        aria-label="Dismiss"
                        @click="dismissedFlash = flashMessage.text"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <!-- Page Content -->
            <main class="mx-auto w-full max-w-7xl min-w-0 flex-1 px-4 py-5 pb-24 md:px-6 md:py-6 md:pb-10">
                <slot />
            </main>
        </div>

        <!-- Mobile Solid Bottom Navigation Bar (Android PWA friendly, >= 44x44px touch targets) -->
        <nav
            class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
            aria-label="Mobile navigation"
        >
            <div class="grid grid-cols-5">
                <Link
                    :href="recipeRoutes.index.url()"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium',
                        isActive('/', true) ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground',
                    ]"
                >
                    <BookOpen class="h-5 w-5" />
                    <span>Cookbook</span>
                </Link>
                <Link
                    :href="importRoutes.index.url()"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium',
                        isActive('/import') ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground',
                    ]"
                >
                    <Camera class="h-5 w-5" />
                    <span>Scan</span>
                </Link>
                <Link
                    :href="recipeRoutes.create.url()"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium',
                        isActive('/recipes/create', true) ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground',
                    ]"
                >
                    <PlusCircle class="h-5 w-5" />
                    <span>Add</span>
                </Link>
                <Link
                    :href="sourceRoutes.index.url()"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium',
                        isActive('/sources') ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground',
                    ]"
                >
                    <UsersRound class="h-5 w-5" />
                    <span>Sources</span>
                </Link>
                <button
                    type="button"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-muted-foreground"
                    @click="mobileMenuOpen = true"
                >
                    <Settings class="h-5 w-5" />
                    <span>More</span>
                </button>
            </div>
        </nav>

        <!-- Mobile Slide-Over Drawer (closes cleanly on nav click) -->
        <div v-if="mobileMenuOpen" class="no-print fixed inset-0 z-40 md:hidden">
            <div class="fixed inset-0 bg-black/50" @click="closeMobileMenu" />
            <div class="fixed inset-y-0 right-0 flex w-72 max-w-[85vw] flex-col border-l border-border bg-background p-4 shadow-xl">
                <div class="flex items-center justify-between border-b border-border pb-3">
                    <div>
                        <p class="font-semibold">{{ user?.name }}</p>
                        <p class="text-xs text-muted-foreground">{{ user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg hover:bg-accent"
                        aria-label="Close menu"
                        @click="closeMobileMenu"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 flex-1 space-y-1 overflow-y-auto">
                    <Link
                        :href="categoryRoutes.index.url()"
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                        @click="closeMobileMenu"
                    >
                        <FolderKanban class="h-4 w-4" />
                        Categories & Tags
                    </Link>
                    <Link
                        :href="profileRoutes.edit.url()"
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                        @click="closeMobileMenu"
                    >
                        <User class="h-4 w-4" />
                        Profile & Password
                    </Link>

                    <template v-if="user?.is_admin">
                        <div class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                            Admin
                        </div>
                        <Link
                            :href="adminUserRoutes.index.url()"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                            @click="closeMobileMenu"
                        >
                            <Users class="h-4 w-4" />
                            Family & Users
                        </Link>
                        <Link
                            :href="adminSettingRoutes.edit.url()"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                            @click="closeMobileMenu"
                        >
                            <Sparkles class="h-4 w-4" />
                            AI Vision Settings
                        </Link>
                        <Link
                            :href="adminLoginLogRoutes.index.url()"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                            @click="closeMobileMenu"
                        >
                            <ScrollText class="h-4 w-4" />
                            Login Logs
                        </Link>
                        <Link
                            :href="adminRoutes.about.url()"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-accent"
                            @click="closeMobileMenu"
                        >
                            <Info class="h-4 w-4" />
                            About Yum
                        </Link>
                    </template>
                </div>

                <div class="border-t border-border pt-3">
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-destructive hover:bg-destructive/10"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" />
                        Sign Out
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
