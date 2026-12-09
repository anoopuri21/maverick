<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BachelorLandingSeoSettings extends Settings
{
    public ?string $meta_title = null;

    public ?string $meta_description = null;

    public ?string $robots = 'index, follow';

    public ?string $og_title = null;

    public ?string $og_description = null;

    public ?string $og_image_url = null;

    public ?string $twitter_card = 'summary';

    public ?string $twitter_title = null;

    public ?string $twitter_description = null;

    public ?string $twitter_image_url = null;

    public static function group(): string
    {
        return 'bachelor_landing_seo';
    }
}
