<script setup lang="ts">
import CategoryIcon from '@/components/CategoryIcon.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Textarea from '@/components/ui/Textarea.vue';
import { useWakeLock } from '@/composables/useWakeLock';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    buildShareText,
    convertStepTemperatures,
    formatIngredientDisplay,
    formatMinutes,
    formatOvenTemp,
    formatQuantity,
    type UnitSystem,
} from '@/lib/recipeUnits';
import type { RecipeDetail } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ChefHat,
    Clock,
    Copy,
    ExternalLink,
    Flame,
    Globe,
    Heart,
    Image as ImageIcon,
    Pencil,
    Printer,
    Share2,
    Star,
    Timer,
    Trash2,
    UserRound,
    Utensils,
} from '@lucide/vue';
import * as recipeRoutes from '@routes/recipes';
import * as recipeLogRoutes from '@routes/recipes/logs';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    recipe: RecipeDetail;
}>();

// Scaling & Units
const scale = ref(1);
const unitSystem = ref<UnitSystem>('original');
const scalePresets = [0.5, 1, 2, 3];

const scaledServingsLabel = computed(() => {
    if (!props.recipe.servings) return null;
    const num = formatQuantity(props.recipe.servings * scale.value);
    return props.recipe.servings_unit ? `${num} ${props.recipe.servings_unit}` : `${num} servings`;
});

const ovenTempLabel = computed(() => formatOvenTemp(props.recipe.oven_temp_c, unitSystem.value));

// Kitchen Cook Mode + Wake Lock + Session Checklists
const cookMode = ref(false);
const wakeLock = useWakeLock();
const checkedIngredients = ref<Record<number, boolean>>({});
const completedSteps = ref<Record<number, boolean>>({});

const checklistKey = `yum-cook-${props.recipe.id}`;

onMounted(() => {
    try {
        const saved = sessionStorage.getItem(checklistKey);
        if (saved) {
            const parsed = JSON.parse(saved);
            checkedIngredients.value = parsed.ingredients ?? {};
            completedSteps.value = parsed.steps ?? {};
        }
    } catch {
        // Ignore storage errors.
    }
});

watch(
    [checkedIngredients, completedSteps],
    () => {
        try {
            sessionStorage.setItem(
                checklistKey,
                JSON.stringify({ ingredients: checkedIngredients.value, steps: completedSteps.value }),
            );
        } catch {
            // Ignore storage errors.
        }
    },
    { deep: true },
);

async function toggleCookMode() {
    cookMode.value = !cookMode.value;
    if (cookMode.value) {
        await wakeLock.enable();
    } else {
        await wakeLock.disable();
    }
}

function toggleIngredient(idx: number) {
    checkedIngredients.value[idx] = !checkedIngredients.value[idx];
}

function toggleStep(idx: number) {
    completedSteps.value[idx] = !completedSteps.value[idx];
}

function resetChecklist() {
    checkedIngredients.value = {};
    completedSteps.value = {};
}

// Built-in Kitchen Step Timer
const activeTimer = ref<{ stepIdx: number; remainingSec: number; label: string } | null>(null);
let timerInterval: ReturnType<typeof setInterval> | null = null;

function playChime() {
    try {
        const AudioCtx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        gain.gain.setValueAtTime(0.15, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1.2);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 1.2);
    } catch {
        // Ignore audio errors.
    }
}

function startStepTimer(stepIdx: number, minutes: number) {
    stopTimer();
    activeTimer.value = {
        stepIdx,
        remainingSec: minutes * 60,
        label: `Step ${stepIdx + 1} (${minutes}m)`,
    };
    timerInterval = setInterval(() => {
        if (!activeTimer.value) return;
        if (activeTimer.value.remainingSec <= 1) {
            activeTimer.value.remainingSec = 0;
            playChime();
            stopTimer(false);
        } else {
            activeTimer.value.remainingSec -= 1;
        }
    }, 1000);
}

function stopTimer(clear = true) {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
    if (clear) activeTimer.value = null;
}

const formattedTimer = computed(() => {
    if (!activeTimer.value) return '';
    const m = Math.floor(activeTimer.value.remainingSec / 60);
    const s = activeTimer.value.remainingSec % 60;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
});

onBeforeUnmount(() => stopTimer());

