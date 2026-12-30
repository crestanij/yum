<?php

namespace App\Services\RecipeExtraction;

class RecipePromptBuilder
{
    /**
     * @param  array<int, string>  $availableCategories
     */
    public static function buildPrompt(array $availableCategories, bool $isImage = true): string
    {
        $categoryList = implode(', ', $availableCategories);
        $inputType = $isImage
            ? 'one or more photos of a handwritten or printed recipe (which may span multiple pages or front/back of a card)'
            : 'raw recipe text extracted from a webpage';

        return <<<PROMPT
You are a meticulous kitchen archivist digitizing {$inputType} into a structured family cookbook.
Read carefully, preserve the recipe's authentic voice and measurements, and return ONLY a valid JSON object matching this exact schema (no markdown fences, no commentary):

{
  "title": "string (required)",
  "description": "string or null (short 1-2 sentence intro or family memory if written)",
  "category_suggestion": "string or null (choose the closest match from: {$categoryList})",
  "source_suggestion": "string or null (person's name or book if written on the card, e.g. 'Nana Mary', 'Aunty Sue')",
  "source_note": "string or null (any extra provenance note written on the recipe)",
  "tags": ["lowercase short tags like 'chocolate', 'quick', 'christmas', 'gluten-free' (max 6)"],
  "prep_minutes": "integer or null",
  "cook_minutes": "integer or null",
  "servings": "number or null (e.g. 12)",
  "servings_unit": "string or null (e.g. 'biscuits', 'servings', 'loaf')",
  "oven_temp_c": "integer or null (in Celsius; convert Fahrenheit to nearest 5°C if written in °F, e.g. 350F -> 180)",
  "ingredients": [
    {
      "section": "string or null (e.g. 'For the icing', omit or null for main list)",
      "quantity": "number or null (decimal e.g. 1.5 for 1 1/2, 0.25 for 1/4)",
      "quantity_text": "string or null (original display e.g. '1½', '1-2', 'pinch')",
      "unit": "string or null (standard short unit: g, kg, ml, l, tsp, tbsp, cup, oz, lb, pinch, clove, slice, etc.)",
      "name": "string (ingredient name e.g. 'plain flour', 'unsalted butter')",
      "note": "string or null (prep note e.g. 'softened', 'finely chopped', 'sifted')"
    }
  ],
  "steps": [
    {
      "section": "string or null (optional sub-heading)",
      "instruction": "string (clear, faithful step instruction)",
      "timer_minutes": "integer or null (if step mentions a specific bake/cook/rest time in minutes)"
    }
  ],
  "tips": "string or null (serving suggestions, storage notes, or margin notes)"
}

Rules:
- If an ingredient has no numeric quantity (e.g. "Salt and pepper to taste"), set quantity to null and keep the name clear.
- Never invent ingredients or steps that aren't present. If handwriting is partially illegible, transcribe your best reading and note uncertainty briefly in tips.
- Output ONLY valid JSON.
PROMPT;
    }

