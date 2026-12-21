<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HeroVideoStorage
{
    public const DIRECTORY = 'hero-videos';

    public static function pathFromUrl(?string $url): ?string
    {
        if (! is_string($url) || ! preg_match('~^/storage/(hero-videos/[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.(?:mp4|webm))$~D', $url, $matches)) {
            return null;
        }

        return $matches[1];
    }

    public static function filename(string $mime): string
    {
        $extension = match ($mime) {
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            default => throw new \InvalidArgumentException('Unsupported hero video type.'),
        };

        return Str::uuid()->toString().'.'.$extension;
    }

    public static function deletePrevious(?string $oldUrl, ?string $newUrl): void
    {
        if ($oldUrl === $newUrl || ! ($path = self::pathFromUrl($oldUrl))) {
            return;
        }

        try {
            if (Storage::disk('public')->delete($path)) {
                return;
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        // Saving already succeeded; don't claim it failed just because cleanup failed.
        logger()->warning('Could not delete previous homepage hero video.', ['path' => $path]);
    }
}