// Lightbox for Original Handwritten Recipe Card(s)
const lightboxUrl = ref<string | null>(null);

// Share & Print
const shareDialogOpen = ref(false);
const copiedNotice = ref<string | null>(null);

const sharePlainText = computed(() =>
    buildShareText({
        title: props.recipe.title,
        sourceName: props.recipe.source?.name,
        servings: props.recipe.servings,
        servingsUnit: props.recipe.servings_unit,
        prepMinutes: props.recipe.prep_minutes,
        cookMinutes: props.recipe.cook_minutes,
        ovenTempC: props.recipe.oven_temp_c,
        ingredients: props.recipe.ingredients,
        steps: props.recipe.steps,
        tips: props.recipe.tips,
        shareUrl: props.recipe.share_url,
        scale: scale.value,
        system: unitSystem.value,
    }),
);

async function copyText(text: string, label: string) {
    try {
        await navigator.clipboard.writeText(text);
        copiedNotice.value = label;
        setTimeout(() => (copiedNotice.value = null), 2200);
    } catch {
        copiedNotice.value = 'Copy failed';
    }
}

async function nativeShare() {
    if (!navigator.share) return;
    try {
        await navigator.share({
            title: props.recipe.title,
            text: sharePlainText.value,
            url: props.recipe.share_url ?? undefined,
        });
    } catch {
        // User cancelled share sheet.
    }
}

function toggleShareLink() {
    router.post(recipeRoutes.share.url(props.recipe.id), {}, { preserveScroll: true });
}

function printRecipe() {
    window.print();
}

function toggleFavorite() {
    router.post(recipeRoutes.favorite.url(props.recipe.id), {}, { preserveScroll: true });
}

function deleteRecipe() {
    if (!confirm(`Delete "${props.recipe.title}"? This cannot be undone.`)) return;
    router.delete(recipeRoutes.destroy.url(props.recipe.id));
}

// Cooking Log ("I Made This")
const logDialogOpen = ref(false);
const todayStr = new Date().toISOString().slice(0, 10);
const logForm = useForm({
    cooked_at: todayStr,
    rating: 5 as number | null,
    notes: '',
    photo: null as File | null,
    set_as_cover: !props.recipe.cover_url,
});

function onLogPhotoChange(event: Event) {
    logForm.photo = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submitLog() {
    logForm.post(recipeLogRoutes.store.url(props.recipe.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            logDialogOpen.value = false;
            logForm.reset('notes', 'photo');
            logForm.cooked_at = todayStr;
        },
    });
}

function deleteLog(logId: number) {
    if (!confirm('Delete this cooking log entry?')) return;
    router.delete(recipeLogRoutes.destroy.url({ recipe: props.recipe.id, log: logId }), { preserveScroll: true });
}

const originalPhotos = computed(() => props.recipe.photos.filter((p) => p.kind === 'original_card'));
const canNativeShare = typeof navigator !== 'undefined' && 'share' in navigator;
</script>

