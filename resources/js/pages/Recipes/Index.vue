<script setup lang="ts">
import CategoryIcon from '@/components/CategoryIcon.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMinutes } from '@/lib/recipeUnits';
import type { CategoryItem, RecipeCard, SourceItem, TagItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Camera,
    Clock,
    Dices,
    Heart,
    Image as ImageIcon,
    Plus,
    Search,
    Star,
    UserRound,
    X,
} from '@lucide/vue';
import * as importRoutes from '@routes/import';
import * as recipeRoutes from '@routes/recipes';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    recipes: RecipeCard[];
    totalRecipesCount: number;
    categories: CategoryItem[];
    sources: SourceItem[];
    tags: TagItem[];
    filters: {
        q: string;
        category: string;
        source: string;
        tag: string;
        favorite: boolean;
        max_time: number | null;
        sort: string;
    };
}>();

const search = ref(props.filters.q);
const selectedCategory = ref(props.filters.category);
const selectedSource = ref(props.filters.source);
const selectedTag = ref(props.filters.tag);
const favoriteOnly = ref(props.filters.favorite);
const maxTime = ref<string>(props.filters.max_time ? String(props.filters.max_time) : '');
const sortBy = ref(props.filters.sort || 'newest');

let debounceHandle: ReturnType<typeof setTimeout> | null = null;

function applyFilters() {
    const query: Record<string, string | number | boolean> = {};
    if (search.value.trim()) query.q = search.value.trim();
    if (selectedCategory.value) query.category = selectedCategory.value;
    if (selectedSource.value) query.source = selectedSource.value;
    if (selectedTag.value) query.tag = selectedTag.value;
    if (favoriteOnly.value) query.favorite = 1;
    if (maxTime.value) query.max_time = Number(maxTime.value);
    if (sortBy.value && sortBy.value !== 'newest') query.sort = sortBy.value;

    router.get(recipeRoutes.index.url({ query }), {}, { preserveState: true, preserveScroll: true, replace: true });
}

watch(search, () => {
    if (debounceHandle) clearTimeout(debounceHandle);
    debounceHandle = setTimeout(applyFilters, 260);
});

watch([selectedCategory, selectedSource, selectedTag, favoriteOnly, maxTime, sortBy], () => {
    applyFilters();
});

const hasActiveFilters = computed(
    () =>
        Boolean(
            search.value.trim() ||
                selectedCategory.value ||
                selectedSource.value ||
                selectedTag.value ||
                favoriteOnly.value ||
                maxTime.value,
        ),
);

function clearFilters() {
    search.value = '';
    selectedCategory.value = '';
    selectedSource.value = '';
    selectedTag.value = '';
    favoriteOnly.value = false;
    maxTime.value = '';
    sortBy.value = 'newest';
    router.get(recipeRoutes.index.url(), {}, { preserveState: true, replace: true });
}

function toggleFavorite(recipe: RecipeCard) {
    router.post(recipeRoutes.favorite.url(recipe.id), {}, { preserveScroll: true });
}

function filterBySource(slug: string) {
    selectedSource.value = selectedSource.value === slug ? '' : slug;
}

function surpriseMe() {
    const query = selectedCategory.value ? { category: selectedCategory.value } : undefined;
    router.get(recipeRoutes.random.url(query ? { query } : undefined));
}
</script>

