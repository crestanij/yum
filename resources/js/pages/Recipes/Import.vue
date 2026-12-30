<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AiStatus, SharedPageProps } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Camera, Globe, ImagePlus, Loader2, Sparkles, Upload, X } from '@lucide/vue';
import * as adminSettingRoutes from '@routes/admin/settings';
import * as importRoutes from '@routes/import';
import { computed, ref } from 'vue';

defineProps<{
    aiStatus: AiStatus;
}>();

const page = usePage<SharedPageProps>();
const isAdmin = computed(() => Boolean(page.props.auth.user?.is_admin));

const activeTab = ref<'photo' | 'url'>('photo');
const previews = ref<Array<{ file: File; url: string }>>([]);
const cameraInput = ref<HTMLInputElement | null>(null);
const galleryInput = ref<HTMLInputElement | null>(null);

const photoForm = useForm<{ photos: File[] }>({
    photos: [],
});

const urlForm = useForm({
    url: '',
});

function addFiles(files: FileList | null) {
    if (!files) return;
    for (const file of Array.from(files)) {
        if (previews.value.length >= 5) break;
        if (!file.type.startsWith('image/')) continue;
        previews.value.push({
            file,
            url: URL.createObjectURL(file),
        });
    }
    photoForm.photos = previews.value.map((p) => p.file);
}

function removePreview(index: number) {
    const removed = previews.value.splice(index, 1)[0];
    if (removed) URL.revokeObjectURL(removed.url);
    photoForm.photos = previews.value.map((p) => p.file);
}

function submitPhotos() {
    if (!photoForm.photos.length) return;
    photoForm.post(importRoutes.photos.url(), {
        forceFormData: true,
    });
}

function submitUrl() {
    urlForm.post(importRoutes.url.url());
}
</script>

