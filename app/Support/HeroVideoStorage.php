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
        return Str::uuid()->toString().($mime === 'video/webm' ? '.webm' : '.mp4');
    }

    public static function deletePrevious(?string $oldUrl, ?string $newUrl): void
    {
        if ($oldUrl === $newUrl || ! ($path = self::pathFromUrl($oldUrl))) {
            return;
        }

        if (! Storage::disk('public')->delete($path)) {
            logger()->warning('Could not delete previous homepage hero video.', ['path' => $path]);
        }
    }
}