<template>
    <Head :title="recipe.title" />
    <AppLayout :title="recipe.title">
        <div class="mx-auto max-w-4xl space-y-6">
            <!-- Top Actions Bar -->
            <div class="no-print flex flex-wrap items-center justify-between gap-2">
                <Link
                    :href="recipeRoutes.index.url()"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-border px-3 text-sm font-medium hover:bg-accent"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Cookbook
                </Link>

                <div class="flex flex-wrap items-center gap-1.5">
                    <Button :variant="cookMode ? 'default' : 'outline'" size="sm" @click="toggleCookMode">
                        <ChefHat class="h-4 w-4" />
                        {{ cookMode ? 'Exit Cook Mode' : 'Cook Mode' }}
                    </Button>
                    <Button variant="outline" size="icon" :aria-label="recipe.is_favorite ? 'Unfavorite' : 'Favorite'" @click="toggleFavorite">
                        <Heart :class="['h-4 w-4', recipe.is_favorite ? 'fill-rose-500 text-rose-500' : '']" />
                    </Button>
                    <Button variant="outline" size="sm" @click="shareDialogOpen = true">
                        <Share2 class="h-4 w-4" />
                        Share
                    </Button>
                    <Button variant="outline" size="icon" title="Print Recipe Card" @click="printRecipe">
                        <Printer class="h-4 w-4" />
                    </Button>
                    <Link :href="recipeRoutes.edit.url(recipe.id)">
                        <Button variant="outline" size="icon" title="Edit Recipe">
                            <Pencil class="h-4 w-4" />
                        </Button>
                    </Link>
                    <Button variant="ghost" size="icon" class="text-destructive hover:bg-destructive/10" title="Delete Recipe" @click="deleteRecipe">
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </div>

            <!-- Active Cook Mode Banner & Running Timer -->
            <div
                v-if="cookMode || activeTimer"
                class="no-print sticky top-14 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/40 bg-amber-50 px-4 py-3 text-amber-950 shadow-sm dark:bg-amber-950/90 dark:text-amber-100 md:top-3"
            >
                <div class="flex items-center gap-2.5 text-sm font-medium">
                    <ChefHat class="h-4 w-4 shrink-0" />
                    <span v-if="cookMode">
                        Cook Mode
                        <span class="font-normal opacity-80">
                            · {{ wakeLock.isActive.value ? 'Screen kept awake' : 'Tap ingredients & steps to check off' }}
                        </span>
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <div
                        v-if="activeTimer"
                        class="flex items-center gap-2 rounded-lg bg-background/90 px-3 py-1 text-sm font-mono font-bold text-foreground shadow-xs"
                    >
                        <Timer class="h-4 w-4 text-amber-600" />
                        <span>{{ activeTimer.label }}: {{ activeTimer.remainingSec === 0 ? 'DONE!' : formattedTimer }}</span>
                        <button type="button" class="text-xs font-sans text-muted-foreground hover:text-destructive" @click="stopTimer()">
                            Clear
                        </button>
                    </div>
                    <Button v-if="cookMode" variant="outline" size="sm" @click="resetChecklist">Reset Checks</Button>
                </div>
            </div>

            <!-- Recipe Header Card -->
            <Card class="overflow-hidden">
                <div v-if="recipe.cover_url" class="aspect-[16/7] max-h-80 w-full overflow-hidden bg-muted">
                    <img :src="recipe.cover_url" :alt="recipe.title" class="h-full w-full object-cover" />
                </div>

                <div class="space-y-4 p-5 sm:p-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="recipe.category"
                            :href="recipeRoutes.index.url({ query: { category: recipe.category.slug } })"
                            class="inline-flex items-center gap-1.5 rounded-full bg-secondary px-3 py-1 text-xs font-medium text-secondary-foreground hover:opacity-80"
                        >
                            <CategoryIcon :name="recipe.category.icon" class="h-3.5 w-3.5" />
                            {{ recipe.category.name }}
                        </Link>

                        <Link
                            v-if="recipe.source"
                            :href="recipeRoutes.index.url({ query: { source: recipe.source.slug } })"
                            class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-500/20 dark:text-amber-300"
                        >
                            <UserRound class="h-3.5 w-3.5" />
                            From: {{ recipe.source.name }}
                        </Link>

                        <Link
                            v-for="tag in recipe.tags"
                            :key="tag.id"
                            :href="recipeRoutes.index.url({ query: { tag: tag.slug } })"
                            class="no-print"
                        >
                            <Badge variant="outline" class="hover:bg-accent">#{{ tag.name }}</Badge>
                        </Link>
                    </div>

                    <div>
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ recipe.title }}</h1>
                        <p v-if="recipe.description" class="mt-2 text-sm text-muted-foreground sm:text-base">
                            {{ recipe.description }}
                        </p>
                    </div>

                    <div
                        v-if="recipe.source_note || recipe.source_url"
                        class="rounded-lg border border-border/80 bg-muted/40 px-4 py-3 text-sm"
                    >
                        <p v-if="recipe.source_note" class="italic text-foreground/90">“{{ recipe.source_note }}”</p>
                        <a
                            v-if="recipe.source_url"
                            :href="recipe.source_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="no-print mt-1 inline-flex items-center gap-1 text-xs font-medium text-muted-foreground underline underline-offset-4 hover:text-foreground"
                        >
                            <ExternalLink class="h-3 w-3" />
                            Original website source
                        </a>
                    </div>

                    <!-- Quick Metadata Strip -->
                    <div class="grid grid-cols-2 gap-3 border-t border-border pt-4 sm:grid-cols-4">
                        <div v-if="recipe.prep_minutes" class="flex items-center gap-2 text-sm">
                            <Clock class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <div class="text-[11px] uppercase text-muted-foreground">Prep</div>
                                <div class="font-semibold">{{ formatMinutes(recipe.prep_minutes) }}</div>
                            </div>
                        </div>
                        <div v-if="recipe.cook_minutes" class="flex items-center gap-2 text-sm">
                            <Clock class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <div class="text-[11px] uppercase text-muted-foreground">Cook</div>
                                <div class="font-semibold">{{ formatMinutes(recipe.cook_minutes) }}</div>
                            </div>
                        </div>
                        <div v-if="scaledServingsLabel" class="flex items-center gap-2 text-sm">
                            <Utensils class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <div class="text-[11px] uppercase text-muted-foreground">Makes</div>
                                <div class="font-semibold">{{ scaledServingsLabel }}</div>
                            </div>
                        </div>
                        <div v-if="ovenTempLabel" class="flex items-center gap-2 text-sm">
                            <Flame class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            <div>
                                <div class="text-[11px] uppercase text-muted-foreground">Oven</div>
                                <div class="font-semibold">{{ ovenTempLabel }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- Interactive Scaling & Unit Conversion Toolbar -->
            <div class="no-print flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Scale:</span>
                    <button
                        v-for="mult in scalePresets"
                        :key="mult"
                        type="button"
                        :class="[
                            'min-h-8 rounded-md border px-2.5 text-xs font-semibold transition-colors',
                            scale === mult ? 'border-primary bg-primary text-primary-foreground' : 'border-border hover:bg-accent',
                        ]"
                        @click="scale = mult"
                    >
                        {{ mult }}×
                    </button>
                </div>

                <div class="flex items-center gap-1 rounded-lg border border-border bg-muted/40 p-0.5">
                    <button
                        v-for="sys in (['original', 'metric', 'imperial'] as UnitSystem[])"
                        :key="sys"
                        type="button"
                        :class="[
                            'rounded-md px-2.5 py-1 text-xs font-medium capitalize transition-colors',
                            unitSystem === sys ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="unitSystem = sys"
                    >
                        {{ sys }}
                    </button>
                </div>
            </div>

            <!-- Ingredients & Method Grid -->
            <div class="grid gap-6 md:grid-cols-12">
                <!-- Ingredients -->
                <Card class="print-break-avoid p-5 md:col-span-5">
                    <h2 class="text-lg font-semibold">Ingredients</h2>
                    <ul :class="['mt-4 space-y-2.5', cookMode ? 'text-base' : 'text-sm']">
                        <li
                            v-for="(ing, idx) in recipe.ingredients"
                            :key="idx"
                            class="flex cursor-pointer items-start gap-2.5 rounded-lg p-1.5 transition-colors hover:bg-accent/50"
                            @click="toggleIngredient(idx)"
                        >
                            <span
                                :class="[
                                    'no-print mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded border transition-colors',
                                    checkedIngredients[idx]
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-input bg-background',
                                ]"
                            >
                                <Check v-if="checkedIngredients[idx]" class="h-3.5 w-3.5" />
                            </span>
                            <span :class="checkedIngredients[idx] ? 'line-through opacity-50' : ''">
                                <strong
                                    v-if="formatIngredientDisplay(ing, scale, unitSystem).quantityLabel || formatIngredientDisplay(ing, scale, unitSystem).unitLabel"
                                    class="font-semibold"
                                >
                                    {{ formatIngredientDisplay(ing, scale, unitSystem).quantityLabel }}
                                    {{ formatIngredientDisplay(ing, scale, unitSystem).unitLabel }}
                                </strong>
                                {{ ing.name }}
                                <span v-if="ing.note" class="text-muted-foreground">, {{ ing.note }}</span>
                            </span>
                        </li>
                    </ul>
                </Card>

                <!-- Method / Steps -->
                <Card class="p-5 md:col-span-7">
                    <h2 class="text-lg font-semibold">Method</h2>
                    <ol :class="['mt-4 space-y-4', cookMode ? 'text-lg leading-relaxed' : 'text-sm leading-relaxed']">
                        <li
                            v-for="(step, idx) in recipe.steps"
                            :key="idx"
                            :class="[
                                'print-break-avoid cursor-pointer rounded-xl border p-3.5 transition-colors',
                                completedSteps[idx]
                                    ? 'border-border/50 bg-muted/40 opacity-60'
                                    : 'border-border bg-background hover:bg-accent/30',
                            ]"
                            @click="toggleStep(idx)"
                        >
                            <div class="flex items-start gap-3">
                                <span
                                    :class="[
                                        'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                        completedSteps[idx]
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-primary text-primary-foreground',
                                    ]"
                                >
                                    <Check v-if="completedSteps[idx]" class="h-4 w-4" />
                                    <span v-else>{{ idx + 1 }}</span>
                                </span>
                                <div class="flex-1 space-y-2">
                                    <p :class="completedSteps[idx] ? 'line-through' : ''">
                                        {{ convertStepTemperatures(step.instruction, unitSystem) }}
                                    </p>
                                    <button
                                        v-if="step.timer_minutes"
                                        type="button"
                                        class="no-print inline-flex items-center gap-1.5 rounded-full border border-amber-500/40 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-500/20 dark:text-amber-300"
                                        @click.stop="startStepTimer(idx, step.timer_minutes)"
                                    >
                                        <Timer class="h-3.5 w-3.5" />
                                        Start {{ step.timer_minutes }}m timer
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ol>

                    <div v-if="recipe.tips" class="mt-6 rounded-xl border border-border bg-muted/40 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Tips & Notes</h3>
                        <p class="mt-1 whitespace-pre-line text-sm">{{ recipe.tips }}</p>
                    </div>
                </Card>
            </div>

            <!-- Original Handwritten Recipe Photos -->
            <Card v-if="originalPhotos.length" class="no-print space-y-3 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-base font-semibold">
                        <ImageIcon class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                        Original Recipe Card ({{ originalPhotos.length }})
                    </h2>
                    <span class="text-xs text-muted-foreground">Tap to inspect full size</span>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    <button
                        v-for="photo in originalPhotos"
                        :key="photo.path"
                        type="button"
                        class="group aspect-[4/3] overflow-hidden rounded-lg border border-border bg-muted"
                        @click="lightboxUrl = photo.url"
                    >
                        <img
                            :src="photo.url"
                            alt="Original handwritten recipe card"
                            class="h-full w-full object-cover transition-transform group-hover:scale-105"
                        />
                    </button>
                </div>
            </Card>

            <!-- Cooking Log / Make Notes -->
            <Card class="no-print space-y-4 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold">Cooking Log & Make Notes</h2>
                        <p class="text-xs text-muted-foreground">
                            Record when you made this, rate it, note oven tweaks, and snap a finished dish photo.
                        </p>
                    </div>
                    <Button size="sm" @click="logDialogOpen = true">
                        <Star class="h-4 w-4" />
                        I Made This!
                    </Button>
                </div>

                <div v-if="!recipe.logs.length" class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
                    No cooks logged yet. Next time you make this, record your notes here!
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="log in recipe.logs"
                        :key="log.id"
                        class="flex flex-col gap-3 rounded-xl border border-border p-4 sm:flex-row sm:items-start"
                    >
                        <button
                            v-if="log.photo_url"
                            type="button"
                            class="h-24 w-24 shrink-0 overflow-hidden rounded-lg border border-border bg-muted"
                            @click="lightboxUrl = log.photo_url"
                        >
                            <img :src="log.photo_url" alt="Finished dish" class="h-full w-full object-cover" />
                        </button>
                        <div class="flex-1 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-sm font-medium">
                                    <span>{{ log.user_name }}</span>
                                    <span class="text-xs text-muted-foreground">{{ log.cooked_at }}</span>
                                    <span v-if="log.rating" class="inline-flex items-center gap-0.5 text-amber-500">
                                        <Star v-for="n in log.rating" :key="n" class="h-3.5 w-3.5 fill-current" />
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    class="text-xs text-muted-foreground hover:text-destructive"
                                    @click="deleteLog(log.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <p v-if="log.notes" class="whitespace-pre-line text-sm text-foreground/90">{{ log.notes }}</p>
                        </div>
                    </div>
                </div>
            </Card>
        </div>

        <!-- Original Card / Dish Lightbox -->
        <Dialog :open="lightboxUrl !== null" title="Recipe Photo" class="max-w-4xl" @update:open="(v) => !v && (lightboxUrl = null)">
            <div v-if="lightboxUrl" class="overflow-auto">
                <img :src="lightboxUrl" alt="Full size recipe photo" class="mx-auto max-h-[75dvh] rounded-lg object-contain" />
            </div>
        </Dialog>

        <!-- "I Made This" Log Dialog -->
        <Dialog
            :open="logDialogOpen"
            title="Log Your Cook"
            description="Save notes, a rating, and an optional photo of your finished dish."
            @update:open="(v) => (logDialogOpen = v)"
        >
            <form class="space-y-4" @submit.prevent="submitLog">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="cooked_at">Date Made</Label>
                        <Input id="cooked_at" v-model="logForm.cooked_at" type="date" required />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Rating</Label>
                        <div class="flex items-center gap-1 pt-1">
                            <button
                                v-for="n in 5"
                                :key="n"
                                type="button"
                                class="p-1"
                                @click="logForm.rating = n"
                            >
                                <Star
                                    :class="[
                                        'h-6 w-6',
                                        (logForm.rating ?? 0) >= n ? 'fill-amber-500 text-amber-500' : 'text-muted-foreground',
                                    ]"
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="log_notes">Make Notes & Tweaks</Label>
                    <Textarea
                        id="log_notes"
                        v-model="logForm.notes"
                        rows="3"
                        placeholder="e.g. Baked 3 mins less on fan bake, turned out super chewy!"
                    />
                </div>

                <div class="space-y-1.5">
                    <Label for="log_photo">Finished Dish Photo (optional)</Label>
                    <input
                        id="log_photo"
                        type="file"
                        accept="image/*"
                        class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium"
                        @change="onLogPhotoChange"
                    />
                    <label class="flex items-center gap-2 pt-1 text-xs text-muted-foreground">
                        <input v-model="logForm.set_as_cover" type="checkbox" class="h-4 w-4 rounded accent-primary" />
                        Use as recipe cover photo
                    </label>
                </div>

                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="logDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="logForm.processing">Save Cooking Log</Button>
                </div>
            </form>
        </Dialog>

        <!-- Share & Print Dialog -->
        <Dialog
            :open="shareDialogOpen"
            title="Share Recipe"
            description="Send this recipe to friends or family via WhatsApp, SMS, print, or a read-only link."
            @update:open="(v) => (shareDialogOpen = v)"
        >
            <div class="space-y-4">
                <div class="flex flex-wrap gap-2">
                    <Button class="flex-1" @click="copyText(sharePlainText, 'Recipe copied for WhatsApp / SMS!')">
                        <Copy class="h-4 w-4" />
                        Copy Formatted Text
                    </Button>
                    <Button v-if="canNativeShare" variant="outline" @click="nativeShare">
                        <Share2 class="h-4 w-4" />
                        Share Sheet
                    </Button>
                    <Button variant="outline" @click="printRecipe">
                        <Printer class="h-4 w-4" />
                        Print Card
                    </Button>
                </div>

                <div class="space-y-2 rounded-xl border border-border bg-muted/40 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-sm font-semibold">
                            <Globe class="h-4 w-4" />
                            Read-Only Public Link
                        </div>
                        <Button :variant="recipe.share_url ? 'destructive' : 'outline'" size="sm" @click="toggleShareLink">
                            {{ recipe.share_url ? 'Disable Link' : 'Enable Link' }}
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Anyone with this link can view just this single recipe card without signing in.
                    </p>
                    <div v-if="recipe.share_url" class="flex gap-2 pt-1">
                        <Input :model-value="recipe.share_url" readonly class="font-mono text-xs" />
                        <Button variant="outline" size="icon" @click="copyText(recipe.share_url, 'Public link copied!')">
                            <Copy class="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                <p v-if="copiedNotice" class="text-center text-xs font-medium text-emerald-600 dark:text-emerald-400">
                    {{ copiedNotice }}
                </p>
            </div>
        </Dialog>
    </AppLayout>
</template>
