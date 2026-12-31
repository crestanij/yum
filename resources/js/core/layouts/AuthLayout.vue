<script setup lang="ts">
import { useAppearance } from '@core/composables/useAppearance';
import { accentClasses, resolveCoreIcon } from '@core/lib/icons';
import { usePage } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage<any>();
const { toggleDark } = useAppearance();

const appMeta = computed(() => page.props.app ?? { name: 'App', tagline: '', accent: 'emerald', icon: 'Gauge' });
const accent = computed(() => accentClasses(appMeta.value.accent));
const brandIcon = computed(() => resolveCoreIcon(appMeta.value.icon));
</script>

<template>
    <div class="relative flex min-h-dvh flex-col items-center justify-center bg-background px-4 py-10 text-foreground">
        <button
            type="button"
            class="absolute right-4 top-4 inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border bg-card text-muted-foreground hover:text-foreground cursor-pointer"
            aria-label="Toggle theme"
            @click="toggleDark"
        >
            <Sun class="hidden size-4 dark:block" />
            <Moon class="size-4 dark:hidden" />
        </button>

        <div class="w-full max-w-sm space-y-6">
            <div class="flex flex-col items-center gap-2 text-center">
                <div :class="['flex size-12 items-center justify-center rounded-2xl shadow-sm', accent.badgeBg]">
                    <component :is="brandIcon" class="size-6" />
                </div>
                <h1 class="text-xl font-semibold tracking-tight">{{ title || appMeta.name }}</h1>
                <p v-if="description || appMeta.tagline" class="text-sm text-muted-foreground">
                    {{ description || appMeta.tagline }}
                </p>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
                <slot />
            </div>
        </div>
    </div>
</template>