    /**
     * @return array<string, mixed>
     */
    public static function parseJsonPayload(string $raw): array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $clean, $matches)) {
            $clean = $matches[1];
        } elseif (! str_starts_with($clean, '{')) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $clean = substr($clean, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('AI vision response did not contain valid JSON.');
        }

        return self::normalizeDraft($decoded);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeDraft(array $data): array
    {
        $ingredients = [];
        foreach ((array) ($data['ingredients'] ?? []) as $item) {
            if (is_string($item) && trim($item) !== '') {
                $ingredients[] = self::parseIngredientLine($item);
                continue;
            }
            if (! is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = isset($item['quantity']) && is_numeric($item['quantity']) ? (float) $item['quantity'] : null;
            $ingredients[] = [
                'section' => self::cleanNullableString($item['section'] ?? null),
                'quantity' => $qty,
                'quantity_text' => self::cleanNullableString($item['quantity_text'] ?? ($qty !== null ? (string) $qty : null)),
                'unit' => self::cleanNullableString($item['unit'] ?? null),
                'name' => $name,
                'note' => self::cleanNullableString($item['note'] ?? null),
            ];
        }

        $steps = [];
        foreach ((array) ($data['steps'] ?? []) as $step) {
            if (is_string($step) && trim($step) !== '') {
                $steps[] = [
                    'section' => null,
                    'instruction' => trim($step),
                    'timer_minutes' => self::detectTimerMinutes($step),
                ];
                continue;
            }
            if (! is_array($step)) {
                continue;
            }
            $instruction = trim((string) ($step['instruction'] ?? ''));
            if ($instruction === '') {
                continue;
            }
            $timer = isset($step['timer_minutes']) && is_numeric($step['timer_minutes']) && (int) $step['timer_minutes'] > 0
                ? (int) $step['timer_minutes']
                : self::detectTimerMinutes($instruction);

            $steps[] = [
                'section' => self::cleanNullableString($step['section'] ?? null),
                'instruction' => $instruction,
                'timer_minutes' => $timer,
            ];
        }

        $tags = [];
        foreach ((array) ($data['tags'] ?? []) as $tag) {
            if (is_string($tag) && trim($tag) !== '') {
                $tags[] = mb_strtolower(trim(ltrim($tag, '#')));
            }
        }
        $tags = array_values(array_unique(array_slice($tags, 0, 8)));

        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => self::cleanNullableString($data['description'] ?? null),
            'category_suggestion' => self::cleanNullableString($data['category_suggestion'] ?? null),
            'source_suggestion' => self::cleanNullableString($data['source_suggestion'] ?? null),
            'source_note' => self::cleanNullableString($data['source_note'] ?? null),
            'source_url' => self::cleanNullableString($data['source_url'] ?? null),
            'tags' => $tags,
            'prep_minutes' => self::cleanPositiveInt($data['prep_minutes'] ?? null),
            'cook_minutes' => self::cleanPositiveInt($data['cook_minutes'] ?? null),
            'servings' => isset($data['servings']) && is_numeric($data['servings']) && (float) $data['servings'] > 0
                ? round((float) $data['servings'], 2)
                : null,
            'servings_unit' => self::cleanNullableString($data['servings_unit'] ?? null),
            'oven_temp_c' => self::cleanPositiveInt($data['oven_temp_c'] ?? null),
            'ingredients' => $ingredients,
            'steps' => $steps,
            'tips' => self::cleanNullableString($data['tips'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function parseIngredientLine(string $line): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $line);

        $unicodeFractions = [
            '¼' => ' 1/4',
            '½' => ' 1/2',
            '¾' => ' 3/4',
            '⅓' => ' 1/3',
            '⅔' => ' 2/3',
            '⅛' => ' 1/8',
            '⅜' => ' 3/8',
            '⅝' => ' 5/8',
            '⅞' => ' 7/8',
        ];
        $normalized = trim(strtr($clean, $unicodeFractions));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

        $qty = null;
        $qtyText = null;
        $unit = null;
        $rest = $normalized;

        if (preg_match('/^(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:\.\d+)?)\s*(.*)$/u', $normalized, $m)) {
            $qtyText = trim($m[1]);
            $qty = self::fractionToFloat($qtyText);
            $rest = trim($m[2]);
        }

        $unitsPattern = 'teaspoons?|tsps?|tablespoons?|tbsps?|cups?|grams?|gs?|kilograms?|kgs?|millilitres?|milliliters?|mls?|litres?|liters?|ls?|ounces?|ozs?|pounds?|lbs?|fl\.?\s*oz|pinch(?:es)?|cloves?|cans?|tins?|bunches?|slices?|sprigs?|stalks?|sticks?|rashers?|packets?|handfuls?';
        if ($qty !== null && preg_match('/^('.$unitsPattern.')\.?\s+(?:of\s+)?(.*)$/iu', $rest, $um)) {
            $unit = self::normalizeUnit($um[1]);
            $rest = trim($um[2]);
        }

        $note = null;
        if (str_contains($rest, ',')) {
            [$namePart, $notePart] = explode(',', $rest, 2);
            $rest = trim($namePart);
            $note = self::cleanNullableString($notePart);
        }

        return [
            'section' => null,
            'quantity' => $qty,
            'quantity_text' => $qtyText,
            'unit' => $unit,
            'name' => $rest !== '' ? $rest : $clean,
            'note' => $note,
        ];
    }

    public static function detectTimerMinutes(string $instruction): ?int
    {
        if (preg_match('/\b(\d{1,3})\s*(?:-\s*\d{1,3}\s*)?(?:minutes?|mins?)\b/i', $instruction, $m)) {
            $mins = (int) $m[1];

            return $mins > 0 && $mins <= 720 ? $mins : null;
        }

        if (preg_match('/\b(\d{1,2})\s*(?:hours?|hrs?)\b/i', $instruction, $m)) {
            $mins = (int) $m[1] * 60;

            return $mins > 0 && $mins <= 720 ? $mins : null;
        }

        return null;
    }

    private static function fractionToFloat(string $text): ?float
    {
        $parts = preg_split('/\s+/', trim($text)) ?: [];
        $total = 0.0;
        foreach ($parts as $part) {
            if (str_contains($part, '/')) {
                [$n, $d] = explode('/', $part, 2);
                if (is_numeric($n) && is_numeric($d) && (float) $d > 0) {
                    $total += (float) $n / (float) $d;
                }
            } elseif (is_numeric($part)) {
                $total += (float) $part;
            }
        }

        return $total > 0 ? round($total, 3) : null;
    }

    private static function normalizeUnit(string $raw): string
    {
        $u = mb_strtolower(rtrim(trim($raw), '.'));

        return match (true) {
            in_array($u, ['teaspoon', 'teaspoons', 'tsp', 'tsps'], true) => 'tsp',
            in_array($u, ['tablespoon', 'tablespoons', 'tbsp', 'tbsps'], true) => 'tbsp',
            in_array($u, ['cup', 'cups'], true) => 'cup',
            in_array($u, ['gram', 'grams', 'g', 'gs'], true) => 'g',
            in_array($u, ['kilogram', 'kilograms', 'kg', 'kgs'], true) => 'kg',
            in_array($u, ['millilitre', 'millilitres', 'milliliter', 'milliliters', 'ml', 'mls'], true) => 'ml',
            in_array($u, ['litre', 'litres', 'liter', 'liters', 'l', 'ls'], true) => 'l',
            in_array($u, ['ounce', 'ounces', 'oz', 'ozs'], true) => 'oz',
            in_array($u, ['pound', 'pounds', 'lb', 'lbs'], true) => 'lb',
            default => $u,
        };
    }

    private static function cleanNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function cleanPositiveInt(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }
        $int = (int) round((float) $value);

        return $int > 0 ? $int : null;
    }
}
