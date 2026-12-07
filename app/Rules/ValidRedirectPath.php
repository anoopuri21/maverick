<?php

namespace App\Rules;

use App\Services\HtaccessRedirectSynchronizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

class ValidRedirectPath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            app(HtaccessRedirectSynchronizer::class)->normalizePath((string) $value);
        } catch (Throwable $exception) {
            $fail($exception->getMessage());
        }
    }
}
