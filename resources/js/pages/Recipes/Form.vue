<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { CategoryItem, RecipeIngredient, RecipePhotoItem, RecipeStep, SourceItem, TagItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChevronDown,
    ChevronUp,
    Image as ImageIcon,
    Plus,
    Save,
    Sparkles,
    Trash2,
    Upload,
    X,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import * as recipeRoutes from '@routes/recipes';
import * as recipePhotoRoutes from '@routes/recipes/photos';
import { computed, ref } from 'vue';

interface EditableRecipe {
    id: number;
    title: string;
    description: string | null;
    category_id: number | null;
    source_name: string;
    source_type: 'family' | 'friend' | 'book' | 'website' | 'original';
    source_note: string | null;
    source_url: string | null;
    tags: string[];
    prep_minutes: number | null;
    cook_minutes: number | null;
    servings: number | null;
    servings_unit: string | null;
    oven_temp_c: number | null;
    ingredients: RecipeIngredient[];
    steps: RecipeStep[];
    tips: string | null;
    is_favorite: boolean;
    cover_url: string | null;
    photos: RecipePhotoItem[];
}

interface DraftPayload {
    title?: string;
    description?: string | null;
    category_id?: number | null;
    source_suggestion?: string | null;
    source_note?: string | null;
    source_url?: string | null;
    tags?: string[];
    prep_minutes?: number | null;
    cook_minutes?: number | null;
    servings?: number | null;
    servings_unit?: string | null;
    oven_temp_c?: number | null;
    ingredients?: RecipeIngredient[];
    steps?: RecipeStep[];
    tips?: string | null;
    notice?: string | null;
    mode?: string;
    provider?: string | null;
    photos?: RecipePhotoItem[];
}

const props = defineProps<{
    recipe: EditableRecipe | null;
    draft: DraftPayload | null;
    categories: CategoryItem[];
    sources: SourceItem[];
    tags: TagItem[];
}>();

const isEditing = computed(() => props.recipe !== null);

const initialIngredients = (): RecipeIngredient[] => {
    const src = props.recipe?.ingredients ?? props.draft?.ingredients ?? [];
    return src.length
        ? src.map((i) => ({
              section: i.section ?? '',
              quantity: i.quantity ?? null,
              quantity_text: i.quantity_text ?? (i.quantity != null ? String(i.quantity) : ''),
              unit: i.unit ?? '',
              name: i.name ?? '',
              note: i.note ?? '',
          }))
        : [{ section: '', quantity: null, quantity_text: '', unit: '', name: '', note: '' }];
};

const initialSteps = (): RecipeStep[] => {
    const src = props.recipe?.steps ?? props.draft?.steps ?? [];
    return src.length
        ? src.map((s) => ({
              section: s.section ?? '',
              instruction: s.instruction ?? '',
              timer_minutes: s.timer_minutes ?? null,
          }))
        : [{ section: '', instruction: '', timer_minutes: null }];
};

const attachedPhotos = ref<RecipePhotoItem[]>(
    props.recipe?.photos ?? props.draft?.photos ?? [],
);

const form = useForm({
    title: props.recipe?.title ?? props.draft?.title ?? '',
    description: props.recipe?.description ?? props.draft?.description ?? '',
    category_id: props.recipe?.category_id ?? props.draft?.category_id ?? ('' as number | string),
    source_name: props.recipe?.source_name ?? props.draft?.source_suggestion ?? '',
    source_type: (props.recipe?.source_type ?? 'family') as 'family' | 'friend' | 'book' | 'website' | 'original',
    source_note: props.recipe?.source_note ?? props.draft?.source_note ?? '',
    source_url: props.recipe?.source_url ?? props.draft?.source_url ?? '',
    tags: [...(props.recipe?.tags ?? props.draft?.tags ?? [])],
    prep_minutes: (props.recipe?.prep_minutes ?? props.draft?.prep_minutes ?? '') as number | string,
    cook_minutes: (props.recipe?.cook_minutes ?? props.draft?.cook_minutes ?? '') as number | string,
    servings: (props.recipe?.servings ?? props.draft?.servings ?? '') as number | string,
    servings_unit: props.recipe?.servings_unit ?? props.draft?.servings_unit ?? '',
    oven_temp_c: (props.recipe?.oven_temp_c ?? props.draft?.oven_temp_c ?? '') as number | string,
    ingredients: initialIngredients(),
    steps: initialSteps(),
    tips: props.recipe?.tips ?? props.draft?.tips ?? '',
    is_favorite: props.recipe?.is_favorite ?? false,
    cover_image: null as File | null,
    remove_cover: false,
    attached_photo_paths: (props.draft?.photos ?? []).map((p) => p.path),
    original_photos: [] as File[],
});

// Side-by-side reference photo viewer state
const activePhotoIdx = ref(0);
const photoZoom = ref(1);
const showMobilePhotoDrawer = ref(true);

const activePhoto = computed(() => attachedPhotos.value[activePhotoIdx.value] ?? null);

// Cover preview
const coverPreviewUrl = ref<string | null>(props.recipe?.cover_url ?? null);
function onCoverChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.cover_image = file;
    form.remove_cover = false;
    coverPreviewUrl.value = file ? URL.createObjectURL(file) : props.recipe?.cover_url ?? null;
}

