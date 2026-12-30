<?php

namespace App\Services\RecipeExtraction;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class RecipeUrlImporter
{
    public function __construct(
        private readonly RecipeExtractionManager $aiManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function import(string $url): array
    {
        $this->assertSafePublicUrl($url);

        $response = Http::timeout(20)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; YumRecipeBook/1.0)',
                'Accept' => 'text/html,application/xhtml+xml',
            ])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Could not load webpage (HTTP {$response->status()}).");
        }

        $html = $response->body();
        $schemaRecipe = $this->extractJsonLdRecipe($html);

        if ($schemaRecipe !== null) {
            $draft = $this->mapSchemaRecipe($schemaRecipe, $url);

            return [
                'extracted' => true,
                'mode' => 'url_schema',
                'provider' => 'Schema.org Recipe',
                'notice' => 'Imported structured recipe data from webpage. Review and tweak any details before saving.',
                'draft' => $draft,
            ];
        }

        // Fallback to AI text extraction if configured.
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<(script|style|nav|footer|header)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html)) ?? '');
        if ($plainText !== '' && $this->aiManager->statusSummary()['configured']) {
            try {
                $draft = $this->aiManager->extractFromPlainText($plainText);
                if (is_array($draft)) {
                    $draft['source_url'] = $url;
                    if (empty($draft['source_suggestion'])) {
                        $draft['source_suggestion'] = $this->hostLabel($url);
                    }

                    return [
                        'extracted' => true,
                        'mode' => 'url_ai',
                        'provider' => $this->aiManager->statusSummary()['label'],
                        'notice' => 'No Schema.org recipe card was found, so Yum parsed the webpage text using AI. Please verify before saving.',
                        'draft' => $draft,
                    ];
                }
            } catch (Throwable) {
                // Fall through to helpful error below.
            }
        }

        throw new RuntimeException('No structured recipe data was found on that page. Try taking a screenshot and using Photo Import, or configure an AI Vision provider in Admin → AI Settings.');
    }

    private function assertSafePublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('Please provide a valid http or https recipe URL.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('Local or private network URLs cannot be imported.');
        }

        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    throw new RuntimeException('Private or reserved network addresses cannot be imported.');
                }
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonLdRecipe(string $html): ?array
    {
        if (! preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            return null;
        }

        foreach ($matches[1] as $rawJson) {
            $decoded = json_decode(trim($rawJson), true);
            if (! is_array($decoded)) {
                continue;
            }
            $found = $this->findRecipeNode($decoded);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $node
     * @return array<string, mixed>|null
     */
    private function findRecipeNode(array $node): ?array
    {
        if (isset($node['@type'])) {
            $types = is_array($node['@type']) ? $node['@type'] : [$node['@type']];
            foreach ($types as $t) {
                if (is_string($t) && strcasecmp($t, 'Recipe') === 0) {
                    return $node;
                }
            }
        }

        if (isset($node['@graph']) && is_array($node['@graph'])) {
            $found = $this->findRecipeNode($node['@graph']);
            if ($found !== null) {
                return $found;
            }
        }

        if (array_is_list($node)) {
            foreach ($node as $child) {
                if (is_array($child)) {
                    $found = $this->findRecipeNode($child);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $recipe
     * @return array<string, mixed>
     */
    private function mapSchemaRecipe(array $recipe, string $url): array
    {
        $ingredients = [];
        foreach ((array) ($recipe['recipeIngredient'] ?? []) as $line) {
            if (is_string($line) && trim($line) !== '') {
                $ingredients[] = RecipePromptBuilder::parseIngredientLine($line);
            }
        }

        $steps = [];
        $this->collectInstructions($recipe['recipeInstructions'] ?? [], $steps, null);

        $tags = [];
        $keywords = $recipe['keywords'] ?? [];
        if (is_string($keywords)) {
            $keywords = array_map('trim', explode(',', $keywords));
        }
        foreach ((array) $keywords as $kw) {
            if (is_string($kw) && trim($kw) !== '') {
                $tags[] = mb_strtolower(trim($kw));
            }
        }

        $categorySuggestion = null;
        if (isset($recipe['recipeCategory'])) {
            $cat = is_array($recipe['recipeCategory']) ? ($recipe['recipeCategory'][0] ?? null) : $recipe['recipeCategory'];
            if (is_string($cat)) {
                $categorySuggestion = trim($cat);
            }
        }

        $author = $this->extractAuthorName($recipe['author'] ?? null) ?: $this->hostLabel($url);
        [$servings, $servingsUnit] = $this->parseYield($recipe['recipeYield'] ?? null);

        return RecipePromptBuilder::normalizeDraft([
            'title' => html_entity_decode((string) ($recipe['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'description' => isset($recipe['description']) && is_string($recipe['description'])
                ? html_entity_decode($recipe['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                : null,
            'category_suggestion' => $categorySuggestion,
            'source_suggestion' => $author,
            'source_url' => $url,
            'tags' => array_slice(array_values(array_unique($tags)), 0, 6),
            'prep_minutes' => $this->parseIsoDuration($recipe['prepTime'] ?? null),
            'cook_minutes' => $this->parseIsoDuration($recipe['cookTime'] ?? null),
            'servings' => $servings,
            'servings_unit' => $servingsUnit,
            'ingredients' => $ingredients,
            'steps' => $steps,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function collectInstructions(mixed $raw, array &$steps, ?string $section): void
    {
        if (is_string($raw)) {
            foreach (preg_split('/\r?\n+/', trim($raw)) ?: [] as $line) {
                $clean = trim(strip_tags(html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if ($clean !== '') {
                    $steps[] = [
                        'section' => $section,
                        'instruction' => $clean,
                        'timer_minutes' => RecipePromptBuilder::detectTimerMinutes($clean),
                    ];
                }
            }

            return;
        }

        if (! is_array($raw)) {
            return;
        }

        if (isset($raw['@type']) && strcasecmp((string) $raw['@type'], 'HowToSection') === 0) {
            $secName = isset($raw['name']) && is_string($raw['name']) ? trim($raw['name']) : $section;
            $this->collectInstructions($raw['itemListElement'] ?? [], $steps, $secName);

            return;
        }

        if (isset($raw['text']) && is_string($raw['text'])) {
            $clean = trim(strip_tags(html_entity_decode($raw['text'], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($clean !== '') {
                $steps[] = [
                    'section' => $section,
                    'instruction' => $clean,
                    'timer_minutes' => RecipePromptBuilder::detectTimerMinutes($clean),
                ];
            }

            return;
        }

        if (array_is_list($raw)) {
            foreach ($raw as $item) {
                $this->collectInstructions($item, $steps, $section);
            }
        }
    }

    private function parseIsoDuration(mixed $duration): ?int
    {
        if (! is_string($duration) || trim($duration) === '') {
            return null;
        }

        if (preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?/i', trim($duration), $m)) {
            $days = (int) ($m[1] ?? 0);
            $hours = (int) ($m[2] ?? 0);
            $mins = (int) ($m[3] ?? 0);
            $total = ($days * 1440) + ($hours * 60) + $mins;

            return $total > 0 ? $total : null;
        }

        return null;
    }

    /**
     * @return array{0: ?float, 1: ?string}
     */
    private function parseYield(mixed $yield): array
    {
        if (is_array($yield)) {
            $yield = $yield[0] ?? null;
        }
        if (is_numeric($yield)) {
            return [(float) $yield, 'servings'];
        }
        if (is_string($yield) && preg_match('/(\d+(?:\.\d+)?)\s*(.*)/', trim($yield), $m)) {
            $unit = trim($m[2]) !== '' ? trim($m[2]) : 'servings';

            return [(float) $m[1], mb_substr($unit, 0, 40)];
        }

        return [null, null];
    }

    private function extractAuthorName(mixed $author): ?string
    {
        if (is_string($author) && trim($author) !== '') {
            return trim($author);
        }
        if (is_array($author)) {
            if (isset($author['name']) && is_string($author['name'])) {
                return trim($author['name']);
            }
            if (array_is_list($author) && isset($author[0])) {
                return $this->extractAuthorName($author[0]);
            }
        }

        return null;
    }

    private function hostLabel(string $url): string
    {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');

        return preg_replace('/^www\./i', '', $host) ?: 'Website';
    }
}
