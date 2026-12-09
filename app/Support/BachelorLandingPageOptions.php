<?php

namespace App\Support;

final class BachelorLandingPageOptions
{
    /** @return array<string, string> */
    public static function icons(): array
    {
        return [
            'briefcase' => 'Briefcase',
            'book' => 'Book',
            'award' => 'Award',
            'layers' => 'Layers',
            'laptop' => 'Laptop',
            'calendar' => 'Calendar',
            'file-check' => 'Document check',
            'message' => 'Message',
            'coins' => 'Coins',
            'rocket' => 'Rocket',
            'phone' => 'Phone',
            'doc-stack' => 'Document stack',
        ];
    }

    /** @return array<string, string> */
    public static function anchors(): array
    {
        return [
            '' => 'No link',
            '#programmes' => 'Programme options',
            '#admission-documents' => 'Admission documents',
            '#cost-time-advantage' => 'Cost and duration',
            '#fees' => 'Fees',
            '#route-checklist' => 'Route checklist',
            '#faq' => 'FAQ',
        ];
    }

    /** @return array<string, string> */
    public static function partnerAnchors(): array
    {
        return [
            '#programmes' => 'Programme options',
            '#admission-documents' => 'Admission documents',
            '#fees' => 'Fees',
            '#faq' => 'FAQ',
        ];
    }

    /** @return array<string, string> */
    public static function faqAnchors(): array
    {
        return [
            '' => 'No link',
            '#admission-documents' => 'Admission documents',
            '#fees' => 'Fees',
        ];
    }

    /** @return array<string, string> */
    public static function subjectFilters(): array
    {
        return [
            'Business management' => 'Business management',
            'Marketing' => 'Marketing',
            'Finance & accounting' => 'Finance & accounting',
            'Economics' => 'Economics',
            'Human resources' => 'Human resources',
            'IT & information systems' => 'IT & information systems',
            'Hospitality & tourism' => 'Hospitality & tourism',
            'Psychology' => 'Psychology',
            'Other subjects' => 'Other subjects',
        ];
    }
}
