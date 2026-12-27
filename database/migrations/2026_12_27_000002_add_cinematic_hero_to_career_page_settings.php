<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->addIfMissing('career_page.heading_italic', 'At Maverick');
        $this->addIfMissing('career_page.hero_background_image', null);
        $this->addIfMissing('career_page.hero_background_image_asset_id', null);
        $this->addIfMissing('career_page.cta_label', 'View Open Positions');

        // Only replace the original defaults. Custom admin-managed copy stays intact.
        $this->updateDefaultCopy(
            'career_page.eyebrow',
            'Careers at Maverick',
            'CAREERS AT MAVERICK'
        );
        $this->updateDefaultCopy(
            'career_page.heading',
            'Build Your Future With Us',
            'Explore Open Roles'
        );
        $this->updateDefaultCopy(
            'career_page.description',
            'Explore open roles at Maverick Business Academy and find a team where your ambition and experience can make a difference.',
            'Explore open positions at Maverick Business Academy. Review the job details and apply for the role that matches your experience and goals.'
        );
        $this->updateDefaultCopy(
            'career_seo.meta_description',
            'Explore open positions at Maverick Business Academy London and apply for your next career opportunity.',
            'Explore open roles at Maverick Business Academy. Review job details and apply for your next opportunity.'
        );
    }

    private function addIfMissing(string $property, ?string $value): void
    {
        if (! $this->migrator->exists($property)) {
            $this->migrator->add($property, $value);
        }
    }

    private function updateDefaultCopy(string $property, string $default, string $replacement): void
    {
        if (! $this->migrator->exists($property)) {
            return;
        }

        $this->migrator->update(
            $property,
            fn ($value) => $value === $default ? $replacement : $value
        );
    }
};
