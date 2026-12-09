<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('bachelor_landing_page.content', [
            'hero' => [
                'heading' => 'Bachelor’s degree routes for students in the UAE and GCC',
                'subheading' => 'Explore Rushford’s online BBA and selected BSc programmes listed by Girne American University. Compare subject areas, study arrangements and entry information, then speak with admissions about the details that matter to you.',
                'form_heading' => 'Get guidance on your bachelor’s options',
                'form_intro' => 'Tell us what you’re looking for. An admissions adviser can help you identify the right questions about programme details, entry and fees.',
            ],
            'overview' => [
                'heading' => 'Bachelor’s degree options for UAE and GCC students',
                'intro' => 'Explore an online BBA from Rushford alongside selected BSc programmes listed by Girne American University (GAU) in North Cyprus. Compare subject options, study arrangements and entry information, then confirm the current details for your preferred programme directly with its awarding institution.',
                'secondary' => 'Your best-fit route depends on your academic background, interests and plans. A UWS partner listing also names BA Global Business (Level 9), while applicants with previous study can ask about top-up eligibility. Confirm the award, delivery arrangements and entry decision with the relevant institution before applying.',
            ],
            'partners' => [
                'heading' => 'Universities and programme providers',
                'intro' => 'These institutions are associated with the routes featured here. Before applying, confirm the awarding body, exact qualification and current delivery arrangements for your chosen programme.',
                'cards' => [
                    ['icon' => 'briefcase', 'title' => 'Rushford Business School', 'description' => 'Online BBA route. Review its study format, specialisations and entry details in the programme section.', 'link_label' => 'Review the BBA route', 'link_url' => '#programmes'],
                    ['icon' => 'book', 'title' => 'Girne American University', 'description' => 'BSc titles listed by GAU in North Cyprus. Confirm each programme’s delivery, duration, attendance and entry details with the university.', 'link_label' => 'Review the BSc route', 'link_url' => '#programmes'],
                    ['icon' => 'award', 'title' => 'University of the West of Scotland', 'description' => 'A partner listing names BA Global Business (Level 9). It does not confirm this as a BA (Hons) award or establish the current delivery arrangement. Verify the exact qualification with UWS before applying.', 'link_label' => 'Review the award note', 'link_url' => '#programmes'],
                    ['icon' => 'layers', 'title' => 'Diploma and top-up pathways', 'description' => 'Previous diploma, HND and university-credit holders can ask for an individual document and entry review before applying.', 'link_label' => 'See document checklist', 'link_url' => '#admission-documents'],
                ],
            ],
            'destinations' => [
                'heading' => 'Study location and delivery',
                'intro' => 'Study arrangements differ by institution and programme. Use these summaries as a starting point and confirm the details for your chosen route before applying.',
                'items' => [
                    ['code' => 'AE', 'title' => 'United Arab Emirates · online study', 'points' => [['text' => 'The Rushford BBA route is online and can be studied from the UAE/GCC.'], ['text' => 'Live lectures.'], ['text' => 'Ask admissions about the available support channels.']], 'note' => 'The GAU BSc is not delivered in the UAE.'],
                    ['code' => 'CY', 'title' => 'North Cyprus · GAU', 'points' => [['text' => 'GAU is based in North Cyprus; confirm the study location for your chosen programme.'], ['text' => 'Business & Economics faculty rules require classroom attendance.'], ['text' => 'Plan travel and visa requirements directly with the university and relevant authorities.'], ['text' => 'Request an individual entry decision and current study plan.']], 'note' => ''],
                ],
            ],
            'programmes' => [
                'heading' => 'Compare bachelor’s and top-up options',
                'intro' => 'Start with the Rushford BBA and GAU BSc options, then explore the additional BA listing and top-up enquiries. Programme availability, entry criteria and delivery arrangements vary, so confirm the current specification with the awarding institution.',
                'routes' => [
                    ['icon' => 'briefcase', 'flow_label' => 'Online BBA', 'title' => 'BBA, Rushford Business School (Switzerland)', 'subtitle' => 'Online with live lectures · listed at 20–24 months', 'description' => 'Study the Rushford BBA online from the UAE, with live lectures. The route is listed at 20–24 months; ask Rushford or admissions to confirm the current duration, specialisation options and entry requirements for your intake.', 'tags' => [['text' => 'Business Administration'], ['text' => 'Marketing'], ['text' => 'Finance'], ['text' => 'Human Resource Management'], ['text' => 'Management Information Systems'], ['text' => 'Hospitality & Tourism Management'], ['text' => 'Project Management']]],
                    ['icon' => 'book', 'flow_label' => 'GAU BSc', 'title' => 'BSc, Girne American University (North Cyprus)', 'subtitle' => 'GAU programmes · confirm study location and format', 'description' => 'GAU’s BSc options are campus-based in North Cyprus. Programme title, duration, attendance and entry terms depend on the specific degree; request the current programme specification and written entry decision from GAU before planning your application.', 'tags' => [['text' => 'Programme-specific format'], ['text' => 'Confirm with GAU']]],
                    ['icon' => 'award', 'flow_label' => 'BA listing', 'title' => 'BA Global Business (Level 9), UWS listing', 'subtitle' => 'Award and delivery details to confirm', 'description' => 'UWS partner information lists BA Global Business (Level 9). The listing does not confirm a BA (Hons) award or current delivery details. Ask UWS for the current programme specification and entry requirements before applying.', 'tags' => [['text' => 'BA Global Business (Level 9) listing'], ['text' => 'Not confirmed as BA (Hons)']]],
                    ['icon' => 'layers', 'flow_label' => 'Top-up enquiry', 'title' => 'Top-up routes for eligible prior study', 'subtitle' => 'Diploma, HND and university-credit holders', 'description' => 'Applicants with prior diploma, HND or university study can ask about a top-up pathway. Eligibility, credit accepted, qualification title and awarding institution depend on an individual review; request written confirmation before applying.', 'tags' => [['text' => 'Individual document review'], ['text' => 'Entry depends on prior study']]],
                ],
            ],
            'catalogue' => [
                'heading' => 'Find your programme by subject',
                'intro' => 'Explore Rushford’s listed BBA specialisations and five BSc titles in GAU programme materials. Availability and entry terms may vary by intake. A UWS partner listing also names BA Global Business (Level 9); ask UWS to confirm its award and delivery details.',
                'rows' => [
                    ['name' => 'BBA Business Administration', 'institution' => 'Rushford Business School', 'subject' => 'Business management', 'filter' => 'Business management'],
                    ['name' => 'BBA Marketing', 'institution' => 'Rushford Business School', 'subject' => 'Marketing', 'filter' => 'Marketing'],
                    ['name' => 'BBA Finance', 'institution' => 'Rushford Business School', 'subject' => 'Finance & accounting', 'filter' => 'Finance & accounting'],
                    ['name' => 'BBA Human Resource Management', 'institution' => 'Rushford Business School', 'subject' => 'Human resources', 'filter' => 'Human resources'],
                    ['name' => 'BBA Management Information Systems', 'institution' => 'Rushford Business School', 'subject' => 'IT & information systems', 'filter' => 'IT & information systems'],
                    ['name' => 'BBA Hospitality & Tourism Management', 'institution' => 'Rushford Business School', 'subject' => 'Hospitality & tourism', 'filter' => 'Hospitality & tourism'],
                    ['name' => 'BBA Project Management', 'institution' => 'Rushford Business School', 'subject' => 'Business management', 'filter' => 'Business management'],
                    ['name' => 'BSc International Business Management', 'institution' => 'Girne American University', 'subject' => 'International business', 'filter' => 'Business management'],
                    ['name' => 'BSc Marketing', 'institution' => 'Girne American University', 'subject' => 'Marketing', 'filter' => 'Marketing'],
                    ['name' => 'BSc Economics', 'institution' => 'Girne American University', 'subject' => 'Economics', 'filter' => 'Economics'],
                    ['name' => 'BSc Management Information Systems', 'institution' => 'Girne American University', 'subject' => 'Information systems', 'filter' => 'IT & information systems'],
                    ['name' => 'BSc Tourism and Hospitality Management', 'institution' => 'Girne American University', 'subject' => 'Hospitality & tourism', 'filter' => 'Hospitality & tourism'],
                    ['name' => 'BA Global Business (Level 9) — exact route to confirm', 'institution' => 'University of the West of Scotland', 'subject' => 'Business management', 'filter' => 'Business management'],
                ],
            ],
            'questions' => [
                'heading' => 'Questions about the bachelor’s routes',
                'items' => [
                    ['icon' => 'laptop', 'question' => 'What is the difference between the two routes?', 'answer' => 'Rushford describes its BBA as online with live lectures. GAU’s Business & Economics faculty requires classroom attendance; confirm the format and timetable for your selected degree with the university.', 'link_label' => '', 'link_url' => ''],
                    ['icon' => 'calendar', 'question' => 'How long are the listed routes?', 'answer' => 'Rushford lists its online BBA at 20–24 months. GAU duration varies by degree; request the current programme specification and intake schedule directly from the university.', 'link_label' => '', 'link_url' => ''],
                    ['icon' => 'file-check', 'question' => 'What entry information is listed?', 'answer' => 'Entry requirements are set by each awarding institution and may vary by programme. Request a written assessment of your qualifications and English-language evidence for your selected route.', 'link_label' => '', 'link_url' => ''],
                    ['icon' => 'doc-stack', 'question' => 'Which documents should I prepare?', 'answer' => 'Start with the personal and academic documents in the checklist. Campus or visa-stage documents may also apply to the GAU route.', 'link_label' => 'View the documents checklist', 'link_url' => '#admission-documents'],
                    ['icon' => 'coins', 'question' => 'How do I compare fees?', 'answer' => 'Request a current itemised quote for your route and intake. Check which charges, instalments and refund terms are included.', 'link_label' => 'Review fee guidance', 'link_url' => '#fees'],
                    ['icon' => 'message', 'question' => 'Can I ask admissions to check my previous study?', 'answer' => 'Yes. Share your transcript and qualification documents so the relevant team can review them against the route’s entry requirements. Any decision should be confirmed in writing.', 'link_label' => '', 'link_url' => ''],
                ],
            ],
            'benefits' => [
                'heading' => 'Choose a programme that fits your plans',
                'intro' => 'Compare study format, duration and entry requirements alongside fees, location and your other commitments.',
                'cards' => [
                    ['icon' => 'laptop', 'title' => 'Study format', 'text' => 'Rushford describes its BBA as online with live lectures. GAU Business & Economics faculty rules require classroom attendance; confirm the study location and attendance terms for your selected programme with the university.', 'link_label' => '', 'link_url' => ''],
                    ['icon' => 'calendar', 'title' => 'Time commitment', 'text' => 'Review the stated route durations side by side, then ask admissions how the programme schedule and assessment pattern apply to your intake.', 'link_label' => 'Compare durations', 'link_url' => '#cost-time-advantage'],
                    ['icon' => 'file-check', 'title' => 'Application clarity', 'text' => 'Get route-specific entry decisions, document requirements, fee details and refund terms in writing before you decide.', 'link_label' => 'Review the checklist', 'link_url' => '#admission-documents'],
                ],
                'callout_title' => 'Compare like with like.',
                'callout_text' => 'Check the exact award, study schedule, entry requirements and full fee for your chosen programme and intake.',
                'callout_link_label' => 'See what to confirm',
                'callout_link_url' => '#route-checklist',
            ],
            'audience' => [
                'heading' => 'Options for different study goals',
                'cards' => [
                    ['title' => 'School leavers and families', 'text' => 'Compare Rushford’s online BBA with GAU’s BSc titles. Ask about entry criteria, study location and documents for the programme you are considering.', 'link_label' => 'Compare the routes', 'link_url' => '#programmes'],
                    ['title' => 'Working professionals', 'text' => 'Compare the Rushford BBA’s online lectures with classroom attendance for GAU Business & Economics programmes. Check the weekly schedule and location against your work commitments.', 'link_label' => 'Review study formats', 'link_url' => '#programmes'],
                    ['title' => 'Diploma, HND and credit holders', 'text' => 'Share your previous award and transcripts for an individual entry review. Ask which documents are needed and wait for the outcome in writing.', 'link_label' => 'View the document checklist', 'link_url' => '#admission-documents'],
                ],
            ],
            'process' => [
                'heading' => 'How to compare and apply',
                'steps' => [
                    ['icon' => 'message', 'title' => 'Share your route preference', 'text' => 'Tell admissions which programme you are considering, where you plan to study and what you have previously completed.'],
                    ['icon' => 'file-check', 'title' => 'Provide the relevant documents', 'text' => 'Use the checklist below as a starting point. The final document list depends on your track and is confirmed in your written offer.'],
                    ['icon' => 'coins', 'title' => 'Review the written plan', 'text' => 'Check the programme, awarding institution, delivery format, entry decision, fees, instalments and refund terms before you decide.'],
                    ['icon' => 'rocket', 'title' => 'Proceed only when details are clear', 'text' => 'Admissions can explain the next application steps for the route you select. Ask for any route-specific requirement you are unsure about in writing.'],
                ],
                'audience_heading' => 'Who may apply',
                'audience_cards' => [
                    ['title' => 'School leavers', 'text' => 'Ask about entry requirements for the online BBA or your selected GAU BSc programme.'],
                    ['title' => 'Applicants comparing online and campus study', 'text' => 'Check location, attendance and weekly study expectations for each route.'],
                    ['title' => 'Applicants with prior study', 'text' => 'Provide transcripts and award documents for an individual route review.'],
                ],
            ],
            'documents' => [
                'heading' => 'Documents Required for Admission',
                'intro' => 'Use this as a preparation checklist. Your written offer confirms the final documents for your chosen route.',
                'groups' => [
                    ['number' => '01', 'title' => 'Personal documents', 'qualifier' => '', 'items' => [['text' => 'Passport copy'], ['text' => 'Passport-size photograph'], ['text' => 'Emirates ID copy, if applicable'], ['text' => 'Updated CV, if applicable']]],
                    ['number' => '02', 'title' => 'Academic documents', 'qualifier' => '', 'items' => [['text' => 'High school / Grade 12 certificate or equivalent'], ['text' => 'Transcripts / mark sheets'], ['text' => 'Previous diploma documents, if applicable'], ['text' => 'English evidence, if required']]],
                    ['number' => '03', 'title' => 'On-campus / visa stage', 'qualifier' => 'GAU track only', 'items' => [['text' => 'Financial proof, if required'], ['text' => 'Accommodation details, if required'], ['text' => 'Travel insurance, if required'], ['text' => 'Medical documents, if required'], ['text' => 'Documents requested by the embassy or university']]],
                ],
                'note' => 'The final list is confirmed in your written offer — requirements vary by track.',
            ],
            'value' => [
                'heading' => 'Compare cost and study duration',
                'intro' => 'Study duration and total fees vary by programme and intake. Compare current information from each institution before deciding which route to pursue.',
                'cards' => [
                    ['label' => 'TIME', 'title' => 'Compare stated durations', 'text' => 'Rushford lists its online BBA at 20–24 months. GAU duration depends on the specific degree; compare each current study plan rather than assuming the same timeline across programmes.', 'link_label' => '', 'link_url' => ''],
                    ['label' => 'COST', 'title' => 'Ask for the full fee plan', 'text' => 'Request a written quotation covering tuition, registration, VAT where applicable, project or attestation costs, instalments and refund terms.', 'link_label' => 'Review Fees', 'link_url' => '#fees'],
                    ['label' => 'FLEXIBILITY', 'title' => 'Online or on campus', 'text' => 'Study the Rushford BBA online from the UAE/GCC. For GAU, confirm the programme’s location and classroom attendance requirements with the university before planning travel.', 'link_label' => '', 'link_url' => ''],
                ],
            ],
            'fees' => [
                'heading' => 'Request a current fee plan for your chosen route',
                'intro' => 'Fees vary by programme and intake. Ask admissions for a current, itemised quotation for the route you are considering.',
                'list_heading' => 'What to ask admissions to include',
                'items' => [
                    ['icon' => 'coins', 'title' => 'Full programme charges', 'text' => 'Ask which tuition and registration charges apply to your route.'],
                    ['icon' => 'file-check', 'title' => 'Additional costs', 'text' => 'Confirm VAT, project or attestation costs where applicable.'],
                    ['icon' => 'calendar', 'title' => 'Payment and refund terms', 'text' => 'Request the instalment schedule, due dates and refund conditions in writing.'],
                ],
                'compare_kicker' => 'Before you compare',
                'compare_heading' => 'Ask for like-for-like quotations',
                'compare_paragraph_one' => 'Request an itemised quote for the Rushford BBA and, if relevant, the GAU BSc.',
                'compare_paragraph_two' => 'Check that each quote clearly identifies its route, included charges, payment schedule and refund conditions.',
                'compare_link_label' => 'Review cost and time factors',
                'note' => 'A fee comparison is only useful when the route, duration, included charges, payment schedule and refund terms are clear.',
                'cta_label' => 'Ask about route and fees',
            ],
            'checklist' => [
                'heading' => 'What to confirm for your bachelor’s route',
                'intro' => 'Admissions support covers programme information, application documents and fee details for the listed routes. For requirements outside those areas, contact the relevant organisation directly.',
                'items' => [
                    ['title' => 'Programme and awarding body', 'text' => 'Confirm the exact programme title, awarding institution and qualification stated in your application documents.'],
                    ['title' => 'Study format and location', 'text' => 'Confirm whether your selected route is online or on campus, its duration, attendance expectations and study location.'],
                    ['title' => 'Entry and documents', 'text' => 'Ask for an individual entry decision and the final document list in your written offer.'],
                    ['title' => 'Fees and terms', 'text' => 'Request the itemised fee plan, payment schedule and refund terms before you enrol.'],
                ],
            ],
            'counsellor' => [
                'heading' => 'Talk through the route details with admissions',
                'intro' => 'Share your preferred programme, current location and previous study. Admissions can explain the listed route format, help identify which documents to prepare and direct you to the written fee details for your chosen intake.',
                'secondary' => 'If you are comparing study from the UAE/GCC with the GAU campus route, ask specifically about duration, attendance, location and any route-specific application requirements.',
            ],
            'faq' => [
                'heading' => 'Bachelor’s route questions',
                'items' => [
                    ['question' => 'Which routes are featured here?', 'answer' => 'The main options featured are Rushford’s online BBA and GAU’s BSc programmes. A UWS partner listing also names BA Global Business (Level 9), and eligible applicants may ask about top-up study. Confirm the current award and delivery details with the relevant institution.'],
                    ['question' => 'How long are the Rushford BBA and GAU BSc routes?', 'answer' => 'Rushford lists its online BBA at 20–24 months. GAU duration is programme-specific; request the current study plan and intake dates directly from the university.'],
                    ['question' => 'What entry details are listed?', 'answer' => 'Admission and English-language requirements are set by the relevant university and can depend on the programme and applicant. Request an individual written assessment before applying.'],
                    ['question' => 'Is classroom attendance required for GAU Business & Economics programmes?', 'answer' => 'GAU’s Business & Economics faculty states that classroom attendance is required for its courses. Confirm the current location and attendance rules for your specific programme and intake with the university.'],
                    ['question' => 'What documents should I prepare?', 'answer' => 'Start with the personal and academic documents in the checklist. Further documents may be requested for the GAU on-campus or visa stage. The final list is confirmed in your written offer.', 'link_label' => 'See the admission documents checklist', 'link_url' => '#admission-documents'],
                    ['question' => 'How do I find out the fees?', 'answer' => 'Request an itemised, current quotation for your chosen route and intake. Check included charges, instalments and refund terms before making a decision.', 'link_label' => 'Review fee guidance', 'link_url' => '#fees'],
                    ['question' => 'Can previous diploma or university study be reviewed?', 'answer' => 'Share your award certificates and transcripts with admissions for an individual route review. Any entry or credit decision should be confirmed in writing by the relevant institution.'],
                ],
            ],
            'final' => [
                'heading' => 'Let’s discuss your bachelor’s study options.',
                'intro' => 'Use the enquiry form to share your preferred route, current location and any previous study you would like admissions to review.',
                'reassurance' => [
                    ['icon' => 'coins', 'text' => 'Request current fee details.'],
                    ['icon' => 'phone', 'text' => 'Ask admissions about the route you selected.'],
                    ['icon' => 'file-check', 'text' => 'Request programme, awarding body and payment terms in writing.'],
                    ['icon' => 'message', 'text' => 'Include your route and document questions.'],
                ],
            ],
        ]);
    }
};