<template>
    <Head title="Import Recipe" />
    <AppLayout title="Import Recipe">
        <div class="mx-auto max-w-2xl space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Import a Recipe</h1>
                    <p class="text-sm text-muted-foreground">
                        Snap a photo of a handwritten card, cookbook page, or screenshot—or paste a website link.
                    </p>
                </div>
                <Badge :variant="aiStatus.configured ? 'default' : 'secondary'">
                    <Sparkles class="h-3.5 w-3.5" />
                    {{ aiStatus.configured ? aiStatus.label : 'Manual Side-by-Side Mode' }}
                </Badge>
            </div>

            <!-- Mode Tabs -->
            <div class="grid grid-cols-2 gap-2 rounded-xl border border-border bg-muted/50 p-1">
                <button
                    type="button"
                    :class="[
                        'flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-medium transition-colors',
                        activeTab === 'photo' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground',
                    ]"
                    @click="activeTab = 'photo'"
                >
                    <Camera class="h-4 w-4" />
                    From Photo(s)
                </button>
                <button
                    type="button"
                    :class="[
                        'flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-medium transition-colors',
                        activeTab === 'url' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground',
                    ]"
                    @click="activeTab = 'url'"
                >
                    <Globe class="h-4 w-4" />
                    From Website URL
                </button>
            </div>

            <!-- Photo Import Tab -->
            <Card v-if="activeTab === 'photo'" class="space-y-5 p-6">
                <div
                    v-if="!aiStatus.configured"
                    class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-900 dark:text-amber-200"
                >
                    <strong>Automatic AI transcription isn't configured yet.</strong> You can still upload your photo right now—Yum will open it side-by-side so you can transcribe it easily and preserve the original card.
                    <Link
                        v-if="isAdmin"
                        :href="adminSettingRoutes.edit.url()"
                        class="ml-1 font-semibold underline underline-offset-4"
                    >
                        Configure Gemini / OpenAI / Ollama →
                    </Link>
                </div>

                <div class="space-y-2">
                    <Label>Recipe Photos (up to 5 pages or front & back of a card)</Label>
                    <input
                        ref="cameraInput"
                        type="file"
                        accept="image/*"
                        capture="environment"
                        class="hidden"
                        @change="(e) => addFiles((e.target as HTMLInputElement).files)"
                    />
                    <input
                        ref="galleryInput"
                        type="file"
                        accept="image/*"
                        multiple
                        class="hidden"
                        @change="(e) => addFiles((e.target as HTMLInputElement).files)"
                    />

                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            type="button"
                            class="flex min-h-28 flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border p-4 text-center transition-colors hover:border-primary hover:bg-accent/50"
                            @click="cameraInput?.click()"
                        >
                            <Camera class="h-6 w-6 text-amber-600 dark:text-amber-400" />
                            <span class="text-sm font-medium">Take Photo</span>
                            <span class="text-xs text-muted-foreground">Use phone camera directly</span>
                        </button>

                        <button
                            type="button"
                            class="flex min-h-28 flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border p-4 text-center transition-colors hover:border-primary hover:bg-accent/50"
                            @click="galleryInput?.click()"
                        >
                            <ImagePlus class="h-6 w-6 text-muted-foreground" />
                            <span class="text-sm font-medium">Upload from Gallery</span>
                            <span class="text-xs text-muted-foreground">Choose 1–5 JPG, PNG, or WebP photos</span>
                        </button>
                    </div>
                    <p v-if="photoForm.errors.photos" class="text-xs text-destructive">{{ photoForm.errors.photos }}</p>
                </div>

                <!-- Selected Photo Previews -->
                <div v-if="previews.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div
                        v-for="(item, idx) in previews"
                        :key="item.url"
                        class="relative aspect-[4/3] overflow-hidden rounded-lg border border-border bg-muted"
                    >
                        <img :src="item.url" :alt="`Photo ${idx + 1}`" class="h-full w-full object-cover" />
                        <span class="absolute bottom-1.5 left-1.5 rounded bg-black/70 px-1.5 py-0.5 text-[10px] font-medium text-white">
                            Page {{ idx + 1 }}
                        </span>
                        <button
                            type="button"
                            class="absolute right-1.5 top-1.5 inline-flex h-7 w-7 items-center justify-center rounded-full bg-black/70 text-white hover:bg-destructive"
                            aria-label="Remove photo"
                            @click="removePreview(idx)"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <Button
                    type="button"
                    class="w-full"
                    size="lg"
                    :disabled="!previews.length || photoForm.processing"
                    @click="submitPhotos"
                >
                    <Loader2 v-if="photoForm.processing" class="h-4 w-4 animate-spin" />
                    <Sparkles v-else-if="aiStatus.configured" class="h-4 w-4" />
                    <Upload v-else class="h-4 w-4" />
                    {{
                        photoForm.processing
                            ? aiStatus.configured
                                ? 'Reading handwriting & extracting recipe...'
                                : 'Uploading photos...'
                            : aiStatus.configured
                              ? 'Digitize Recipe with AI Vision'
                              : 'Continue to Side-by-Side Editor'
                    }}
                </Button>
            </Card>

            <!-- URL Import Tab -->
            <Card v-else class="space-y-5 p-6">
                <form class="space-y-4" @submit.prevent="submitUrl">
                    <div class="space-y-1.5">
                        <Label for="recipe_url">Recipe Webpage URL</Label>
                        <Input
                            id="recipe_url"
                            v-model="urlForm.url"
                            type="url"
                            placeholder="https://www.recipetineats.com/..."
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            Extracts clean ingredients and steps from Schema.org recipe cards (skipping the ads and blog story), with AI fallback if configured.
                        </p>
                        <p v-if="urlForm.errors.url" class="text-xs text-destructive">{{ urlForm.errors.url }}</p>
                    </div>

                    <Button type="submit" class="w-full" size="lg" :disabled="urlForm.processing">
                        <Loader2 v-if="urlForm.processing" class="h-4 w-4 animate-spin" />
                        <Globe v-else class="h-4 w-4" />
                        {{ urlForm.processing ? 'Fetching & parsing recipe...' : 'Import Recipe from URL' }}
                    </Button>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
