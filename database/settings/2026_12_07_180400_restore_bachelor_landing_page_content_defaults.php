<?php

use App\Support\BachelorLandingPageContentDefaults;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $property = 'bachelor_landing_page.content';
        $defaults = BachelorLandingPageContentDefaults::all();

        // `add()` is idempotent in this application: create the Bachelor
        // settings property when this is the only targeted migration run, and
        // leave an existing value untouched until the backfill below.
        $this->migrator->add($property, $defaults);

        $this->migrator->update($property, function ($content) use ($defaults) {
            return BachelorLandingPageContentDefaults::restoreEmptyLists(
                $defaults,
                is_array($content) ? $content : [],
            );
        });
    }
};
