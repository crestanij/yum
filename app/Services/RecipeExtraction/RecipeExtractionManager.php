<?php

namespace App\Services\RecipeExtraction;

use App\Models\AppSetting;
use App\Models\Category;
use App\Services\RecipeImageService;
use Throwable;

class RecipeExtractionManager
{
    public function __construct(
        private readonly RecipeImageService $images,
    ) {}

    /**
     * @return array{provider: string, model: string, base_url: string, has_api_key: bool, configured: bool, label: string}
     */
    public function resolveConfig(): array
    {
        $provider = AppSetting::getValue('ai.provider', (string) config('services.recipe_ai.provider', 'gemini')) ?: 'gemini';
        if (! in_array($provider, ['gemini', 'openai', 'ollama'], true)) {
            $provider = 'gemini';
        }

        $defaultModel = (string) config("services.recipe_ai.{$provider}.model", match ($provider) {
            'openai' => 'gpt-4o-mini',
            'ollama' => 'qwen2.5vl:7b',
            default => 'gemini-2.5-flash',
        });

        $defaultBaseUrl = (string) config("services.recipe_ai.{$provider}.base_url", match ($provider) {
            'openai' => 'https://api.openai.com/v1',
            'ollama' => 'http://host.docker.internal:11434/v1',
            default => 'https://generativelanguage.googleapis.com/v1beta',
        });

        $envKey = (string) config("services.recipe_ai.{$provider}.api_key", '');
        $dbKey = AppSetting::getValue("ai.{$provider}.api_key");
        $apiKey = ($dbKey !== null && $dbKey !== '') ? $dbKey : ($envKey !== '' ? $envKey : null);

        $model = AppSetting::getValue("ai.{$provider}.model", $defaultModel) ?: $defaultModel;
        $baseUrl = AppSetting::getValue("ai.{$provider}.base_url", $defaultBaseUrl) ?: $defaultBaseUrl;

        $configured = $provider === 'ollama'
            ? trim($baseUrl) !== '' && trim($model) !== ''
            : $apiKey !== null && trim($apiKey) !== '';

        $label = match ($provider) {
            'openai' => 'OpenAI Vision',
            'ollama' => 'Local Ollama Vision',
            default => 'Google Gemini Vision',
        };

        return [
            'provider' => $provider,
            'model' => $model,
            'base_url' => $baseUrl,
            'api_key' => $apiKey,
            'has_api_key' => $apiKey !== null && trim($apiKey) !== '',
            'configured' => $configured,
            'label' => $label,
        ];
    }

    /**
     * @return array{provider: string, model: string, configured: bool, label: string}
     */
    public function statusSummary(): array
    {
        $cfg = $this->resolveConfig();

        return [
            'provider' => $cfg['provider'],
            'model' => $cfg['model'],
            'configured' => $cfg['configured'],
            'label' => $cfg['label'],
        ];
    }

    public function driver(): ?RecipeExtractorInterface
    {
        $cfg = $this->resolveConfig();
        if (! $cfg['configured']) {
            return null;
        }

        return match ($cfg['provider']) {
            'openai' => new OpenAiCompatibleRecipeExtractor(
                apiKey: $cfg['api_key'],
                model: $cfg['model'],
                baseUrl: $cfg['base_url'],
                providerLabel: 'OpenAI Vision',
            ),
            'ollama' => new OpenAiCompatibleRecipeExtractor(
                apiKey: $cfg['api_key'],
                model: $cfg['model'],
                baseUrl: $cfg['base_url'],
                providerLabel: 'Ollama Vision',
            ),
            default => new GeminiRecipeExtractor(
                apiKey: (string) $cfg['api_key'],
                model: $cfg['model'],
                baseUrl: $cfg['base_url'],
            ),
        };
    }

    /**
     * @param  array<int, string>  $storedRelativePaths
     * @return array<string, mixed>
     */
    public function extractFromStoredPhotos(array $storedRelativePaths): array
    {
        $cfg = $this->resolveConfig();
        $categories = Category::query()->orderBy('sort_order')->pluck('name')->all();
        $driver = $this->driver();

        if (! $driver) {
            return [
                'extracted' => false,
                'mode' => 'manual',
                'provider' => $cfg['provider'],
                'notice' => 'No AI Vision API key is configured yet. Your photo is loaded side-by-side so you can type the recipe directly—or add a Gemini, OpenAI, or Ollama key in Admin → AI Settings for automatic transcription.',
                'draft' => RecipePromptBuilder::normalizeDraft([]),
            ];
        }

        $absolutePaths = array_map(
            fn (string $rel) => $this->images->absolutePath($rel),
            $storedRelativePaths
        );

        try {
            $draft = $driver->extractFromImages($absolutePaths, $categories);

            return [
                'extracted' => true,
                'mode' => 'ai',
                'provider' => $cfg['label'],
                'notice' => "Transcribed with {$cfg['label']}. Please review measurements and handwriting alongside the original photo before saving.",
                'draft' => $draft,
            ];
        } catch (Throwable $e) {
            return [
                'extracted' => false,
                'mode' => 'manual',
                'provider' => $cfg['label'],
                'notice' => "Automatic transcription failed ({$e->getMessage()}). Your photo is ready side-by-side so you can still enter the recipe manually.",
                'draft' => RecipePromptBuilder::normalizeDraft([]),
            ];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function extractFromPlainText(string $rawText): ?array
    {
        $driver = $this->driver();
        if (! $driver) {
            return null;
        }

        $categories = Category::query()->orderBy('sort_order')->pluck('name')->all();

        return $driver->extractFromText($rawText, $categories);
    }
}
