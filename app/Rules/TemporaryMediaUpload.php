<?php

namespace App\Rules;

use Illuminate\Support\Facades\Validator;

class TemporaryMediaUpload
{
    public function passes(string $attribute, mixed $value): bool
    {
        // Keep the existing 5 MB image policy for all temporary uploads.
        if (Validator::make(['upload' => $value], ['upload' => ['required', 'file', 'image', 'max:5120']])->passes()) {
            return true;
        }

        // The larger video allowance is only for authenticated admins. The hero
        // field itself also validates the file before it is stored permanently.
        if (auth()->user()?->is_admin && Validator::make(['upload' => $value], [
            'upload' => ['required', 'file', 'mimetypes:video/mp4,video/webm', 'max:51200'],
        ])->passes()) {
            return true;
        }

        return false;
    }
}
