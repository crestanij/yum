<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class RecipeImageService
{
    private const MAX_DIMENSION = 1800;

    private const JPEG_QUALITY = 85;

    public function storeOptimized(UploadedFile $file, string $directory = 'recipes/photos'): string
    {
        $filename = Str::uuid()->toString().'.jpg';
        $relativePath = trim($directory, '/').'/'.$filename;

        $optimizedBinary = $this->optimizeImage($file);
        if ($optimizedBinary !== null) {
            Storage::disk('local')->put($relativePath, $optimizedBinary);

            return $relativePath;
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $ext = 'jpg';
        }
        $fallbackPath = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$ext;
        Storage::disk('local')->putFileAs(trim($directory, '/'), $file, basename($fallbackPath));

        return $fallbackPath;
    }

    public function deleteIfStored(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (str_starts_with($path, 'recipes/') && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function absolutePath(string $relativePath): string
    {
        return Storage::disk('local')->path($relativePath);
    }

    private function optimizeImage(UploadedFile $file): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                return null;
            }

            $src = @imagecreatefromstring($raw);
            if ($src === false) {
                return null;
            }

            $src = $this->applyExifOrientation($src, $file->getRealPath());

            $width = imagesx($src);
            $height = imagesy($src);

            if ($width <= 0 || $height <= 0) {
                imagedestroy($src);

                return null;
            }

            $maxSide = max($width, $height);
            if ($maxSide > self::MAX_DIMENSION) {
                $ratio = self::MAX_DIMENSION / $maxSide;
                $newWidth = max(1, (int) round($width * $ratio));
                $newHeight = max(1, (int) round($height * $ratio));

                $dst = imagecreatetruecolor($newWidth, $newHeight);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($src);
                $src = $dst;
            } else {
                // Flatten PNG transparency onto white background before JPEG export.
                $dst = imagecreatetruecolor($width, $height);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopy($dst, $src, 0, 0, 0, 0, $width, $height);
                imagedestroy($src);
                $src = $dst;
            }

            ob_start();
            imagejpeg($src, null, self::JPEG_QUALITY);
            $binary = ob_get_clean();
            imagedestroy($src);

            return is_string($binary) && $binary !== '' ? $binary : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private function applyExifOrientation($image, string $path)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $exif = @exif_read_data($path);
            $orientation = (int) ($exif['Orientation'] ?? 1);

            $rotated = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => false,
            };

            if ($rotated !== false) {
                imagedestroy($image);

                return $rotated;
            }
        } catch (Throwable) {
            // Ignore malformed EXIF headers.
        }

        return $image;
    }
}
