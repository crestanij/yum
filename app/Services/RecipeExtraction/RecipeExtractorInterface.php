<?php

namespace App\Services\RecipeExtraction;

interface RecipeExtractorInterface
{
    /**
     * @param  array<int, string>  $absoluteImagePaths
     * @param  array<int, string>  $availableCategories
     * @return array<string, mixed>
     */
    public function extractFromImages(array $absoluteImagePaths, array $availableCategories): array;

    /**
     * @param  array<int, string>  $availableCategories
     * @return array<string, mixed>
     */
    public function extractFromText(string $rawText, array $availableCategories): array;
}
