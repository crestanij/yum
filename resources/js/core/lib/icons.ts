import {
    Activity,
    BookOpen,
    Bot,
    Building2,
    Camera,
    Car,
    ChefHat,
    Database,
    Dumbbell,
    Folder,
    Gauge,
    HardDrive,
    History,
    Home,
    Info,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    Package,
    Plug,
    Radar,
    Settings,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Sparkles,
    Store,
    Tag,
    TrendingUp,
    Upload,
    Users,
    UtensilsCrossed,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';

export const CORE_ICON_MAP: Record<string, Component> = {
    Activity,
    BookOpen,
    Bot,
    Building2,
    Camera,
    Car,
    ChefHat,
    Database,
    Dumbbell,
    Folder,
    Gauge,
    HardDrive,
    History,
    Home,
    Info,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    Package,
    Plug,
    Radar,
    Settings,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Sparkles,
    Store,
    Tag,
    TrendingUp,
    Upload,
    Users,
    UtensilsCrossed,
    Wrench,
};

export function resolveCoreIcon(name?: string): Component {
    if (!name) return LayoutDashboard;
    return CORE_ICON_MAP[name] ?? LayoutDashboard;
}

export function accentClasses(accent?: string): {
    badgeBg: string;
    activeTab: string;
    mobileActive: string;
} {
    switch (accent) {
        case 'amber':
            return {
                badgeBg: 'bg-amber-600 text-white',
                activeTab: 'border-amber-500/40 bg-amber-500/12 text-amber-700 dark:text-amber-300',
                mobileActive: 'text-amber-600 dark:text-amber-400',
            };
        case 'blue':
            return {
                badgeBg: 'bg-blue-600 text-white',
                activeTab: 'border-blue-500/40 bg-blue-500/12 text-blue-700 dark:text-blue-300',
                mobileActive: 'text-blue-600 dark:text-blue-400',
            };
        case 'violet':
            return {
                badgeBg: 'bg-violet-600 text-white',
                activeTab: 'border-violet-500/40 bg-violet-500/12 text-violet-700 dark:text-violet-300',
                mobileActive: 'text-violet-600 dark:text-violet-400',
            };
        case 'rose':
            return {
                badgeBg: 'bg-rose-600 text-white',
                activeTab: 'border-rose-500/40 bg-rose-500/12 text-rose-700 dark:text-rose-300',
                mobileActive: 'text-rose-600 dark:text-rose-400',
            };
        case 'neutral':
            return {
                badgeBg: 'bg-foreground text-background',
                activeTab: 'border-border bg-accent text-accent-foreground',
                mobileActive: 'text-foreground',
            };
        default:
            return {
                badgeBg: 'bg-emerald-600 text-white',
                activeTab: 'border-emerald-500/40 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300',
                mobileActive: 'text-emerald-600 dark:text-emerald-400',
            };
    }
}

export function formatBytes(bytes: number | null | undefined): string {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    const val = bytes / Math.pow(1024, i);
    return `${val >= 10 || i === 0 ? val.toFixed(0) : val.toFixed(1)} ${units[i]}`;
}

export function formatDateTime(iso: string | null | undefined, timeZone?: string): string {
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    if (!timeZone) {
        return d.toLocaleString();
    }
    try {
        return new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone,
        }).format(d);
    } catch {
        return d.toLocaleString();
    }
}
