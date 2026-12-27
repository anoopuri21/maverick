<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('career_page.eyebrow', 'Careers at Maverick');
        $this->migrator->add('career_page.heading', 'Build Your Future With Us');
        $this->migrator->add('career_page.description', 'Explore open roles at Maverick Business Academy and find a team where your ambition and experience can make a difference.');
        $this->migrator->add('career_page.form_title', 'Apply for this position');
        $this->migrator->add('career_page.form_subtitle', 'Share your details and resume. Our People team will review your application.');
        $this->migrator->add('career_page.empty_message', 'No open positions right now. Please check back soon.');

        $this->addSeoGroup();
    }

    private function addSeoGroup(): void
    {
        $this->migrator->add('career_seo.meta_title', 'Career Opportunities | Maverick Business Academy London');
        $this->migrator->add('career_seo.meta_description', 'Explore open positions at Maverick Business Academy London and apply for your next career opportunity.');
        $this->migrator->add('career_seo.meta_keywords', null);
        $this->migrator->add('career_seo.canonical_url', null);
        $this->migrator->add('career_seo.robots', 'index, follow');
        $this->migrator->add('career_seo.og_title', null);
        $this->migrator->add('career_seo.og_description', null);
        $this->migrator->add('career_seo.og_image_url', null);
        $this->migrator->add('career_seo.og_image_url_asset_id', null);
        $this->migrator->add('career_seo.og_type', 'website');
        $this->migrator->add('career_seo.twitter_card', 'summary_large_image');
        $this->migrator->add('career_seo.twitter_title', null);
        $this->migrator->add('career_seo.twitter_description', null);
        $this->migrator->add('career_seo.twitter_image_url', null);
        $this->migrator->add('career_seo.twitter_image_url_asset_id', null);
        $this->migrator->add('career_seo.schema_json', null);
        $this->migrator->add('career_seo.custom_head_scripts', null);
        $this->migrator->add('career_seo.custom_body_scripts', null);
    }
};
