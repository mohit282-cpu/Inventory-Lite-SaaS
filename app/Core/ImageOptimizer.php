<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Automatic WebP image converter (uses GD when available; safely falls back to original format).
 */
final class ImageOptimizer
{
    public static function saveAsWebpIfSupported(string $tmpPath, string $destDir, string $baseName, string $mime): ?string
    {
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }

        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            $raw = @file_get_contents($tmpPath);
            if ($raw !== false) {
                $img = @imagecreatefromstring($raw);
                if ($img !== false) {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                    $filename = $baseName . '.webp';
                    if (@imagewebp($img, $destDir . '/' . $filename, 82)) {
                        imagedestroy($img);
                        return $filename;
                    }
                    imagedestroy($img);
                }
            }
        }

        $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        if (!isset($extMap[$mime])) {
            return null;
        }
        $filename = $baseName . '.' . $extMap[$mime];
        return move_uploaded_file($tmpPath, $destDir . '/' . $filename) ? $filename : null;
    }
}
