<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMediaController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $path = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = trim((string) config('media.storage_prefix', 'media'), '/');
        $segments = explode('/', $path);

        abort_if(
            $path === ''
                || $prefix === ''
                || ! str_starts_with($path, $prefix.'/')
                || in_array('..', $segments, true)
                || in_array('.', $segments, true),
            404,
        );

        $disk = Storage::disk((string) config('media.storage_disk', 'public'));
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        abort_unless(is_string($mimeType) && str_starts_with($mimeType, 'image/'), 404);

        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.addcslashes(basename($path), "\\\"").'"',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ];
        $size = $disk->size($path);
        if (is_int($size) || ctype_digit((string) $size)) {
            $headers['Content-Length'] = (string) $size;
        }

        return response()->stream(
            static function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            200,
            $headers,
        );
    }
}
