<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private function defaults(): array
    {
        return [
            'ui' => [
                'eyebrows' => [
                    'overview' => 'Explore your options',
                    'partners' => 'Named study routes',
                    'destinations' => 'Study destinations',
                    'programmes' => 'Programme options',
                    'catalogue' => 'Programme directory',
                    'questions' => 'Before you choose',
                    'benefits' => 'Compare what matters',
                    'audience' => 'Find a route that suits you',
                    'process' => 'Application steps',
                    'documents' => 'Admissions checklist',
                    'value' => 'Compare the commitment',
                    'fees' => 'Fees and payment details',
                    'checklist' => 'Before you apply',
                    'counsellor' => 'Admissions support',
                    'faq' => 'FAQ',
                    'final' => 'Admissions enquiry',
                ],
                'actions' => [
                    'hero_primary' => 'Ask about a programme',
                    'hero_secondary' => 'Compare programmes',
                    'counsellor_primary' => 'Ask admissions a question',
                    'counsellor_secondary' => 'Compare the programmes',
                    'overview_primary' => 'Compare degree routes',
                    'overview_secondary' => 'Review route details',
                    'final_primary' => 'Go to the enquiry form',
                    'form_submit' => 'Send my enquiry',
                ],
            ],
        ];
    }

    public function up(): void
    {
        $defaults = $this->defaults();

        $this->migrator->update('bachelor_landing_page.content', function ($content) use ($defaults) {
            $content = is_array($content) ? $content : [];

            return array_replace_recursive($defaults, $content);
        });
    }
};
