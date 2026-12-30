<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\RecipeExtraction\RecipeExtractionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly RecipeExtractionManager $extractionManager,
    ) {}

    public function edit(): Response
    {
        $resolved = $this->extractionManager->resolveConfig();

        return Inertia::render('Admin/Settings', [
            'settings' => [
                'provider' => $resolved['provider'],
                'gemini_model' => AppSetting::getValue('ai.gemini.model', (string) config('services.recipe_ai.gemini.model', 'gemini-2.5-flash')),
                'gemini_has_key' => (bool) (AppSetting::getValue('ai.gemini.api_key') ?: config('services.recipe_ai.gemini.api_key')),
                'openai_model' => AppSetting::getValue('ai.openai.model', (string) config('services.recipe_ai.openai.model', 'gpt-4o-mini')),
                'openai_base_url' => AppSetting::getValue('ai.openai.base_url', (string) config('services.recipe_ai.openai.base_url', 'https://api.openai.com/v1')),
                'openai_has_key' => (bool) (AppSetting::getValue('ai.openai.api_key') ?: config('services.recipe_ai.openai.api_key')),
                'ollama_model' => AppSetting::getValue('ai.ollama.model', (string) config('services.recipe_ai.ollama.model', 'qwen2.5vl:7b')),
                'ollama_base_url' => AppSetting::getValue('ai.ollama.base_url', (string) config('services.recipe_ai.ollama.base_url', 'http://host.docker.internal:11434/v1')),
                'ollama_has_key' => (bool) (AppSetting::getValue('ai.ollama.api_key') ?: config('services.recipe_ai.ollama.api_key')),
            ],
            'activeStatus' => $this->extractionManager->statusSummary(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'in:gemini,openai,ollama'],
            'gemini_model' => ['nullable', 'string', 'max:120'],
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'clear_gemini_key' => ['boolean'],
            'openai_model' => ['nullable', 'string', 'max:120'],
            'openai_base_url' => ['nullable', 'url', 'max:255'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'clear_openai_key' => ['boolean'],
            'ollama_model' => ['nullable', 'string', 'max:120'],
            'ollama_base_url' => ['nullable', 'url', 'max:255'],
            'ollama_api_key' => ['nullable', 'string', 'max:500'],
            'clear_ollama_key' => ['boolean'],
        ]);

        AppSetting::setValue('ai.provider', $validated['provider']);
        AppSetting::setValue('ai.gemini.model', $validated['gemini_model'] ?? null);
        AppSetting::setValue('ai.openai.model', $validated['openai_model'] ?? null);
        AppSetting::setValue('ai.openai.base_url', $validated['openai_base_url'] ?? null);
        AppSetting::setValue('ai.ollama.model', $validated['ollama_model'] ?? null);
        AppSetting::setValue('ai.ollama.base_url', $validated['ollama_base_url'] ?? null);

        if (! empty($validated['clear_gemini_key'])) {
            AppSetting::setValue('ai.gemini.api_key', null);
        } elseif (! empty($validated['gemini_api_key'])) {
            AppSetting::setValue('ai.gemini.api_key', trim($validated['gemini_api_key']), encrypt: true);
        }

        if (! empty($validated['clear_openai_key'])) {
            AppSetting::setValue('ai.openai.api_key', null);
        } elseif (! empty($validated['openai_api_key'])) {
            AppSetting::setValue('ai.openai.api_key', trim($validated['openai_api_key']), encrypt: true);
        }

        if (! empty($validated['clear_ollama_key'])) {
            AppSetting::setValue('ai.ollama.api_key', null);
        } elseif (! empty($validated['ollama_api_key'])) {
            AppSetting::setValue('ai.ollama.api_key', trim($validated['ollama_api_key']), encrypt: true);
        }

        return back()->with('success', 'AI Vision settings saved.');
    }
}