<template>
    <Head title="Cookbook" />
    <AppLayout title="Cookbook">
        <div class="space-y-5">
            <!-- Header Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Family Cookbook</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ totalRecipesCount === 0 ? 'Start by scanning a handwritten card or adding a recipe' : `${recipes.length} of ${totalRecipesCount} recipes` }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button v-if="totalRecipesCount > 1" variant="outline" size="sm" @click="surpriseMe">
                        <Dices class="h-4 w-4" />
                        Surprise Me
                    </Button>
                    <Link :href="importRoutes.index.url()">
                        <Button variant="outline" size="sm">
                            <Camera class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            Scan Photo / URL
                        </Button>
                    </Link>
                    <Link :href="recipeRoutes.create.url()">
                        <Button size="sm">
                            <Plus class="h-4 w-4" />
                            New Recipe
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- Search & Filter Controls -->
            <div class="space-y-3">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search recipes, ingredients, tags, or who it came from (e.g. Nana, chocolate, banana)..."
                            class="pl-9 pr-9"
                        />
                        <button
                            v-if="search"
                            type="button"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-muted-foreground hover:text-foreground"
                            aria-label="Clear search"
                            @click="search = ''"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model="selectedSource"
                            aria-label="Filter by source"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="">From: Anyone</option>
                            <option v-for="src in sources" :key="src.id" :value="src.slug">
                                {{ src.name }} ({{ src.recipes_count }})
                            </option>
                        </select>

                        <select
                            v-model="selectedTag"
                            aria-label="Filter by tag"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="">Tag: Any</option>
                            <option v-for="t in tags" :key="t.id" :value="t.slug">
                                #{{ t.name }} ({{ t.recipes_count }})
                            </option>
                        </select>

                        <select
                            v-model="maxTime"
                            aria-label="Max cooking time"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="">Any time</option>
                            <option value="20">Under 20m</option>
                            <option value="30">Under 30m</option>
                            <option value="60">Under 1h</option>
                        </select>

                        <select
                            v-model="sortBy"
                            aria-label="Sort recipes"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="newest">Newest</option>
                            <option value="alpha">A – Z</option>
                            <option value="quickest">Quickest</option>
                            <option value="rating">Top Rated</option>
                            <option value="cooked">Recently Cooked</option>
                        </select>

                        <Button
                            :variant="favoriteOnly ? 'default' : 'outline'"
                            size="sm"
                            class="min-h-10"
                            @click="favoriteOnly = !favoriteOnly"
                        >
                            <Heart :class="['h-4 w-4', favoriteOnly ? 'fill-current' : '']" />
                            Favorites
                        </Button>
                    </div>
                </div>

                <!-- Scrollable Category Pills -->
                <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        :class="[
                            'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors',
                            selectedCategory === ''
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-background text-foreground hover:bg-accent',
                        ]"
                        @click="selectedCategory = ''"
                    >
                        All Categories
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        :class="[
                            'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors',
                            selectedCategory === cat.slug
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-background text-foreground hover:bg-accent',
                        ]"
                        @click="selectedCategory = selectedCategory === cat.slug ? '' : cat.slug"
                    >
                        <CategoryIcon :name="cat.icon" class="h-3.5 w-3.5" />
                        <span>{{ cat.name }}</span>
                        <span v-if="cat.recipes_count" class="opacity-70">{{ cat.recipes_count }}</span>
                    </button>
                </div>

                <div v-if="hasActiveFilters" class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span>Filtering active</span>
                    <button type="button" class="font-medium text-foreground underline underline-offset-4" @click="clearFilters">
                        Clear all filters
                    </button>
                </div>
            </div>

            <!-- Empty State -->
            <Card v-if="recipes.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400">
                    <Camera class="h-7 w-7" />
                </div>
                <h2 class="mt-4 text-lg font-semibold">
                    {{ totalRecipesCount === 0 ? 'Your recipe tin is empty!' : 'No recipes match those filters' }}
                </h2>
                <p class="mt-1 max-w-md text-sm text-muted-foreground">
                    {{
                        totalRecipesCount === 0
                            ? 'Snap a photo of a handwritten card from family or friends, import a link, or type your first favourite.'
                            : 'Try broadening your search or clearing one of the active filters.'
                    }}
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <Button v-if="hasActiveFilters" variant="outline" @click="clearFilters">Clear Filters</Button>
                    <Link :href="importRoutes.index.url()">
                        <Button>
                            <Camera class="h-4 w-4" />
                            Scan a Recipe Photo
                        </Button>
                    </Link>
                    <Link :href="recipeRoutes.create.url()">
                        <Button variant="outline">
                            <Plus class="h-4 w-4" />
                            Write Recipe Manually
                        </Button>
                    </Link>
                </div>
            </Card>

            <!-- Recipe Card Grid -->
            <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="recipe in recipes"
                    :key="recipe.id"
                    class="group flex flex-col overflow-hidden transition-shadow hover:shadow-md"
                >
                    <Link :href="recipeRoutes.show.url(recipe.id)" class="relative block aspect-[16/10] w-full overflow-hidden bg-muted">
                        <img
                            v-if="recipe.cover_url"
                            :src="recipe.cover_url"
                            :alt="recipe.title"
                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                            loading="lazy"
                        />
                        <div
                            v-else
                            class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-amber-50 to-orange-100/60 text-amber-700/70 dark:from-neutral-800 dark:to-neutral-900 dark:text-amber-400/70"
                        >
                            <CategoryIcon :name="recipe.category?.icon" class="h-9 w-9" />
                            <span class="text-xs font-medium">{{ recipe.category?.name || 'Recipe' }}</span>
                        </div>

                        <div class="absolute left-2.5 top-2.5 flex flex-wrap gap-1.5">
                            <span
                                v-if="recipe.category"
                                class="inline-flex items-center gap-1 rounded-full bg-background/90 px-2.5 py-0.5 text-[11px] font-medium text-foreground shadow-xs"
                            >
                                <CategoryIcon :name="recipe.category.icon" class="h-3 w-3" />
                                {{ recipe.category.name }}
                            </span>
                        </div>

                        <button
                            type="button"
                            class="absolute right-2.5 top-2.5 inline-flex h-9 w-9 items-center justify-center rounded-full bg-background/90 text-foreground shadow-xs transition-transform active:scale-95"
                            :aria-label="recipe.is_favorite ? 'Remove favorite' : 'Add favorite'"
                            @click.prevent.stop="toggleFavorite(recipe)"
                        >
                            <Heart :class="['h-4 w-4', recipe.is_favorite ? 'fill-rose-500 text-rose-500' : 'text-muted-foreground']" />
                        </button>
                    </Link>

                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <Link :href="recipeRoutes.show.url(recipe.id)" class="hover:underline">
                                <h2 class="line-clamp-2 text-base font-semibold leading-snug">{{ recipe.title }}</h2>
                            </Link>
                        </div>

                        <p v-if="recipe.description" class="mt-1 line-clamp-2 text-xs text-muted-foreground">
                            {{ recipe.description }}
                        </p>

                        <!-- Provenance / Source Tag -->
                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <button
                                v-if="recipe.source"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-medium text-amber-800 hover:bg-amber-500/20 dark:text-amber-300"
                                @click="filterBySource(recipe.source.slug)"
                            >
                                <UserRound class="h-3 w-3" />
                                From: {{ recipe.source.name }}
                            </button>

                            <Badge
                                v-for="t in recipe.tags.slice(0, 3)"
                                :key="t.id"
                                variant="secondary"
                                class="cursor-pointer text-[11px]"
                                @click="selectedTag = selectedTag === t.slug ? '' : t.slug"
                            >
                                #{{ t.name }}
                            </Badge>
                        </div>

                        <div class="mt-auto flex items-center justify-between border-t border-border pt-3 text-xs text-muted-foreground mt-4">
                            <div class="flex items-center gap-3">
                                <span v-if="recipe.total_minutes" class="inline-flex items-center gap-1">
                                    <Clock class="h-3.5 w-3.5" />
                                    {{ formatMinutes(recipe.total_minutes) }}
                                </span>
                                <span v-if="recipe.avg_rating" class="inline-flex items-center gap-0.5 text-amber-600 dark:text-amber-400">
                                    <Star class="h-3.5 w-3.5 fill-current" />
                                    {{ recipe.avg_rating }}
                                </span>
                                <span v-if="recipe.photos_count > 0" class="inline-flex items-center gap-1" title="Original recipe card saved">
                                    <ImageIcon class="h-3.5 w-3.5" />
                                    {{ recipe.photos_count }}
                                </span>
                            </div>
                            <span v-if="recipe.logs_count > 0">Made {{ recipe.logs_count }}×</span>
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
