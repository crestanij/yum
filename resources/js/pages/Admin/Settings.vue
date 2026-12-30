<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AiStatus } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Save, Sparkles } from '@lucide/vue';
import * as adminSettingRoutes from '@routes/admin/settings';

const props = defineProps<{
    settings: {
        provider: 'gemini' | 'openai' | 'ollama';
        gemini_model: string;
        gemini_has_key: boolean;
        openai_model: string;
        openai_base_url: string;
        openai_has_key: boolean;
        ollama_model: string;
        ollama_base_url: string;
        ollama_has_key: boolean;
    };
    activeStatus: AiStatus;
}>();

const form = useForm({
    provider: props.settings.provider,
    gemini_model: props.settings.gemini_model,
    gemini_api_key: '',
    clear_gemini_key: false,
    openai_model: props.settings.openai_model,
    openai_base_url: props.settings.openai_base_url,
    openai_api_key: '',
    clear_openai_key: false,
    ollama_model: props.settings.ollama_model,
    ollama_base_url: props.settings.ollama_base_url,
    ollama_api_key: '',
    clear_ollama_key: false,
});

function submit() {
    form.put(adminSettingRoutes.update.url(), {
        onSuccess: () => {
            form.gemini_api_key = '';
            form.openai_api_key = '';
            form.ollama_api_key = '';
            form.clear_gemini_key = false;
            form.clear_openai_key = false;
            form.clear_ollama_key = false;
        },
    });
}
</script>

<template>
    <Head title="Admin · AI Vision" />
    <AppLayout title="Admin">
        <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Photo-to-Recipe AI Vision</h1>
                    <p class="text-sm text-muted-foreground">
                        Configure which vision model transcribes handwritten cards & cookbook photos into digital recipes. API keys are encrypted at rest.
                    </p>
                </div>
                <Badge :variant="activeStatus.configured ? 'default' : 'secondary'">
                    <CheckCircle2 v-if="activeStatus.configured" class="h-3.5 w-3.5" />
                    <Sparkles v-else class="h-3.5 w-3.5" />
                    {{ activeStatus.configured ? `${activeStatus.label} Active` : 'Manual Fallback Mode' }}
                </Badge>
            </div>

            <form class="space-y-6" @submit.prevent="submit">
                <Card class="p-6">
                    <h2 class="text-base font-semibold">Active Provider</h2>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="opt in [
                                { id: 'gemini', title: 'Google Gemini', desc: 'Best for handwritten cursive; generous free tier' },
                                { id: 'openai', title: 'OpenAI Vision', desc: 'GPT-4o / GPT-4o-mini or compatible API' },
                                { id: 'ollama', title: 'Local Ollama', desc: 'Self-hosted vision model on your LAN' },
                            ]"
                            :key="opt.id"
                            type="button"
                            :class="[
                                'rounded-xl border p-4 text-left transition-colors',
                                form.provider === opt.id
                                    ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                    : 'border-border hover:bg-accent/50',
                            ]"
                            @click="form.provider = opt.id as 'gemini' | 'openai' | 'ollama'"
                        >
                            <div class="font-semibold">{{ opt.title }}</div>
                            <p class="mt-1 text-xs text-muted-foreground">{{ opt.desc }}</p>
                        </button>
                    </div>
                </Card>

                <Card v-if="form.provider === 'gemini'" class="space-y-4 p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">Google Gemini Settings</h2>
                        <Badge v-if="settings.gemini_has_key" variant="secondary">API key saved</Badge>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="gemini_model">Model</Label>
                        <Input id="gemini_model" v-model="form.gemini_model" placeholder="gemini-2.5-flash" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="gemini_key">Gemini API Key</Label>
                        <Input
                            id="gemini_key"
                            v-model="form.gemini_api_key"
                            type="password"
                            :placeholder="settings.gemini_has_key ? 'Leave blank to keep existing key' : 'AIza...'"
                        />
                        <label v-if="settings.gemini_has_key" class="flex items-center gap-2 pt-1 text-xs text-muted-foreground">
                            <input v-model="form.clear_gemini_key" type="checkbox" class="h-3.5 w-3.5 accent-destructive" />
                            Clear saved database key (falls back to .env if set)
                        </label>
                    </div>
                </Card>

                <Card v-if="form.provider === 'openai'" class="space-y-4 p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">OpenAI Vision Settings</h2>
                        <Badge v-if="settings.openai_has_key" variant="secondary">API key saved</Badge>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="openai_model">Model</Label>
                            <Input id="openai_model" v-model="form.openai_model" placeholder="gpt-4o-mini" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="openai_base_url">API Base URL</Label>
                            <Input id="openai_base_url" v-model="form.openai_base_url" placeholder="https://api.openai.com/v1" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="openai_key">OpenAI API Key</Label>
                        <Input
                            id="openai_key"
                            v-model="form.openai_api_key"
                            type="password"
                            :placeholder="settings.openai_has_key ? 'Leave blank to keep existing key' : 'sk-...'"
                        />
                        <label v-if="settings.openai_has_key" class="flex items-center gap-2 pt-1 text-xs text-muted-foreground">
                            <input v-model="form.clear_openai_key" type="checkbox" class="h-3.5 w-3.5 accent-destructive" />
                            Clear saved database key
                        </label>
                    </div>
                </Card>

                <Card v-if="form.provider === 'ollama'" class="space-y-4 p-6">
                    <h2 class="text-base font-semibold">Local Ollama / OpenAI-Compatible Vision</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="ollama_base_url">Endpoint Base URL</Label>
                            <Input id="ollama_base_url" v-model="form.ollama_base_url" placeholder="http://host.docker.internal:11434/v1" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="ollama_model">Vision Model</Label>
                            <Input id="ollama_model" v-model="form.ollama_model" placeholder="qwen2.5vl:7b" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="ollama_key">Optional Bearer Token</Label>
                        <Input id="ollama_key" v-model="form.ollama_api_key" type="password" placeholder="Usually blank for Ollama" />
                    </div>
                </Card>

                <div class="flex justify-end">
                    <Button type="submit" :disabled="form.processing">
                        <Save class="h-4 w-4" />
                        Save AI Settings
                    </Button>
                </div>
            </form>
        </div>
        </AdminLayout>
    </AppLayout>
</template>
