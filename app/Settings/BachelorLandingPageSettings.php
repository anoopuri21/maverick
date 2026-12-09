<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BachelorLandingPageSettings extends Settings
{
    public array $content = [];

    public static function group(): string
    {
        return 'bachelor_landing_page';
    }
}
