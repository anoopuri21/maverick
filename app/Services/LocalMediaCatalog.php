<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

/** Read-only discovery of public images. Files are never moved or deleted. */
class LocalMediaCatalog
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'jfif', 'png', 'apng', 'gif', 'webp', 'avif', 'svg', 'bmp', 'ico'];

    private function root(string $source): ?string
    {
        return match ($source) {
            'storage' => Storage::disk('public')->path(''),
            'assets' => public_path('assets'),
            default => null,
        };
    }

    public function file(string $source, string $path): ?string
    {
        $root = $this->root($source);
        if (! $root || $path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || str_starts_with($segment, '.') || strtolower($segment) === 'livewire-tmp') {
                return null;
            }
        }
        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            return null;
        }
        $base = realpath($root);
        if ($base === false) {
            return null;
        }
        $current = $base;
        foreach ($segments as $segment) {
            $current .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($current)) {
                return null;
            }
        }
        $file = realpath($current);
        if ($file === false || ! str_starts_with($file, $base.DIRECTORY_SEPARATOR) || ! is_file($file) || ! is_readable($file)) {
            return null;
        }

        return $file;
    }

    public function url(string $source, string $path): string
    {
        return '/'.$source.'/'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /** Resolve local URLs without relying on Filament's storage-path interpretation. */
    public function preview(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return null;
        }
        if (str_starts_with($value, '//') || preg_match('/^https?:/i', $value) === 1) {
            return $value;
        }
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $value) === 1) {
            return null;
        }
        $parts = parse_url($value);
        if ($parts === false) {
            return null;
        }
        $path = ltrim($parts['path'] ?? '', '/');
        $source = Str::startsWith($path, 'assets/') ? 'assets' : 'storage';
        $prefix = $source.'/';
        if (str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }
        $path = rawurldecode($path);

        if (! $this->file($source, $path)) {
            return null;
        }

        return $this->url($source, $path)
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /** @return Collection<int, object> */
    public function items(): Collection
    {
        // Include trashed URLs in deduplication so soft-deleted assets do not reappear as new files.
        $records = MediaAsset::withTrashed()->orderByDesc('id')->get();
        $known = [];
        $items = collect();
        foreach ($records as $asset) {
            // The saved URL may be absolute or stale; storage metadata is the
            // authoritative identity of an already-registered local file.
            if ($asset->storage_disk === 'public' && filled($asset->storage_path)) {
                $known['/storage/'.ltrim($asset->storage_path, '/')] = true;
            }
            $url = (string) $asset->url;
            $preview = $this->preview($url);
            if ($preview && Str::startsWith($preview, ['/storage/', '/assets/'])) {
                $known[rawurldecode((string) parse_url($preview, PHP_URL_PATH))] = true;
            } elseif (Str::startsWith($url, ['/storage/', '/assets/', 'storage/', 'assets/'])) {
                $known[rawurldecode('/'.ltrim(explode('?', $url, 2)[0], '/'))] = true;
            }
            if ($asset->trashed()) {
                continue;
            }
            $location = $preview ?: $url;
            $source = Str::startsWith($location, ['/assets/', 'assets/']) ? 'assets'
                : (Str::startsWith($location, ['/storage/', 'storage/']) ? 'storage' : 'library');
            $items->push((object) [
                'id' => $asset->id, 'name' => $asset->original_name ?: 'Asset #'.$asset->id,
                'url' => $preview, 'missing' => $preview === null,
                'folder' => $asset->folder ?: 'library', 'source' => $source, 'path' => null,
                'searchText' => ($asset->source_url ?? '').' '.($asset->cloudinary_public_id ?? '').' '.($asset->storage_path ?? ''),
            ]);
        }

        foreach (['storage', 'assets'] as $source) {
            $base = $this->root($source);
            if (! $base || ! is_dir($base)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY,
                RecursiveIteratorIterator::CATCH_GET_CHILD,
            );
            foreach ($iterator as $entry) {
                if (! $entry->isFile() || $entry->isLink()) {
                    continue;
                }
                $path = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen(rtrim($base, DIRECTORY_SEPARATOR)) + 1));
                if (! $this->file($source, $path) || isset($known['/'.$source.'/'.$path])) {
                    continue;
                }
                $directory = dirname($path);
                $items->push((object) [
                    'id' => null, 'name' => basename($path), 'url' => $this->url($source, $path),
                    'missing' => false, 'folder' => $source.($directory === '.' ? '' : '/'.$directory),
                    'source' => $source, 'path' => $path,
                ]);
            }
        }

        return $items->sortBy(fn ($item) => mb_strtolower($item->source.'|'.$item->folder.'|'.$item->name.'|'.($item->id ?? $item->path)))->values();
    }

    /** Register a reference only when explicitly selected; never take ownership of the file. */
    public function select(string $source, string $path): MediaAsset
    {
        if (! $this->file($source, $path)) {
            throw new \RuntimeException('Image is missing or is not an allowed public file.');
        }
        $url = $this->url($source, $path);
        $hash = hash('sha256', 'local-reference:'.$source.':'.$path);
        $existing = MediaAsset::withTrashed()->where(function ($query) use ($url, $hash) {
            $query->where('url', $url)->orWhere(function ($query) use ($hash) {
                $query->where('hash', $hash)->where('disk_env', 'local-reference');
            });
        })->first();
        if ($existing?->trashed()) {
            throw new \RuntimeException('This image is in the media recycle bin. Restore it before selecting it.');
        }
        if ($existing) {
            return $existing;
        }

        $folder = dirname($path);
        return MediaAsset::firstOrCreate(
            ['hash' => $hash, 'disk_env' => 'local-reference'],
            ['original_name' => basename($path), 'url' => $url, 'folder' => $source.($folder === '.' ? '' : '/'.$folder),
                'storage_path' => null, 'storage_disk' => null, 'cloudinary_public_id' => null, 'used' => false, 'is_duplicate' => false],
        );
    }
}