function clearCover() {
    form.cover_image = null;
    form.remove_cover = true;
    coverPreviewUrl.value = null;
}

function onNewOriginalsChange(event: Event) {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    form.original_photos = files;
}

function deleteSavedPhoto(photo: RecipePhotoItem) {
    if (!props.recipe || !photo.id) return;
    if (!confirm('Remove this original recipe photo?')) return;
    router.delete(recipePhotoRoutes.destroy.url({ recipe: props.recipe.id, photo: photo.id }), {
        preserveScroll: true,
        onSuccess: () => {
            attachedPhotos.value = attachedPhotos.value.filter((p) => p.id !== photo.id);
            activePhotoIdx.value = 0;
        },
    });
}

// Tags input helper
const newTagInput = ref('');
function addTag(raw?: string) {
    const value = (raw ?? newTagInput.value).trim().toLowerCase().replace(/^#/, '');
    if (value && !form.tags.includes(value)) {
        form.tags.push(value);
    }
    if (!raw) newTagInput.value = '';
}
function removeTag(tag: string) {
    form.tags = form.tags.filter((t) => t !== tag);
}

// Ingredients helpers
function addIngredient() {
    form.ingredients.push({ section: '', quantity: null, quantity_text: '', unit: '', name: '', note: '' });
}
function removeIngredient(idx: number) {
    if (form.ingredients.length <= 1) return;
    form.ingredients.splice(idx, 1);
}
function updateIngredientQty(idx: number, raw: string) {
    form.ingredients[idx].quantity_text = raw;
    const trimmed = raw.trim();
    if (!trimmed) {
        form.ingredients[idx].quantity = null;
        return;
    }
    // Parse simple fractions like "1 1/2" or "1/2" or "2.5"
    const parts = trimmed.split(/\s+/);
    let total = 0;
    let valid = true;
    for (const p of parts) {
        if (p.includes('/')) {
            const [n, d] = p.split('/');
            const num = Number(n);
            const den = Number(d);
            if (!Number.isFinite(num) || !Number.isFinite(den) || den === 0) {
                valid = false;
                break;
            }
            total += num / den;
        } else {
            const val = Number(p);
            if (!Number.isFinite(val)) {
                valid = false;
                break;
            }
            total += val;
        }
    }
    form.ingredients[idx].quantity = valid && total > 0 ? Number(total.toFixed(3)) : null;
}

// Bulk ingredient paste helper
const bulkModalOpen = ref(false);
const bulkText = ref('');
function applyBulkIngredients() {
    const lines = bulkText.value
        .split(/\r?\n/)
        .map((l) => l.trim().replace(/^[-•*]\s*/, ''))
        .filter(Boolean);
    if (!lines.length) return;

    const parsed: RecipeIngredient[] = lines.map((line) => {
        const m = line.match(/^(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:\.\d+)?)\s*([a-zA-Z.]+)?\s+(.*)$/);
        if (m) {
            const qtyText = m[1];
            const maybeUnit = (m[2] ?? '').toLowerCase().replace(/\.$/, '');
            const knownUnits = ['g', 'kg', 'ml', 'l', 'tsp', 'tbsp', 'cup', 'cups', 'oz', 'lb', 'lbs', 'pinch', 'clove', 'cloves', 'can', 'tin', 'slice', 'slices'];
            if (knownUnits.includes(maybeUnit)) {
                return { section: '', quantity: null, quantity_text: qtyText, unit: maybeUnit === 'cups' ? 'cup' : maybeUnit, name: m[3], note: '' };
            }
            return { section: '', quantity: null, quantity_text: qtyText, unit: '', name: `${m[2] ?? ''} ${m[3]}`.trim(), note: '' };
        }
        return { section: '', quantity: null, quantity_text: '', unit: '', name: line, note: '' };
    });

    if (form.ingredients.length === 1 && !form.ingredients[0].name.trim()) {
        form.ingredients = [];
    }
    for (const item of parsed) {
        form.ingredients.push(item);
        const idx = form.ingredients.length - 1;
        updateIngredientQty(idx, item.quantity_text ?? '');
    }
    bulkText.value = '';
    bulkModalOpen.value = false;
}

