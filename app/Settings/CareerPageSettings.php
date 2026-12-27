<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CareerPageSettings extends Settings
{
    public ?string $eyebrow = null;
    public ?string $heading = null;
    public ?string $heading_italic = null;
    public ?string $description = null;
    public ?string $hero_background_image = null;
    public ?string $hero_background_image_asset_id = null;
    public ?string $cta_label = null;
    public ?string $form_title = null;
    public ?string $form_subtitle = null;
    public ?string $empty_message = null;

    public static function group(): string
    {
        return 'career_page';
    }
}
