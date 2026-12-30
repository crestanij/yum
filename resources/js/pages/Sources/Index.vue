<script setup lang="ts">
import EChart from '@/components/EChart.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SourceItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Globe, Heart, Pencil, Plus, Trash2, UserRound, Users } from '@lucide/vue';
import * as recipeRoutes from '@routes/recipes';
import * as sourceRoutes from '@routes/sources';
import type { EChartsCoreOption } from 'echarts/core';
import { computed, ref } from 'vue';

interface ChartPoint {
    name: string;
    count: number;
    slug: string;
}

const props = defineProps<{
    sources: SourceItem[];
    charts: {
        categories: ChartPoint[];
        contributors: ChartPoint[];
    };
}>();

const createForm = useForm({
    name: '',
    type: 'family' as SourceItem['type'],
    notes: '',
});

const editing = ref<SourceItem | null>(null);
const editForm = useForm({
    name: '',
    type: 'family' as SourceItem['type'],
    notes: '',
});

function submitCreate() {
    createForm.post(sourceRoutes.store.url(), {
        onSuccess: () => createForm.reset(),
    });
}

function openEdit(source: SourceItem) {
    editing.value = source;
    editForm.name = source.name;
    editForm.type = source.type;
    editForm.notes = source.notes ?? '';
}

function submitEdit() {
    if (!editing.value) return;
    editForm.put(sourceRoutes.update.url(editing.value.id), {
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function deleteSource(source: SourceItem) {
    if (!confirm(`Remove "${source.name}"? Recipes linked to them will stay in your cookbook.`)) return;
    router.delete(sourceRoutes.destroy.url(source.id));
}

const contributorChartOption = computed<EChartsCoreOption>(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 16, right: 20, top: 12, bottom: 16, containLabel: true },
    xAxis: { type: 'value', minInterval: 1 },
    yAxis: {
        type: 'category',
        inverse: true,
        data: props.charts.contributors.map((c) => c.name),
    },
    series: [
        {
            name: 'Recipes',
            type: 'bar',
            barMaxWidth: 22,
            itemStyle: { color: '#d97706', borderRadius: [0, 6, 6, 0] },
            data: props.charts.contributors.map((c) => c.count),
        },
    ],
}));

const categoryChartOption = computed<EChartsCoreOption>(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 16, right: 20, top: 12, bottom: 16, containLabel: true },
    xAxis: { type: 'value', minInterval: 1 },
    yAxis: {
        type: 'category',
        inverse: true,
        data: props.charts.categories.map((c) => c.name),
    },
    series: [
        {
            name: 'Recipes',
            type: 'bar',
            barMaxWidth: 22,
            itemStyle: { color: '#0d9488', borderRadius: [0, 6, 6, 0] },
            data: props.charts.categories.map((c) => c.count),
        },
    ],
}));

function onContributorClick(params: unknown) {
    const idx = (params as { dataIndex?: number })?.dataIndex;
    if (typeof idx === 'number' && props.charts.contributors[idx]) {
        router.get(recipeRoutes.index.url({ query: { source: props.charts.contributors[idx].slug } }));
    }
}

function onCategoryClick(params: unknown) {
    const idx = (params as { dataIndex?: number })?.dataIndex;
    if (typeof idx === 'number' && props.charts.categories[idx]) {
        router.get(recipeRoutes.index.url({ query: { category: props.charts.categories[idx].slug } }));
    }
}

const typeLabels: Record<SourceItem['type'], string> = {
    family: 'Family',
    friend: 'Friend',
    book: 'Cookbook',
    website: 'Website',
    original: 'My Own',
};
</script>