// Steps helpers
function addStep() {
    form.steps.push({ section: '', instruction: '', timer_minutes: null });
}
function removeStep(idx: number) {
    if (form.steps.length <= 1) return;
    form.steps.splice(idx, 1);
}
function moveStep(idx: number, dir: -1 | 1) {
    const target = idx + dir;
    if (target < 0 || target >= form.steps.length) return;
    const item = form.steps.splice(idx, 1)[0];
    form.steps.splice(target, 0, item);
}

function submit() {
    if (newTagInput.value.trim()) addTag();

    const cleanedIngredients = form.ingredients.filter((i) => i.name.trim() !== '');
    const cleanedSteps = form.steps.filter((s) => s.instruction.trim() !== '');

    form.transform((data) => ({
        ...data,
        category_id: data.category_id === '' ? null : Number(data.category_id),
        prep_minutes: data.prep_minutes === '' ? null : Number(data.prep_minutes),
        cook_minutes: data.cook_minutes === '' ? null : Number(data.cook_minutes),
        servings: data.servings === '' ? null : Number(data.servings),
        oven_temp_c: data.oven_temp_c === '' ? null : Number(data.oven_temp_c),
        ingredients: cleanedIngredients,
        steps: cleanedSteps.map((s) => ({
            ...s,
            timer_minutes: s.timer_minutes ? Number(s.timer_minutes) : null,
        })),
        ...(isEditing.value ? { _method: 'put' } : {}),
    }));

    if (isEditing.value && props.recipe) {
        form.post(recipeRoutes.update.url(props.recipe.id), { forceFormData: true });
    } else {
        form.post(recipeRoutes.store.url(), { forceFormData: true });
    }
}
</script>

