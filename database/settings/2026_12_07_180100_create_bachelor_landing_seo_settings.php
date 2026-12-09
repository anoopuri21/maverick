<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('bachelor_landing_seo.meta_title', 'Bachelor’s Degrees in UAE & GCC | Maverick Business Academy');
        $this->migrator->add('bachelor_landing_seo.meta_description', 'Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details.');
        $this->migrator->add('bachelor_landing_seo.robots', 'index, follow');
        $this->migrator->add('bachelor_landing_seo.og_title', 'Bachelor’s Degrees in UAE & GCC | Maverick Business Academy');
        $this->migrator->add('bachelor_landing_seo.og_description', 'Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details.');
        $this->migrator->add('bachelor_landing_seo.og_image_url', 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&q=80&auto=format&fit=crop');
        $this->migrator->add('bachelor_landing_seo.twitter_card', 'summary');
        $this->migrator->add('bachelor_landing_seo.twitter_title', 'Bachelor’s Degrees in UAE & GCC | Maverick Business Academy');
        $this->migrator->add('bachelor_landing_seo.twitter_description', 'Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details.');
        $this->migrator->add('bachelor_landing_seo.twitter_image_url', 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&q=80&auto=format&fit=crop');
    }
};
