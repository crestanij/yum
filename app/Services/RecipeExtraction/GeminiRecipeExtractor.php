<?php

namespace App\Services\RecipeExtraction;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiRecipeExtractor implements RecipeExtractorInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
    ) {}

    public function extractFromImages(array $absoluteImagePaths, array $availableCategories): array
    {
        $parts = [
            ['text' => RecipePromptBuilder::buildPrompt($availableCategories, isImage: true)],
        ];

        foreach ($absoluteImagePaths as $path) {
            if (! is_file($path)) {
                continue;
            }
            $binary = file_get_contents($path);
            if ($binary === false) {
                continue;
            }
            $mime = mime_content_type($path) ?: 'image/jpeg';
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mime,
                    'data' => base64_encode($binary),
                ],
            ];
        }

        return $this->sendRequest($parts);
    }

    public function extractFromText(string $rawText, array $availableCategories): array
    {
        $prompt = RecipePromptBuilder::buildPrompt($availableCategories, isImage: false)
            ."\n\nRecipe text:\n".mb_substr($rawText, 0, 20000);

        return $this->sendRequest([['text' => $prompt]]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $parts
     * @return array<string, mixed>
     */
    private function sendRequest(array $parts): array
    {
        $url = rtrim($this->baseUrl, '/')."/models/{$this->model}:generateContent";

        $response = Http::timeout(60)
            ->acceptJson()
            ->withQueryParameters(['key' => $this->apiKey])
            ->post($url, [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            $detail = (string) ($response->json('error.message') ?? $response->status());
            throw new RuntimeException("Gemini API request failed: {$detail}");
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        if (trim($text) === '') {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return RecipePromptBuilder::parseJsonPayload($text);
    }
}