<template>
    <Head :title="isEditing ? `Edit ${recipe?.title}` : 'New Recipe'" />
    <AppLayout :title="isEditing ? 'Edit Recipe' : 'New Recipe'">
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <Link
                        :href="isEditing && recipe ? recipeRoutes.show.url(recipe.id) : recipeRoutes.index.url()"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border hover:bg-accent"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">
                            {{ isEditing ? 'Edit Recipe' : draft ? 'Review Imported Recipe' : 'New Recipe' }}
                        </h1>
                        <p class="text-xs text-muted-foreground">
                            {{
                                attachedPhotos.length
                                    ? 'Original recipe photo shown alongside for easy checking'
                                    : 'Add a recipe to your shared family cookbook'
                            }}
                        </p>
                    </div>
                </div>
                <Button :disabled="form.processing" @click="submit">
                    <Save class="h-4 w-4" />
                    {{ form.processing ? 'Saving...' : isEditing ? 'Save Changes' : 'Save Recipe' }}
                </Button>
            </div>

            <!-- Draft Notice Banner -->
            <div
                v-if="draft?.notice"
                class="flex items-start gap-2.5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200"
            >
                <Sparkles class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ draft.notice }}</span>
            </div>

            <!-- Split Layout when original photo(s) exist -->
            <div :class="attachedPhotos.length ? 'grid gap-6 lg:grid-cols-12' : 'mx-auto max-w-3xl'">
                <!-- Reference Photo Column -->
                <div v-if="attachedPhotos.length" class="lg:col-span-5">
                    <Card class="overflow-hidden lg:sticky lg:top-6">
                        <div class="flex items-center justify-between border-b border-border px-4 py-2.5">
                            <span class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                <ImageIcon class="h-3.5 w-3.5" />
                                Original Photo ({{ activePhotoIdx + 1 }}/{{ attachedPhotos.length }})
                            </span>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded hover:bg-accent"
                                    title="Zoom out"
                                    @click="photoZoom = Math.max(1, photoZoom - 0.5)"
                                >
                                    <ZoomOut class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded hover:bg-accent"
                                    title="Zoom in"
                                    @click="photoZoom = Math.min(3, photoZoom + 0.5)"
                                >
                                    <ZoomIn class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded hover:bg-accent lg:hidden"
                                    @click="showMobilePhotoDrawer = !showMobilePhotoDrawer"
                                >
                                    <ChevronUp v-if="showMobilePhotoDrawer" class="h-4 w-4" />
                                    <ChevronDown v-else class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div v-show="showMobilePhotoDrawer" class="space-y-3 p-3">
                            <div v-if="activePhoto" class="max-h-[65dvh] overflow-auto rounded-lg bg-muted">
                                <img
                                    :src="activePhoto.url"
                                    alt="Original recipe"
                                    :style="{ width: `${photoZoom * 100}%`, maxWidth: 'none' }"
                                    class="h-auto block"
                                />
                            </div>

                            <div v-if="attachedPhotos.length > 1" class="flex gap-2 overflow-x-auto pb-1">
                                <button
                                    v-for="(p, i) in attachedPhotos"
                                    :key="p.path"
                                    type="button"
                                    :class="[
                                        'h-14 w-14 shrink-0 overflow-hidden rounded-md border-2',
                                        i === activePhotoIdx ? 'border-primary' : 'border-transparent opacity-70',
                                    ]"
                                    @click="activePhotoIdx = i; photoZoom = 1"
                                >
                                    <img :src="p.url" alt="Thumbnail" class="h-full w-full object-cover" />
                                </button>
                            </div>

                            <div v-if="isEditing && activePhoto?.id" class="flex justify-end">
                                <Button variant="ghost" size="sm" class="text-destructive" @click="deleteSavedPhoto(activePhoto)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Remove this photo
                                </Button>
                            </div>
                        </div>
                    </Card>
                </div>

                <!-- Main Recipe Editor Form -->
                <form :class="[attachedPhotos.length ? 'lg:col-span-7' : '', 'space-y-6']" @submit.prevent="submit">
                    <!-- Basics -->
                    <Card class="space-y-4 p-5">
                        <h2 class="text-base font-semibold">Recipe Details</h2>

                        <div class="space-y-1.5">
                            <Label for="title">Recipe Title *</Label>
                            <Input id="title" v-model="form.title" placeholder="e.g. Nana's Anzac Biscuits" required />
                            <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="description">Short Story / Description</Label>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                rows="2"
                                placeholder="Chewy golden oat biscuits from Nana's 1978 recipe box..."
                            />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="category_id">Primary Category</Label>
                                <select
                                    id="category_id"
                                    v-model="form.category_id"
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                                >
                                    <option value="">Uncategorized</option>
                                    <option v-for="c in categories" :key="c.id" :value="c.id">
                                        {{ c.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="oven_temp_c">Oven Temp (°C)</Label>
                                <Input
                                    id="oven_temp_c"
                                    v-model="form.oven_temp_c"
                                    type="number"
                                    min="50"
                                    max="350"
                                    placeholder="e.g. 180"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="space-y-1.5">
                                <Label for="prep_minutes">Prep (min)</Label>
                                <Input id="prep_minutes" v-model="form.prep_minutes" type="number" min="0" placeholder="15" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="cook_minutes">Cook (min)</Label>
                                <Input id="cook_minutes" v-model="form.cook_minutes" type="number" min="0" placeholder="25" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="servings">Makes / Serves</Label>
                                <Input id="servings" v-model="form.servings" type="number" step="any" min="0.1" placeholder="12" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="servings_unit">Yield Unit</Label>
                                <Input id="servings_unit" v-model="form.servings_unit" placeholder="biscuits / serves" />
                            </div>
                        </div>
                    </Card>

                    <!-- Provenance / Source & Tags -->
                    <Card class="space-y-4 p-5">
                        <h2 class="text-base font-semibold">Where It Came From & Tags</h2>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="space-y-1.5 sm:col-span-2">
                                <Label for="source_name">From (Person, Friend, or Book)</Label>
                                <Input
                                    id="source_name"
                                    v-model="form.source_name"
                                    list="source-suggestions"
                                    placeholder="e.g. Nana Mary, Aunty Sue, Dave, Edmonds Cookbook"
                                />
                                <datalist id="source-suggestions">
                                    <option v-for="s in sources" :key="s.id" :value="s.name" />
                                </datalist>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="source_type">Source Type</Label>
                                <select
                                    id="source_type"
                                    v-model="form.source_type"
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                                >
                                    <option value="family">Family</option>
                                    <option value="friend">Friend</option>
                                    <option value="book">Cookbook / Magazine</option>
                                    <option value="website">Website</option>
                                    <option value="original">My Own</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="source_note">Memory / Provenance Note</Label>
                                <Input
                                    id="source_note"
                                    v-model="form.source_note"
                                    placeholder="e.g. Brought to Christmas 2024 — use salted butter!"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="source_url">Website Link (optional)</Label>
                                <Input id="source_url" v-model="form.source_url" type="url" placeholder="https://..." />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <Label for="tag_input">Tags (for quick filtering)</Label>
                            <div class="flex flex-wrap gap-1.5">
                                <Badge v-for="t in form.tags" :key="t" variant="default" class="gap-1 pr-1.5">
                                    #{{ t }}
                                    <button type="button" class="rounded-full p-0.5 hover:bg-white/20" @click="removeTag(t)">
                                        <X class="h-3 w-3" />
                                    </button>
                                </Badge>
                            </div>
                            <div class="flex gap-2">
                                <Input
                                    id="tag_input"
                                    v-model="newTagInput"
                                    placeholder="Add a tag (e.g. chocolate, quick, christmas) and press Enter"
                                    @keydown.enter.prevent="addTag()"
                                    @keydown.,.prevent="addTag()"
                                />
                                <Button variant="outline" @click="addTag()">Add</Button>
                            </div>
                            <div v-if="tags.length" class="flex flex-wrap gap-1.5 pt-1">
                                <button
                                    v-for="existing in tags.filter((t) => !form.tags.includes(t.name)).slice(0, 10)"
                                    :key="existing.id"
                                    type="button"
                                    class="rounded-full border border-border px-2.5 py-0.5 text-xs text-muted-foreground hover:bg-accent hover:text-foreground"
                                    @click="addTag(existing.name)"
                                >
                                    + #{{ existing.name }}
                                </button>
                            </div>
                        </div>
                    </Card>

                    <!-- Ingredients -->
                    <Card class="space-y-4 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold">Ingredients *</h2>
                                <p class="text-xs text-muted-foreground">Separate quantities & units so Yum can scale servings and convert Metric ↔ Imperial.</p>
                            </div>
                            <Button variant="outline" size="sm" @click="bulkModalOpen = true">Paste List</Button>
                        </div>

                        <p v-if="form.errors.ingredients" class="text-xs text-destructive">{{ form.errors.ingredients }}</p>

                        <div class="space-y-2.5">
                            <div
                                v-for="(ing, idx) in form.ingredients"
                                :key="idx"
                                class="grid grid-cols-12 items-start gap-2 rounded-lg border border-border/70 bg-muted/20 p-2.5"
                            >
                                <div class="col-span-4 sm:col-span-2">
                                    <Input
                                        :model-value="ing.quantity_text ?? ''"
                                        placeholder="Qty (1½)"
                                        @update:model-value="(v) => updateIngredientQty(idx, v)"
                                    />
                                </div>
                                <div class="col-span-4 sm:col-span-2">
                                    <Input v-model="ing.unit" placeholder="Unit (cup, g)" />
                                </div>
                                <div class="col-span-12 sm:col-span-4">
                                    <Input v-model="ing.name" placeholder="Ingredient name *" required />
                                </div>
                                <div class="col-span-10 sm:col-span-3">
                                    <Input v-model="ing.note" placeholder="Prep note (sifted)" />
                                </div>
                                <div class="col-span-2 sm:col-span-1 flex justify-end">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="text-muted-foreground hover:text-destructive"
                                        :disabled="form.ingredients.length <= 1"
                                        @click="removeIngredient(idx)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <Button variant="outline" size="sm" @click="addIngredient">
                            <Plus class="h-4 w-4" />
                            Add Ingredient
                        </Button>
                    </Card>

                    <!-- Method / Steps -->
                    <Card class="space-y-4 p-5">
                        <h2 class="text-base font-semibold">Method / Steps *</h2>
                        <p v-if="form.errors.steps" class="text-xs text-destructive">{{ form.errors.steps }}</p>

                        <div class="space-y-3">
                            <div
                                v-for="(step, idx) in form.steps"
                                :key="idx"
                                class="space-y-2 rounded-lg border border-border/70 bg-muted/20 p-3"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-muted-foreground">Step {{ idx + 1 }}</span>
                                    <div class="flex items-center gap-1">
                                        <Input
                                            v-model="step.timer_minutes"
                                            type="number"
                                            min="1"
                                            placeholder="Timer (min)"
                                            class="h-8 w-28 text-xs"
                                        />
                                        <Button variant="ghost" size="icon" class="h-8 w-8" :disabled="idx === 0" @click="moveStep(idx, -1)">
                                            <ChevronUp class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8"
                                            :disabled="idx === form.steps.length - 1"
                                            @click="moveStep(idx, 1)"
                                        >
                                            <ChevronDown class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-muted-foreground hover:text-destructive"
                                            :disabled="form.steps.length <= 1"
                                            @click="removeStep(idx)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </div>
                                <Textarea
                                    v-model="step.instruction"
                                    rows="2"
                                    placeholder="Describe this step..."
                                    required
                                />
                            </div>
                        </div>

                        <Button variant="outline" size="sm" @click="addStep">
                            <Plus class="h-4 w-4" />
                            Add Step
                        </Button>
                    </Card>

                    <!-- Tips & Photos -->
                    <Card class="space-y-4 p-5">
                        <h2 class="text-base font-semibold">Tips & Photos</h2>

                        <div class="space-y-1.5">
                            <Label for="tips">Tips, Storage, or Variations</Label>
                            <Textarea id="tips" v-model="form.tips" rows="2" placeholder="Keeps in an airtight tin for up to 2 weeks..." />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-2">
                                <Label>Finished Dish Cover Photo</Label>
                                <div v-if="coverPreviewUrl" class="relative aspect-[16/10] overflow-hidden rounded-lg border border-border">
                                    <img :src="coverPreviewUrl" alt="Cover preview" class="h-full w-full object-cover" />
                                    <button
                                        type="button"
                                        class="absolute right-2 top-2 rounded-full bg-black/70 p-1.5 text-white hover:bg-destructive"
                                        @click="clearCover"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium"
                                    @change="onCoverChange"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label>Attach Additional Original Card Photo(s)</Label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    multiple
                                    class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium"
                                    @change="onNewOriginalsChange"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Keep scans of handwritten cards attached permanently.
                                </p>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="form.is_favorite" type="checkbox" class="h-4 w-4 rounded accent-primary" />
                            Mark as family favorite
                        </label>
                    </Card>

                    <div class="flex justify-end gap-3">
                        <Link :href="isEditing && recipe ? recipeRoutes.show.url(recipe.id) : recipeRoutes.index.url()">
                            <Button variant="outline">Cancel</Button>
                        </Link>
                        <Button type="submit" size="lg" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            {{ form.processing ? 'Saving...' : isEditing ? 'Save Changes' : 'Save to Cookbook' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <Dialog
            :open="bulkModalOpen"
            title="Paste Ingredients List"
            description="Paste one ingredient per line (e.g. '1 1/2 cups rolled oats')."
            @update:open="(v) => (bulkModalOpen = v)"
        >
            <div class="space-y-4">
                <Textarea v-model="bulkText" rows="8" placeholder="1 cup plain flour&#10;1 cup rolled oats&#10;125 g butter, melted&#10;2 tbsp golden syrup" />
                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="bulkModalOpen = false">Cancel</Button>
                    <Button @click="applyBulkIngredients">
                        <Upload class="h-4 w-4" />
                        Parse & Add Lines
                    </Button>
                </div>
            </div>
        </Dialog>
    </AppLayout>
</template>
