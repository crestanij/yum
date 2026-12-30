<script setup lang="ts">
import CategoryIcon from '@/components/CategoryIcon.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { CategoryItem, TagItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, X } from '@lucide/vue';
import * as categoryRoutes from '@routes/categories';
import * as recipeRoutes from '@routes/recipes';
import * as tagRoutes from '@routes/tags';
import { ref } from 'vue';

defineProps<{
    categories: CategoryItem[];
    tags: TagItem[];
}>();

const iconChoices = [
    'cookie',
    'cake-slice',
    'croissant',
    'ice-cream-bowl',
    'utensils',
    'egg-fried',
    'martini',
    'salad',
    'soup',
    'flame',
    'coffee',
    'pizza',
    'sandwich',
    'chef-hat',
];

const createForm = useForm({
    name: '',
    icon: 'utensils',
});

const editing = ref<CategoryItem | null>(null);
const editForm = useForm({
    name: '',
    icon: 'utensils',
    sort_order: 10,
});

function submitCreate() {
    createForm.post(categoryRoutes.store.url(), {
        onSuccess: () => createForm.reset(),
    });
}

function openEdit(cat: CategoryItem) {
    editing.value = cat;
    editForm.name = cat.name;
    editForm.icon = cat.icon;
    editForm.sort_order = cat.sort_order ?? 10;
}

function submitEdit() {
    if (!editing.value) return;
    editForm.put(categoryRoutes.update.url(editing.value.id), {
        onSuccess: () => (editing.value = null),
    });
}

function removeCategory(cat: CategoryItem) {
    if (!confirm(`Delete category "${cat.name}"? Recipes inside will become uncategorized.`)) return;
    router.delete(categoryRoutes.destroy.url(cat.id));
}

function removeTag(tag: TagItem) {
    if (!confirm(`Delete tag "#${tag.name}" from all recipes?`)) return;
    router.delete(tagRoutes.destroy.url(tag.id));
}
</script>

<template>
    <Head title="Categories & Tags" />
    <AppLayout title="Categories & Tags">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Categories & Tags</h1>
                <p class="text-sm text-muted-foreground">
                    Customize your primary recipe categories (Biscuits, Cakes, Bread, Mains, Cocktails, etc.) and manage freeform tags.
                </p>
            </div>

            <Card class="p-5">
                <h2 class="text-base font-semibold">Add Category</h2>
                <form class="mt-3 flex flex-col gap-3 sm:flex-row" @submit.prevent="submitCreate">
                    <Input v-model="createForm.name" placeholder="e.g. Slow Cooker, BBQ, Pies & Tarts" class="flex-1" required />
                    <select
                        v-model="createForm.icon"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option v-for="icon in iconChoices" :key="icon" :value="icon">{{ icon }}</option>
                    </select>
                    <Button type="submit" :disabled="createForm.processing">
                        <Plus class="h-4 w-4" />
                        Add Category
                    </Button>
                </form>
                <p v-if="createForm.errors.name" class="mt-1.5 text-xs text-destructive">{{ createForm.errors.name }}</p>
            </Card>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Card v-for="cat in categories" :key="cat.id" class="flex items-center justify-between p-4">
                    <Link
                        :href="recipeRoutes.index.url({ query: { category: cat.slug } })"
                        class="flex items-center gap-3 hover:underline"
                    >
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-secondary text-foreground">
                            <CategoryIcon :name="cat.icon" class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="font-semibold">{{ cat.name }}</div>
                            <div class="text-xs text-muted-foreground">{{ cat.recipes_count }} recipes</div>
                        </div>
                    </Link>
                    <div class="flex items-center gap-1">
                        <Button variant="ghost" size="icon" class="h-8 w-8" @click="openEdit(cat)">
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="h-8 w-8 text-muted-foreground hover:text-destructive"
                            @click="removeCategory(cat)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </Card>
            </div>

            <Card class="space-y-3 p-5">
                <h2 class="text-base font-semibold">Tags ({{ tags.length }})</h2>
                <p v-if="!tags.length" class="text-sm text-muted-foreground">
                    No tags yet. Add tags like #quick, #chocolate, or #christmas when creating or editing a recipe.
                </p>
                <div v-else class="flex flex-wrap gap-2">
                    <Badge v-for="tag in tags" :key="tag.id" variant="secondary" class="gap-1.5 py-1 pl-3 pr-1.5 text-xs">
                        <Link :href="recipeRoutes.index.url({ query: { tag: tag.slug } })" class="hover:underline">
                            #{{ tag.name }} ({{ tag.recipes_count }})
                        </Link>
                        <button
                            type="button"
                            class="rounded-full p-0.5 text-muted-foreground hover:bg-destructive/15 hover:text-destructive"
                            aria-label="Delete tag"
                            @click="removeTag(tag)"
                        >
                            <X class="h-3 w-3" />
                        </button>
                    </Badge>
                </div>
            </Card>
        </div>

        <Dialog :open="editing !== null" title="Edit Category" @update:open="(v) => !v && (editing = null)">
            <form class="space-y-4" @submit.prevent="submitEdit">
                <div class="space-y-1.5">
                    <Label for="edit_cat_name">Name</Label>
                    <Input id="edit_cat_name" v-model="editForm.name" required />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label for="edit_cat_icon">Icon</Label>
                        <select
                            id="edit_cat_icon"
                            v-model="editForm.icon"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option v-for="icon in iconChoices" :key="icon" :value="icon">{{ icon }}</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="edit_cat_sort">Sort Order</Label>
                        <Input id="edit_cat_sort" v-model="editForm.sort_order" type="number" min="0" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="editing = null">Cancel</Button>
                    <Button type="submit" :disabled="editForm.processing">Save</Button>
                </div>
            </form>
        </Dialog>
    </AppLayout>
</template>
