<script setup lang="ts">
import CategoryIcon from '@/components/CategoryIcon.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import {
    convertStepTemperatures,
    formatIngredientDisplay,
    formatMinutes,
    formatOvenTemp,
    formatQuantity,
    type UnitSystem,
} from '@/lib/recipeUnits';
import type { RecipeIngredient, RecipeStep } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Check, ChefHat, Clock, Flame, Printer, UserRound, Utensils } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    recipe: {
        id: number;
        title: string;
        description: string | null;
        category: { name: string; icon: string } | null;
        source: { name: string; type: string } | null;
        source_note: string | null;
        source_url: string | null;
        tags: string[];
        prep_minutes: number | null;
        cook_minutes: number | null;
        total_minutes: number | null;
        servings: number | null;
        servings_unit: string | null;
        oven_temp_c: number | null;
        ingredients: RecipeIngredient[];
        steps: RecipeStep[];
        tips: string | null;
        cover_url: string | null;
    };
}>();

const scale = ref(1);
const unitSystem = ref<UnitSystem>('original');
const checked = ref<Record<number, boolean>>({});

const servingsLabel = computed(() => {
    if (!props.recipe.servings) return null;
    const qty = formatQuantity(props.recipe.servings * scale.value);
    return props.recipe.servings_unit ? `${qty} ${props.recipe.servings_unit}` : `${qty} servings`;
});

const ovenLabel = computed(() => formatOvenTemp(props.recipe.oven_temp_c, unitSystem.value));

function printPage() {
    window.print();
}
</script>

<template>
    <Head :title="recipe.title" />
    <div class="min-h-dvh bg-background px-4 py-6 text-foreground">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="no-print flex items-center justify-between">
                <div class="flex items-center gap-2 font-bold">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-600 text-white">
                        <ChefHat class="h-4 w-4" />
                    </span>
                    <span>Yum Recipe Card</span>
                </div>
                <Button variant="outline" size="sm" @click="printPage">
                    <Printer class="h-4 w-4" />
                    Print Card
                </Button>
            </div>

            <Card class="overflow-hidden">
                <div v-if="recipe.cover_url" class="aspect-[16/7] max-h-72 w-full overflow-hidden bg-muted">
                    <img :src="recipe.cover_url" :alt="recipe.title" class="h-full w-full object-cover" />
                </div>
                <div class="space-y-4 p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge v-if="recipe.category" variant="secondary">
                            <CategoryIcon :name="recipe.category.icon" class="h-3.5 w-3.5" />
                            {{ recipe.category.name }}
                        </Badge>
                        <span
                            v-if="recipe.source"
                            class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-0.5 text-xs font-semibold text-amber-800 dark:text-amber-300"
                        >
                            <UserRound class="h-3 w-3" />
                            From: {{ recipe.source.name }}
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ recipe.title }}</h1>
                    <p v-if="recipe.description" class="text-sm text-muted-foreground">{{ recipe.description }}</p>
                    <p v-if="recipe.source_note" class="rounded-lg bg-muted/50 px-3.5 py-2.5 text-sm italic">
                        “{{ recipe.source_note }}”
                    </p>

                    <div class="flex flex-wrap gap-5 border-t border-border pt-4 text-sm">
                        <span v-if="recipe.prep_minutes" class="inline-flex items-center gap-1.5">
                            <Clock class="h-4 w-4 text-muted-foreground" /> Prep {{ formatMinutes(recipe.prep_minutes) }}
                        </span>
                        <span v-if="recipe.cook_minutes" class="inline-flex items-center gap-1.5">
                            <Clock class="h-4 w-4 text-muted-foreground" /> Cook {{ formatMinutes(recipe.cook_minutes) }}
                        </span>
                        <span v-if="servingsLabel" class="inline-flex items-center gap-1.5">
                            <Utensils class="h-4 w-4 text-muted-foreground" /> {{ servingsLabel }}
                        </span>
                        <span v-if="ovenLabel" class="inline-flex items-center gap-1.5">
                            <Flame class="h-4 w-4 text-amber-600" /> {{ ovenLabel }}
                        </span>
                    </div>
                </div>
            </Card>

            <div class="no-print flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card px-4 py-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-muted-foreground">Scale:</span>
                    <button
                        v-for="m in [0.5, 1, 2, 3]"
                        :key="m"
                        type="button"
                        :class="[
                            'rounded border px-2 py-1 text-xs font-semibold',
                            scale === m ? 'border-primary bg-primary text-primary-foreground' : 'border-border',
                        ]"
                        @click="scale = m"
                    >
                        {{ m }}×
                    </button>
                </div>
                <div class="flex items-center gap-1">
                    <button
                        v-for="sys in (['original', 'metric', 'imperial'] as UnitSystem[])"
                        :key="sys"
                        type="button"
                        :class="[
                            'rounded px-2.5 py-1 text-xs font-medium capitalize',
                            unitSystem === sys ? 'bg-primary text-primary-foreground' : 'text-muted-foreground',
                        ]"
                        @click="unitSystem = sys"
                    >
                        {{ sys }}
                    </button>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-12">
                <Card class="p-5 md:col-span-5">
                    <h2 class="text-lg font-semibold">Ingredients</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li
                            v-for="(ing, idx) in recipe.ingredients"
                            :key="idx"
                            class="flex cursor-pointer items-start gap-2"
                            @click="checked[idx] = !checked[idx]"
                        >
                            <span
                                :class="[
                                    'no-print mt-0.5 flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded border',
                                    checked[idx] ? 'border-primary bg-primary text-primary-foreground' : 'border-input',
                                ]"
                            >
                                <Check v-if="checked[idx]" class="h-3 w-3" />
                            </span>
                            <span :class="checked[idx] ? 'line-through opacity-50' : ''">
                                <strong>
                                    {{ formatIngredientDisplay(ing, scale, unitSystem).quantityLabel }}
                                    {{ formatIngredientDisplay(ing, scale, unitSystem).unitLabel }}
                                </strong>
                                {{ ing.name }}<span v-if="ing.note" class="text-muted-foreground">, {{ ing.note }}</span>
                            </span>
                        </li>
                    </ul>
                </Card>

                <Card class="p-5 md:col-span-7">
                    <h2 class="text-lg font-semibold">Method</h2>
                    <ol class="mt-3 space-y-3 text-sm leading-relaxed">
                        <li v-for="(step, idx) in recipe.steps" :key="idx" class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                                {{ idx + 1 }}
                            </span>
                            <p>{{ convertStepTemperatures(step.instruction, unitSystem) }}</p>
                        </li>
                    </ol>
                    <div v-if="recipe.tips" class="mt-5 rounded-lg bg-muted/50 p-3.5 text-sm">
                        <strong class="text-xs uppercase text-muted-foreground">Tips</strong>
                        <p class="mt-1 whitespace-pre-line">{{ recipe.tips }}</p>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
