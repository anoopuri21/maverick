<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private function defaults(): array
    {
        return [
            'ui' => [
                'hero_form_kicker' => 'Talk with admissions',
                'hero_points' => [
                    'one' => 'Online BBA with live lectures',
                    'two' => 'Five GAU BSc titles to explore',
                    'three' => 'Programme-specific entry and study details',
                    'four' => 'Current fees and application documents',
                ],
                'overview_graphic' => [
                    'overline' => 'A degree journey, made clear',
                    'credential_top' => 'YOUR',
                    'credential_bottom' => 'DEGREE',
                    'issuer' => 'Compare the awarding institution',
                    'issuer_note' => 'Check programme-specific details',
                    'caption' => 'Explore bachelor’s routes available to students in the UAE and GCC.',
                    'city_one' => 'Dubai',
                    'city_two' => 'Riyadh',
                    'city_three' => 'Doha',
                    'city_four' => 'Muscat',
                ],
                'overview_guide' => [
                    'kicker' => 'Your degree checklist',
                    'heading' => 'What to compare before choosing a bachelor’s programme',
                    'intro' => 'Use these four questions to assess which route best fits your goals, schedule and academic background.',
                    'award_label' => 'Award and university',
                    'award_text' => 'confirm the awarding institution and exact degree title.',
                    'format_label' => 'Study format',
                    'format_text' => 'ask about live classes, weekly workload, assessments and student support.',
                    'entry_label' => 'Entry route',
                    'entry_text' => 'have diplomas, HNDs or previous credits checked against the university\'s requirements.',
                    'cost_label' => 'Total cost',
                    'cost_text' => 'request the full fee and instalment plan in writing before you enrol.',
                ],
                'overview_routes' => [
                    'bba_title' => 'Online BBA in the UAE',
                    'bba_text' => 'Explore Rushford Business School’s online BBA, delivered with live lectures and listed at 20–24 months. Ask Rushford or admissions to confirm the current specialisation choices, programme length and entry requirements for your intake.',
                    'bba_link' => 'View the BBA route',
                    'gau_title' => 'GAU BSc programmes',
                    'gau_text' => 'Review the GAU BSc titles in the catalogue. Business & Economics faculty programmes require classroom attendance; confirm location, duration, entry and intake availability for your chosen degree with GAU.',
                    'gau_link' => 'Browse the programme catalogue',
                    'additional_title' => 'Additional award and top-up enquiries',
                    'additional_text' => 'A UWS partner listing names BA Global Business (Level 9), but does not establish it as a BA (Hons) route or confirm current delivery details. Ask UWS to verify the exact award and arrangement. Diploma, HND and university-credit holders can also request an individual top-up review.',
                    'additional_link' => 'Check routes and entry points',
                ],
                'overview_footer' => [
                    'lead' => 'Comparing a bachelor’s route in the UAE or GCC?',
                    'text' => 'Check the awarding institution, exact programme, study format, entry requirements, full fee and refund terms in writing before you decide.',
                ],
                'prior_study' => [
                    'heading' => 'Prior study and top-up enquiries',
                    'diploma_title' => 'Diploma or HND',
                    'diploma_text' => 'Share your award certificate, transcript and course details. The relevant institution must confirm whether your qualification fits a listed route.',
                    'credits_title' => 'University credits',
                    'credits_text' => 'Provide official transcripts and module information for individual review. Any credit transfer or advanced entry must be confirmed in writing by the awarding institution.',
                    'before_title' => 'Before you proceed',
                    'before_text' => 'Ask for the exact qualification title, awarding institution, remaining study requirements, fees and refund terms in writing.',
                ],
                'catalogue_ui' => [
                    'index_aria_label' => 'programme listings',
                    'index_first_line' => 'programme',
                    'index_second_line' => 'listings',
                    'browse_subjects' => 'Browse subjects',
                    'select_hint' => 'Select one to filter',
                    'all_subjects' => 'All subjects',
                    'availability_note' => 'Course availability is set by each institution. Confirm the current programme and intake before applying.',
                    'browse_listings' => 'Browse the listings',
                    'table_title' => 'Programme catalogue',
                    'count_prefix' => 'Showing',
                    'count_singular' => 'programme',
                    'count_plural' => 'programmes',
                    'programme_column' => 'Programme',
                    'institution_column' => 'Institution',
                    'subject_column' => 'Subject area',
                    'footnote' => 'Programme titles are listed for comparison; confirm current availability, award details and entry requirements with the institution.',
                ],
                'chrome' => [
                    'marquee' => 'Compare online and on-campus bachelor’s routes for the UAE and GCC.',
                    'nav_partners' => 'Partners',
                    'nav_study_mode' => 'Study mode',
                    'nav_courses' => 'Courses',
                    'nav_documents' => 'Documents',
                    'nav_fees' => 'Fees',
                    'nav_checklist' => 'Checklist',
                    'nav_faq' => 'FAQ',
                    'nav_cta' => 'Enquire',
                    'footer_description' => 'Maverick Business Academy — programme information and admissions guidance for students comparing bachelor’s routes in the UAE and GCC.',
                    'footer_programmes' => 'Programmes',
                    'footer_bba' => 'BBA',
                    'footer_bsc' => 'BSc',
                    'footer_ba' => 'BA Global Business listing',
                    'footer_topup' => 'Top-up route',
                    'footer_company' => 'Company',
                    'footer_universities' => 'Universities',
                    'footer_fees' => 'Fees',
                    'footer_before_apply' => 'Before you apply',
                    'footer_faq' => 'FAQ',
                    'footer_contact' => 'Contact',
                    'footer_contact_options' => 'Contact options',
                    'footer_call' => 'Request an admissions call',
                    'footer_question' => 'Send a programme question',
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
