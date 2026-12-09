<?php

use App\Support\BachelorLandingPageContentDefaults;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = BachelorLandingPageContentDefaults::all();

        $this->migrator->update('bachelor_landing_page.content', function ($content) use ($defaults) {
            return BachelorLandingPageContentDefaults::restoreEmptyLists(
                $defaults,
                is_array($content) ? $content : [],
            );
        });
    }
};