<template>
    <Head title="People & Sources" />
    <AppLayout title="People & Sources">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">People & Recipe Sources</h1>
                <p class="text-sm text-muted-foreground">
                    Browse recipes by the family members, friends, and cookbooks they came from. Click any person to view their mini-cookbook.
                </p>
            </div>

            <!-- ECharts 6 Visual Breakdown -->
            <div v-if="charts.contributors.length || charts.categories.length" class="grid gap-4 lg:grid-cols-2">
                <Card v-if="charts.contributors.length" class="min-w-0 p-5">
                    <h2 class="text-sm font-semibold">Top Recipe Contributors</h2>
                    <p class="mb-2 text-xs text-muted-foreground">Click a bar to filter by that person</p>
                    <EChart :option="contributorChartOption" height="240px" @chart-click="onContributorClick" />
                </Card>

                <Card v-if="charts.categories.length" class="min-w-0 p-5">
                    <h2 class="text-sm font-semibold">Recipes by Category</h2>
                    <p class="mb-2 text-xs text-muted-foreground">Click a bar to filter by category</p>
                    <EChart :option="categoryChartOption" height="240px" @chart-click="onCategoryClick" />
                </Card>
            </div>

            <!-- Add Source -->
            <Card class="p-5">
                <h2 class="text-base font-semibold">Add a Person or Source</h2>
                <form class="mt-3 grid gap-3 sm:grid-cols-4" @submit.prevent="submitCreate">
                    <div class="sm:col-span-2">
                        <Input v-model="createForm.name" placeholder="e.g. Nana Mary, Aunty Sue, Edmonds Cookbook" required />
                        <p v-if="createForm.errors.name" class="mt-1 text-xs text-destructive">{{ createForm.errors.name }}</p>
                    </div>
                    <select
                        v-model="createForm.type"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    >
                        <option value="family">Family</option>
                        <option value="friend">Friend</option>
                        <option value="book">Cookbook / Magazine</option>
                        <option value="website">Website</option>
                        <option value="original">My Own</option>
                    </select>
                    <Button type="submit" :disabled="createForm.processing">
                        <Plus class="h-4 w-4" />
                        Add Source
                    </Button>
                </form>
            </Card>

            <!-- Sources Grid -->
            <div v-if="!sources.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted-foreground">
                No people or sources yet. Sources are also created automatically whenever you tag "From" on a recipe!
            </div>

            <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Card v-for="s in sources" :key="s.id" class="flex flex-col justify-between p-4">
                    <div class="flex items-start justify-between gap-2">
                        <Link
                            :href="recipeRoutes.index.url({ query: { source: s.slug } })"
                            class="group flex items-start gap-3"
                        >
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                <Heart v-if="s.type === 'family'" class="h-4.5 w-4.5" />
                                <Users v-else-if="s.type === 'friend'" class="h-4.5 w-4.5" />
                                <BookOpen v-else-if="s.type === 'book'" class="h-4.5 w-4.5" />
                                <Globe v-else-if="s.type === 'website'" class="h-4.5 w-4.5" />
                                <UserRound v-else class="h-4.5 w-4.5" />
                            </div>
                            <div>
                                <div class="font-semibold group-hover:underline">{{ s.name }}</div>
                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <Badge variant="secondary" class="text-[11px]">{{ typeLabels[s.type] }}</Badge>
                                    <span class="text-xs text-muted-foreground">{{ s.recipes_count }} recipes</span>
                                </div>
                            </div>
                        </Link>
                        <div class="flex items-center gap-1">
                            <Button variant="ghost" size="icon" class="h-8 w-8" @click="openEdit(s)">
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-muted-foreground hover:text-destructive"
                                @click="deleteSource(s)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </div>
                    <p v-if="s.notes" class="mt-2.5 text-xs text-muted-foreground">{{ s.notes }}</p>
                </Card>
            </div>
        </div>

        <Dialog :open="editing !== null" title="Edit Source" @update:open="(v) => !v && (editing = null)">
            <form class="space-y-4" @submit.prevent="submitEdit">
                <div class="space-y-1.5">
                    <Label for="edit_source_name">Name</Label>
                    <Input id="edit_source_name" v-model="editForm.name" required />
                </div>
                <div class="space-y-1.5">
                    <Label for="edit_source_type">Type</Label>
                    <select
                        id="edit_source_type"
                        v-model="editForm.type"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="family">Family</option>
                        <option value="friend">Friend</option>
                        <option value="book">Cookbook / Magazine</option>
                        <option value="website">Website</option>
                        <option value="original">My Own</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="edit_source_notes">Notes</Label>
                    <Textarea id="edit_source_notes" v-model="editForm.notes" rows="2" />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="editing = null">Cancel</Button>
                    <Button type="submit" :disabled="editForm.processing">Save</Button>
                </div>
            </form>
        </Dialog>
    </AppLayout>
</template>
