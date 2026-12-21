<?php

namespace App\Support;

class HomeHeroVideo
{
    /** @return array{type: 'youtube'|'file', url: string}|null */
    public static function resolve(?string $value): ?array
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('/[\x00-\x1f\x7f\\\\]/', $value)) {
            return null;
        }

        // Root-relative and common public-directory paths work on any site host.
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return ['type' => 'file', 'url' => $value];
        }
        $parts = parse_url($value);
        if ($parts !== false && ! isset($parts['scheme']) && ! isset($parts['host'])
            && preg_match('/^[A-Za-z0-9_]/', $value) && ! preg_match('/\s/', $value)) {
            return ['type' => 'file', 'url' => '/'.$value];
        }

        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $host = strtolower($parts['host']);
        $youtubeHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];
        if ($host === 'youtu.be' || in_array($host, $youtubeHosts, true)) {
            $path = trim($parts['path'] ?? '', '/');
            $id = null;
            if ($host === 'youtu.be') {
                $id = explode('/', $path)[0];
            } elseif ($path === 'watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (preg_match('~^(?:embed|shorts|live)/([^/]+)$~', $path, $match)) {
                $id = $match[1];
            }
            if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
                return null;
            }

            return [
                'type' => 'youtube',
                'url' => 'https://www.youtube-nocookie.com/embed/'.$id.'?autoplay=1&mute=1&loop=1&playlist='.$id.'&playsinline=1&controls=0&rel=0',
            ];
        }

        return ['type' => 'file', 'url' => $value];
    }
}
