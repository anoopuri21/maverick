<?php

namespace App\Support;

class ZapierEvents
{
    public const CONTACT_SUBMITTED = 'contact.submitted';

    public const CAREER_APPLICATION_SUBMITTED = 'career.application_submitted';

    public const NEWSLETTER_SUBSCRIBED = 'newsletter.subscribed';

    public const PROGRAM_ENQUIRY_SUBMITTED = 'program.enquiry_submitted';

    public const MBA_MASTERS_LANDING_ENQUIRY_SUBMITTED = 'mba_masters_landing.enquiry_submitted';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::CONTACT_SUBMITTED => 'Contact form submitted',
            self::CAREER_APPLICATION_SUBMITTED => 'Career application submitted',
            self::NEWSLETTER_SUBSCRIBED => 'Newsletter signup',
            self::PROGRAM_ENQUIRY_SUBMITTED => 'Programme enquiry submitted',
            self::MBA_MASTERS_LANDING_ENQUIRY_SUBMITTED => 'MBA/Master landing enquiry submitted',
        ];
    }
}
