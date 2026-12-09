<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Settings\BachelorLandingPageSettings;
use App\Support\BachelorLandingPageContentDefaults;
use App\Support\BachelorLandingPageOptions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManageContent extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Landing Pages';

    protected static ?string $navigationLabel = 'Bachelor Landing Page — Content';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-content';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );
        $this->normalizeContentLists($content);

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_content_hint')
                    ->label('')
                    ->content('Manage the Bachelor landing page by topic using the tabs below. Programme listings come from the programme database; enquiry form fields and labels are fixed.'),
                Tabs::make('Bachelor landing page content')
                    ->tabs([
                        Tab::make('Hero & overview')
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Section::make('Hero highlights')
                                    ->description('Keep these points consistent with the currently reviewed route information.')
                                    ->schema([
                                        TextInput::make('content.ui.hero_graphic.title')->label('Hero graphic title')->required()->maxLength(60),
                                        TextInput::make('content.ui.hero_graphic.location_line')->label('Hero graphic location line')->required()->maxLength(80),
                                        TextInput::make('content.ui.hero_form_kicker')->label('Enquiry panel kicker')->required()->maxLength(100),
                                        TextInput::make('content.ui.hero_points.one')->label('Highlight 1')->required()->maxLength(180),
                                        TextInput::make('content.ui.hero_points.two')->label('Highlight 2')->required()->maxLength(180),
                                        TextInput::make('content.ui.hero_points.three')->label('Highlight 3')->required()->maxLength(180),
                                        TextInput::make('content.ui.hero_points.four')->label('Highlight 4')->required()->maxLength(180),
                                    ])
                                    ->columns(2),
                                Section::make('Study overview guide and route cards')
                                    ->description('Copy only. The graphic, card count, order, iconography and layout stay fixed; confirm provider details before changing route wording.')
                                    ->schema([
                                        TextInput::make('content.ui.overview_graphic.overline')->label('Graphic overline')->required()->maxLength(100),
                                        TextInput::make('content.ui.overview_graphic.credential_top')->label('Graphic credential line 1')->required()->maxLength(30),
                                        TextInput::make('content.ui.overview_graphic.credential_bottom')->label('Graphic credential line 2')->required()->maxLength(30),
                                        TextInput::make('content.ui.overview_graphic.issuer')->label('Graphic issuer prompt')->required()->maxLength(140),
                                        TextInput::make('content.ui.overview_graphic.issuer_note')->label('Graphic detail prompt')->required()->maxLength(140),
                                        $this->richEditor('content.ui.overview_graphic.caption')->label('Graphic caption')->required()->maxLength(300)->columnSpanFull(),
                                        TextInput::make('content.ui.overview_graphic.city_one')->label('Graphic city 1')->required()->maxLength(24),
                                        TextInput::make('content.ui.overview_graphic.city_two')->label('Graphic city 2')->required()->maxLength(24),
                                        TextInput::make('content.ui.overview_graphic.city_three')->label('Graphic city 3')->required()->maxLength(24),
                                        TextInput::make('content.ui.overview_graphic.city_four')->label('Graphic city 4')->required()->maxLength(24),
                                        TextInput::make('content.ui.overview_guide.kicker')->label('Guide kicker')->required()->maxLength(100),
                                        TextInput::make('content.ui.overview_guide.heading')->label('Guide heading')->required()->maxLength(180)->columnSpanFull(),
                                        $this->richEditor('content.ui.overview_guide.intro')->label('Guide introduction')->required()->maxLength(400)->columnSpanFull(),
                                        TextInput::make('content.ui.overview_guide.award_label')->label('Question 1 label')->required()->maxLength(80),
                                        $this->richEditor('content.ui.overview_guide.award_text')->label('Question 1 text')->required()->maxLength(300),
                                        TextInput::make('content.ui.overview_guide.format_label')->label('Question 2 label')->required()->maxLength(80),
                                        $this->richEditor('content.ui.overview_guide.format_text')->label('Question 2 text')->required()->maxLength(300),
                                        TextInput::make('content.ui.overview_guide.entry_label')->label('Question 3 label')->required()->maxLength(80),
                                        $this->richEditor('content.ui.overview_guide.entry_text')->label('Question 3 text')->required()->maxLength(300),
                                        TextInput::make('content.ui.overview_guide.cost_label')->label('Question 4 label')->required()->maxLength(80),
                                        $this->richEditor('content.ui.overview_guide.cost_text')->label('Question 4 text')->required()->maxLength(300),
                                        TextInput::make('content.ui.overview_routes.bba_title')->label('BBA route card title')->required()->maxLength(160),
                                        $this->richEditor('content.ui.overview_routes.bba_text')->label('BBA route card copy')->required()->maxLength(700)->columnSpanFull(),
                                        TextInput::make('content.ui.overview_routes.bba_link')->label('BBA route link label')->required()->maxLength(100),
                                        TextInput::make('content.ui.overview_routes.gau_title')->label('GAU route card title')->required()->maxLength(160),
                                        $this->richEditor('content.ui.overview_routes.gau_text')->label('GAU route card copy')->required()->maxLength(700)->columnSpanFull(),
                                        TextInput::make('content.ui.overview_routes.gau_link')->label('GAU route link label')->required()->maxLength(100),
                                        TextInput::make('content.ui.overview_routes.additional_title')->label('Additional route card title')->required()->maxLength(180),
                                        $this->richEditor('content.ui.overview_routes.additional_text')->label('Additional route card copy')->required()->maxLength(1000)->columnSpanFull(),
                                        TextInput::make('content.ui.overview_routes.additional_link')->label('Additional route link label')->required()->maxLength(100),
                                        TextInput::make('content.ui.overview_footer.lead')->label('Overview footer lead')->required()->maxLength(180)->columnSpanFull(),
                                        $this->richEditor('content.ui.overview_footer.text')->label('Overview footer copy')->required()->maxLength(400)->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Prior study copy')
                                    ->description('Keep eligibility and credit-transfer decisions institution-specific; do not imply guaranteed entry or advanced standing.')
                                    ->schema([
                                        TextInput::make('content.ui.prior_study.heading')->label('Section heading')->required()->maxLength(180)->columnSpanFull(),
                                        TextInput::make('content.ui.prior_study.diploma_title')->label('Diploma card title')->required()->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.diploma_text')->label('Diploma card copy')->required()->maxLength(600),
                                        TextInput::make('content.ui.prior_study.credits_title')->label('University credits card title')->required()->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.credits_text')->label('University credits card copy')->required()->maxLength(600),
                                        TextInput::make('content.ui.prior_study.before_title')->label('Before proceeding card title')->required()->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.before_text')->label('Before proceeding card copy')->required()->maxLength(600),
                                    ])
                                    ->columns(2),
                                Section::make('Hero and enquiry panel')
                                    ->schema([
                                        TextInput::make('content.hero.heading')->label('Hero heading')->required()->maxLength(180)->columnSpanFull(),
                                        $this->richEditor('content.hero.subheading')->label('Hero introduction')->required()->maxLength(1200)->columnSpanFull(),
                                        TextInput::make('content.hero.form_heading')->label('Enquiry panel heading')->required()->maxLength(140),
                                        $this->richEditor('content.hero.form_intro')->label('Enquiry panel introduction')->required()->maxLength(600),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Page content')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Tabs::make('Section headings and introductions')
                                    ->tabs([
                                        Tab::make('Overview & routes')
                                            ->schema([
                                                $this->copyFields('overview', 'Programme overview'),
                                                $this->richEditor('content.overview.secondary')->label('Programme overview — additional paragraph')->maxLength(1400)->columnSpanFull(),
                                                $this->copyFields('partners', 'Universities and providers'),
                                                $this->copyFields('destinations', 'Study location and delivery'),
                                                $this->copyFields('programmes', 'Programme options'),
                                                $this->copyFields('catalogue', 'Programme directory'),
                                            ]),
                                        Tab::make('Advice & requirements')
                                            ->schema([
                                                $this->copyFields('questions', 'Route questions'),
                                                $this->copyFields('benefits', 'Benefits'),
                                                $this->copyFields('audience', 'Audience'),
                                                $this->copyFields('process', 'Application steps'),
                                                $this->copyFields('documents', 'Admission documents'),
                                                $this->copyFields('value', 'Cost and duration'),
                                                $this->copyFields('fees', 'Fees'),
                                                $this->copyFields('checklist', 'Route checklist'),
                                            ]),
                                        Tab::make('Support & next steps')
                                            ->schema([
                                                $this->copyFields('counsellor', 'Admissions support'),
                                                $this->richEditor('content.counsellor.secondary')->label('Admissions support — additional paragraph')->maxLength(1000)->columnSpanFull(),
                                                $this->copyFields('faq', 'FAQ'),
                                                $this->copyFields('final', 'Final call to action'),
                                            ]),
                                    ])
                                    ->columnSpanFull(),
                                Section::make('Institution cards')
                                    ->description('Keep descriptions aligned with the current public route information.')
                                    ->schema([
                                        Repeater::make('content.partners.cards')
                                            ->label('Provider and pathway cards')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options($this->iconOptions())->required(),
                                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                                $this->richEditor('description')->label('Description')->required()->maxLength(900)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Link label')->required()->maxLength(100),
                                                Select::make('link_url')->label('Link target')->options([
                                                    '#programmes' => 'Programme options',
                                                    '#admission-documents' => 'Admission documents',
                                                    '#fees' => 'Fees',
                                                    '#faq' => 'FAQ',
                                                ])->required(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add provider card')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Study destinations')
                                    ->schema([
                                        Repeater::make('content.destinations.items')
                                            ->label('Destination cards')
                                            ->schema([
                                                TextInput::make('code')->label('Short code')->required()->maxLength(3),
                                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                                Repeater::make('points')
                                                    ->label('Points')
                                                    ->schema([TextInput::make('text')->label('Text')->required()->maxLength(500)])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add point')
                                                    ->columnSpanFull(),
                                                $this->richEditor('note')->label('Optional note')->maxLength(500)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add destination')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Programme route cards')
                                    ->description('Copy and specialisation tags are editable; avoid changing programme claims without current provider confirmation.')
                                    ->schema([
                                        Repeater::make('content.programmes.routes')
                                            ->label('Routes')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options($this->iconOptions())->required(),
                                                TextInput::make('flow_label')->label('Flow label')->required()->maxLength(60),
                                                TextInput::make('title')->label('Programme title')->required()->maxLength(180)->columnSpanFull(),
                                                TextInput::make('subtitle')->label('Subtitle')->required()->maxLength(180)->columnSpanFull(),
                                                $this->richEditor('description')->label('Description')->required()->maxLength(1200)->columnSpanFull(),
                                                Repeater::make('tags')
                                                    ->label('Tags')
                                                    ->schema([TextInput::make('text')->label('Tag')->required()->maxLength(100)])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add tag')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add route')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Audience cards')
                                    ->schema([
                                        Repeater::make('content.audience.cards')
                                            ->label('Audience cards')
                                            ->schema([
                                                TextInput::make('title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(900)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Link label')->required()->maxLength(100),
                                                Select::make('link_url')->label('Link target')->options($this->anchorOptions())->required(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add audience card')->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Admissions & fees')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Section::make('Benefits and callout')
                                    ->schema([
                                        Repeater::make('content.benefits.cards')
                                            ->label('Comparison cards')
                                            ->schema([
                                                Select::make('icon')->options($this->iconOptions())->required(),
                                                TextInput::make('title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(1000)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add comparison card')->columnSpanFull(),
                                        TextInput::make('content.benefits.callout_title')->label('Callout lead')->maxLength(120),
                                        $this->richEditor('content.benefits.callout_text')->label('Callout text')->maxLength(500),
                                        TextInput::make('content.benefits.callout_link_label')->label('Callout link label')->maxLength(100),
                                        Select::make('content.benefits.callout_link_url')->label('Callout link target')->options($this->anchorOptions()),
                                    ])
                                    ->columns(2),
                                Section::make('Application steps and applicant groups')
                                    ->schema([
                                        Repeater::make('content.process.steps')
                                            ->label('Application steps')
                                            ->schema([
                                                Select::make('icon')->options($this->iconOptions())->required(),
                                                TextInput::make('title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(800)->columnSpanFull(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add step')->columnSpanFull(),
                                        TextInput::make('content.process.audience_heading')->label('Applicant group heading')->maxLength(140),
                                        Repeater::make('content.process.audience_cards')
                                            ->label('Applicant cards')
                                            ->schema([
                                                TextInput::make('title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(600)->columnSpanFull(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add applicant card')->columnSpanFull(),
                                    ]),
                                Section::make('Admission document groups')
                                    ->schema([
                                        Repeater::make('content.documents.groups')
                                            ->label('Document groups')
                                            ->schema([
                                                TextInput::make('number')->label('Display number')->required()->maxLength(3),
                                                TextInput::make('title')->required()->maxLength(120),
                                                TextInput::make('qualifier')->label('Optional qualifier')->maxLength(60),
                                                Repeater::make('items')
                                                    ->label('Checklist items')
                                                    ->schema([TextInput::make('text')->required()->maxLength(240)])
                                                    ->defaultItems(0)->reorderable()->addActionLabel('Add document')->columnSpanFull(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add document group')->columnSpanFull(),
                                        $this->richEditor('content.documents.note')->label('Closing note')->maxLength(500)->columnSpanFull(),
                                    ]),
                                Section::make('Cost and duration cards')
                                    ->schema([
                                        Repeater::make('content.value.cards')
                                            ->label('Comparison cards')
                                            ->schema([
                                                TextInput::make('label')->label('Short label')->required()->maxLength(40),
                                                TextInput::make('title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(900)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add comparison card')->columnSpanFull(),
                                    ]),
                                Section::make('Fee guidance')
                                    ->schema([
                                        TextInput::make('content.fees.list_heading')->label('Fee list heading')->maxLength(140),
                                        Repeater::make('content.fees.items')
                                            ->label('Fee questions')
                                            ->schema([
                                                Select::make('icon')->options($this->iconOptions())->required(),
                                                TextInput::make('title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(600)->columnSpanFull(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add fee detail')->columnSpanFull(),
                                        TextInput::make('content.fees.compare_kicker')->label('Quote comparison eyebrow')->maxLength(100),
                                        TextInput::make('content.fees.compare_heading')->label('Quote comparison heading')->maxLength(140),
                                        $this->richEditor('content.fees.compare_paragraph_one')->label('Quote comparison paragraph 1')->maxLength(500),
                                        $this->richEditor('content.fees.compare_paragraph_two')->label('Quote comparison paragraph 2')->maxLength(500),
                                        TextInput::make('content.fees.compare_link_label')->label('Quote comparison link label')->maxLength(100),
                                        $this->richEditor('content.fees.note')->label('Closing guidance')->maxLength(500)->columnSpanFull(),
                                        TextInput::make('content.fees.cta_label')->label('Enquiry CTA label')->maxLength(100),
                                    ])
                                    ->columns(2),
                                Section::make('Before-you-apply checklist')
                                    ->schema([
                                        Repeater::make('content.checklist.items')
                                            ->label('Checklist cards')
                                            ->schema([
                                                TextInput::make('title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Copy')->required()->maxLength(700)->columnSpanFull(),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                            ->addActionLabel('Add checklist item')->columnSpanFull(),
                                    ]),
                                Section::make('Final reassurance cards')
                                    ->schema([
                                        Repeater::make('content.final.reassurance')
                                            ->label('Reassurance points')
                                            ->schema([
                                                Select::make('icon')->options($this->iconOptions())->required(),
                                                TextInput::make('text')->required()->maxLength(180),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['text'] ?? null)
                                            ->addActionLabel('Add reassurance point')->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('FAQ & catalogue')
                            ->icon('heroicon-o-question-mark-circle')
                            ->schema([
                                Section::make('Programme catalogue')
                                    ->description('This directory is populated automatically from active Bachelor programmes with public slugs. Add, edit, activate or delete programmes in the programme management area; the landing page updates from those records.')
                                    ->schema([
                                        Placeholder::make('catalogue_source')
                                            ->label('Directory source')
                                            ->content('Active programmes in the Bachelor and Bachelors categories. Inactive drafts and records without a public slug are not displayed.'),
                                    ]),
                                Section::make('Programme catalogue interface copy')
                                    ->description('Subject filters are a fixed taxonomy used by the catalogue. Edit their wording only through the reviewed taxonomy, not arbitrary filter values.')
                                    ->schema([
                                        TextInput::make('content.ui.catalogue_ui.index_aria_label')->label('Listing count accessibility label')->required()->maxLength(80),
                                        TextInput::make('content.ui.catalogue_ui.index_first_line')->label('Listing count first line')->required()->maxLength(40),
                                        TextInput::make('content.ui.catalogue_ui.index_second_line')->label('Listing count second line')->required()->maxLength(40),
                                        TextInput::make('content.ui.catalogue_ui.browse_subjects')->label('Filter heading')->required()->maxLength(100),
                                        TextInput::make('content.ui.catalogue_ui.select_hint')->label('Filter hint')->required()->maxLength(100),
                                        TextInput::make('content.ui.catalogue_ui.all_subjects')->label('All subjects label')->required()->maxLength(100),
                                        $this->richEditor('content.ui.catalogue_ui.availability_note')->label('Availability note')->required()->maxLength(300)->columnSpanFull(),
                                        TextInput::make('content.ui.catalogue_ui.browse_listings')->label('Results eyebrow')->required()->maxLength(100),
                                        TextInput::make('content.ui.catalogue_ui.table_title')->label('Results heading')->required()->maxLength(140),
                                        TextInput::make('content.ui.catalogue_ui.count_prefix')->label('Count prefix')->required()->maxLength(40),
                                        TextInput::make('content.ui.catalogue_ui.count_singular')->label('Singular count label')->required()->maxLength(40),
                                        TextInput::make('content.ui.catalogue_ui.count_plural')->label('Plural count label')->required()->maxLength(40),
                                        TextInput::make('content.ui.catalogue_ui.programme_column')->label('Programme column heading')->required()->maxLength(80),
                                        TextInput::make('content.ui.catalogue_ui.institution_column')->label('Institution column heading')->required()->maxLength(80),
                                        TextInput::make('content.ui.catalogue_ui.subject_column')->label('Subject column heading')->required()->maxLength(80),
                                        $this->richEditor('content.ui.catalogue_ui.footnote')->label('Catalogue footnote')->required()->maxLength(400)->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Route questions')
                                    ->schema([
                                        Repeater::make('content.questions.items')
                                            ->label('Question and answer cards')
                                            ->schema([
                                                Select::make('icon')->options($this->iconOptions())->required(),
                                                TextInput::make('question')->required()->maxLength(220),
                                                $this->richEditor('answer')->required()->maxLength(1200)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                                            ])
                                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                                            ->addActionLabel('Add route question')->columnSpanFull(),
                                    ]),
                                Section::make('Frequently asked questions')
                                    ->schema([
                                        Repeater::make('content.faq.items')
                                            ->label('FAQ items')
                                            ->schema([
                                                TextInput::make('question')->label('Question')->required()->maxLength(240),
                                                $this->richEditor('answer')->label('Answer')->required()->maxLength(1800)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options([
                                                    '' => 'No link',
                                                    '#admission-documents' => 'Admission documents',
                                                    '#fees' => 'Fees',
                                                ]),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                                            ->addActionLabel('Add FAQ')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Page labels & navigation')
                            ->icon('heroicon-o-bars-3')
                            ->schema([
                                Section::make('Page microcopy')
                                    ->description('Edit section eyebrow labels and action labels. Programme details, form field names and security behaviour are controlled separately and are not changed here.')
                                    ->schema([
                                        ...$this->microcopyFields('eyebrows', [
                                            'overview' => 'Study overview eyebrow',
                                            'partners' => 'Provider cards eyebrow',
                                            'destinations' => 'Study destinations eyebrow',
                                            'programmes' => 'Programme options eyebrow',
                                            'catalogue' => 'Programme catalogue eyebrow',
                                            'questions' => 'Route questions eyebrow',
                                            'benefits' => 'Benefits eyebrow',
                                            'audience' => 'Audience eyebrow',
                                            'process' => 'Application steps eyebrow',
                                            'documents' => 'Documents eyebrow',
                                            'value' => 'Cost and duration eyebrow',
                                            'fees' => 'Fees eyebrow',
                                            'checklist' => 'Route checklist eyebrow',
                                            'counsellor' => 'Admissions support eyebrow',
                                            'faq' => 'FAQ eyebrow',
                                            'final' => 'Final enquiry eyebrow',
                                        ]),
                                        ...$this->microcopyFields('actions', [
                                            'hero_primary' => 'Hero primary action',
                                            'hero_secondary' => 'Hero secondary action',
                                            'counsellor_primary' => 'Admissions primary action',
                                            'counsellor_secondary' => 'Admissions secondary action',
                                            'overview_primary' => 'Overview primary action',
                                            'overview_secondary' => 'Overview secondary action',
                                            'final_primary' => 'Final enquiry action',
                                        ]),
                                    ])
                                    ->columns(2),
                                Section::make('Page navigation and footer copy')
                                    ->description('Link targets and order stay fixed to preserve the page navigation and layout.')
                                    ->schema([
                                        TextInput::make('content.ui.chrome.preloader_brand')->label('Preloader brand name')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.preloader_line_one')->label('Preloader line 1')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.preloader_line_two')->label('Preloader line 2')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.logo_alt')->label('Logo alternative text')->required()->maxLength(140),
                                        TextInput::make('content.ui.chrome.footer_brand')->label('Footer brand name')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.copyright_name')->label('Copyright name')->required()->maxLength(120),
                                        TextInput::make('content.ui.chrome.floating_form_label')->label('Floating enquiry link accessible label')->required()->maxLength(140),
                                        TextInput::make('content.ui.chrome.marquee')->label('Top message')->required()->maxLength(180)->columnSpanFull(),
                                        TextInput::make('content.ui.chrome.nav_partners')->label('Navigation: partners')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_study_mode')->label('Navigation: study mode')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_courses')->label('Navigation: courses')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_documents')->label('Navigation: documents')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_fees')->label('Navigation: fees')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_checklist')->label('Navigation: checklist')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_faq')->label('Navigation: FAQ')->required()->maxLength(50),
                                        TextInput::make('content.ui.chrome.nav_cta')->label('Navigation action')->required()->maxLength(50),
                                        $this->richEditor('content.ui.chrome.footer_description')->label('Footer description')->required()->maxLength(400)->columnSpanFull(),
                                        TextInput::make('content.ui.chrome.footer_programmes')->label('Footer: programmes heading')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_bba')->label('Footer: BBA link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_bsc')->label('Footer: BSc link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_ba')->label('Footer: BA listing link')->required()->maxLength(100),
                                        TextInput::make('content.ui.chrome.footer_topup')->label('Footer: top-up link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_company')->label('Footer: company heading')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_universities')->label('Footer: universities link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_fees')->label('Footer: fees link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_before_apply')->label('Footer: checklist link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_faq')->label('Footer: FAQ link')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_contact')->label('Footer: contact heading')->required()->maxLength(80),
                                        TextInput::make('content.ui.chrome.footer_contact_options')->label('Footer: contact options link')->required()->maxLength(100),
                                        TextInput::make('content.ui.chrome.footer_call')->label('Footer: admissions call link')->required()->maxLength(100),
                                        TextInput::make('content.ui.chrome.footer_question')->label('Footer: programme question link')->required()->maxLength(100),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Images & media')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Page images')
                                    ->description('Choose images for existing slots. Leave a field empty to use the page’s current default image.')
                                    ->schema([
                                        TextInput::make('content.media.hero_background')->hidden(),
                                        MediaPicker::forField('content.media.hero_background', 'bachelor-landing/hero')->label('Hero background image'),
                                        TextInput::make('content.media.counsellor_image')->hidden(),
                                        MediaPicker::forField('content.media.counsellor_image', 'bachelor-landing/counsellor')->label('Admissions support image'),
                                        TextInput::make('content.media.final_cta_background')->hidden(),
                                        MediaPicker::forField('content.media.final_cta_background', 'bachelor-landing/final-cta')->label('Final enquiry section background'),
                                        TextInput::make('content.media.audience_one')->hidden(),
                                        MediaPicker::forField('content.media.audience_one', 'bachelor-landing/audience')->label('Audience card image 1'),
                                        TextInput::make('content.media.audience_two')->hidden(),
                                        MediaPicker::forField('content.media.audience_two', 'bachelor-landing/audience')->label('Audience card image 2'),
                                        TextInput::make('content.media.audience_three')->hidden(),
                                        MediaPicker::forField('content.media.audience_three', 'bachelor-landing/audience')->label('Audience card image 3'),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save content')->danger()->send();

            return;
        }

        $content = $data['content'] ?? [];
        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $fixedFormCopy = data_get($savedContent, 'ui.form_copy');
        if (is_array($fixedFormCopy)) {
            data_set($content, 'ui.form_copy', $fixedFormCopy);
        }
        $fixedSubmitLabel = data_get($savedContent, 'ui.actions.form_submit');
        if (is_string($fixedSubmitLabel)) {
            data_set($content, 'ui.actions.form_submit', $fixedSubmitLabel);
        }
        $this->normalizeContentLists($content);

        $allowedIcons = array_keys($this->iconOptions());
        foreach ($content['partners']['cards'] as &$card) {
            $card['icon'] = in_array($card['icon'] ?? null, $allowedIcons, true) ? $card['icon'] : 'briefcase';
            $card['link_url'] = in_array($card['link_url'] ?? null, array_keys(BachelorLandingPageOptions::partnerAnchors()), true)
                ? $card['link_url']
                : '#programmes';
        }
        unset($card);
        foreach ($content['programmes']['routes'] as &$route) {
            $route['icon'] = in_array($route['icon'] ?? null, $allowedIcons, true) ? $route['icon'] : 'book';
        }
        unset($route);
        foreach ($content['faq']['items'] as &$item) {
            $item['link_url'] = in_array($item['link_url'] ?? null, array_keys(BachelorLandingPageOptions::faqAnchors()), true)
                ? $item['link_url']
                : '';
        }
        unset($item);
        foreach (['benefits.cards', 'process.steps', 'fees.items', 'final.reassurance', 'questions.items'] as $path) {
            $items = data_get($content, $path, []);
            foreach ($items as &$item) {
                $item['icon'] = in_array($item['icon'] ?? null, $allowedIcons, true) ? $item['icon'] : 'message';
            }
            unset($item);
            data_set($content, $path, $items);
        }
        foreach (['benefits.cards', 'audience.cards', 'value.cards', 'questions.items'] as $path) {
            $items = data_get($content, $path, []);
            foreach ($items as &$item) {
                $item['link_url'] = in_array($item['link_url'] ?? null, array_keys($this->anchorOptions()), true)
                    ? $item['link_url']
                    : '';
            }
            unset($item);
            data_set($content, $path, $items);
        }
        $content['benefits']['callout_link_url'] = in_array($content['benefits']['callout_link_url'] ?? null, array_keys($this->anchorOptions()), true)
            ? $content['benefits']['callout_link_url']
            : '#route-checklist';

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor landing page content saved')->success()->send();
        }
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }

    private function microcopyFields(string $group, array $fields): array
    {
        $components = [];

        foreach ($fields as $key => $label) {
            $components[] = TextInput::make("content.ui.{$group}.{$key}")
                ->label($label)
                ->required()
                ->maxLength(100);
        }

        return $components;
    }

    private function copyFields(string $key, string $label): Section
    {
        return Section::make($label)
            ->schema([
                TextInput::make("content.{$key}.heading")
                    ->label('Heading')
                    ->maxLength(180),
                $this->richEditor("content.{$key}.intro")
                    ->label('Introduction')
                    ->maxLength(1600)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    private function normalizeContentLists(array &$content): void
    {
        $paths = [
            'catalogue.rows', 'faq.items', 'questions.items', 'partners.cards', 'destinations.items',
            'programmes.routes', 'benefits.cards', 'audience.cards', 'process.steps',
            'process.audience_cards', 'documents.groups', 'value.cards', 'fees.items',
            'checklist.items', 'final.reassurance',
        ];

        foreach ($paths as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items) ? array_values($items) : []);
        }

        foreach ([
            'destinations.items' => 'points',
            'programmes.routes' => 'tags',
            'documents.groups' => 'items',
        ] as $parentPath => $childKey) {
            $items = data_get($content, $parentPath, []);
            foreach ($items as &$item) {
                $children = $item[$childKey] ?? [];
                $item[$childKey] = is_array($children) ? array_values($children) : [];
            }
            unset($item);
            data_set($content, $parentPath, $items);
        }
    }

    /** @return array<string, string> */
    private function anchorOptions(): array
    {
        return BachelorLandingPageOptions::anchors();
    }

    /** @return array<string, string> */
    private function iconOptions(): array
    {
        return BachelorLandingPageOptions::icons();
    }

}
