<?php

namespace App\Services\RecipeExtraction;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiCompatibleRecipeExtractor implements RecipeExtractorInterface
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly string $providerLabel = 'OpenAI',
    ) {}

    public function extractFromImages(array $absoluteImagePaths, array $availableCategories): array
    {
        $content = [
            ['type' => 'text', 'text' => RecipePromptBuilder::buildPrompt($availableCategories, isImage: true)],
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
            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => "data:{$mime};base64,".base64_encode($binary),
                ],
            ];
        }

        return $this->sendRequest($content);
    }

    public function extractFromText(string $rawText, array $availableCategories): array
    {
        $prompt = RecipePromptBuilder::buildPrompt($availableCategories, isImage: false)
            ."\n\nRecipe text:\n".mb_substr($rawText, 0, 20000);

        return $this->sendRequest([
            ['type' => 'text', 'text' => $prompt],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $content
     * @return array<string, mixed>
     */
    private function sendRequest(array $content): array
    {
        $url = rtrim($this->baseUrl, '/').'/chat/completions';

        $request = Http::timeout(90)->acceptJson();
        if ($this->apiKey) {
            $request = $request->withToken($this->apiKey);
        }

        $response = $request->post($url, [
            'model' => $this->model,
            'temperature' => 0.1,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $content,
                ],
            ],
        ]);

        if (! $response->successful()) {
            $detail = (string) ($response->json('error.message') ?? $response->status());
            throw new RuntimeException("{$this->providerLabel} request failed: {$detail}");
        }

        $text = (string) data_get($response->json(), 'choices.0.message.content', '');
        if (trim($text) === '') {
            throw new RuntimeException("{$this->providerLabel} returned an empty response.");
        }

        return RecipePromptBuilder::parseJsonPayload($text);
    }
}
