<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('bachelor_landing_page.content', function ($content) {
            $content = is_array($content) ? $content : [];
            unset($content['destinations']);

            if (is_array($content['ui'] ?? null)) {
                unset($content['ui']['eyebrows']['destinations'], $content['ui']['chrome']['nav_study_mode']);
            }

            return $content;
        });
    }
};
