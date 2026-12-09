<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Settings\BachelorLandingPageSettings;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

    protected static ?string $navigationLabel = 'Bachelor — Content';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-content';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($content) ? $content : [];
        $this->normalizeContentLists($content);

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_content_hint')
                    ->label('')
                    ->content('Edit the page headings, introductory copy, programme catalogue and FAQ. All entered text is rendered escaped; layout and programme-claim guardrails remain in the page template.'),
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
                            'form_submit' => 'Enquiry form submit label',
                        ]),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Hero and enquiry panel')
                    ->schema([
                        TextInput::make('content.hero.heading')->label('Hero heading')->required()->maxLength(180)->columnSpanFull(),
                        Textarea::make('content.hero.subheading')->label('Hero introduction')->required()->rows(3)->maxLength(1200)->columnSpanFull(),
                        TextInput::make('content.hero.form_heading')->label('Enquiry panel heading')->required()->maxLength(140),
                        Textarea::make('content.hero.form_intro')->label('Enquiry panel introduction')->required()->rows(2)->maxLength(600),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Section headings and introductions')
                    ->schema([
                        $this->copyFields('overview', 'Programme overview'),
                        Textarea::make('content.overview.secondary')->label('Programme overview — additional paragraph')->rows(3)->maxLength(1400)->columnSpanFull(),
                        $this->copyFields('partners', 'Universities and providers'),
                        $this->copyFields('destinations', 'Study location and delivery'),
                        $this->copyFields('programmes', 'Programme options'),
                        $this->copyFields('catalogue', 'Programme directory'),
                        $this->copyFields('questions', 'Route questions'),
                        $this->copyFields('benefits', 'Benefits'),
                        $this->copyFields('audience', 'Audience'),
                        $this->copyFields('process', 'Application steps'),
                        $this->copyFields('documents', 'Admission documents'),
                        $this->copyFields('value', 'Cost and duration'),
                        $this->copyFields('fees', 'Fees'),
                        $this->copyFields('checklist', 'Route checklist'),
                        $this->copyFields('counsellor', 'Admissions support'),
                        Textarea::make('content.counsellor.secondary')->label('Admissions support — additional paragraph')->rows(2)->maxLength(1000)->columnSpanFull(),
                        $this->copyFields('faq', 'FAQ'),
                        $this->copyFields('final', 'Final call to action'),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Institution cards')
                    ->description('Keep descriptions aligned with the current public route information.')
                    ->schema([
                        Repeater::make('content.partners.cards')
                            ->label('Provider and pathway cards')
                            ->schema([
                                Select::make('icon')->label('Icon')->options($this->iconOptions())->required(),
                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                Textarea::make('description')->label('Description')->required()->rows(3)->maxLength(900)->columnSpanFull(),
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
                    ])
                    ->collapsed()
                    ->collapsible(),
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
                                Textarea::make('note')->label('Optional note')->rows(2)->maxLength(500)->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add destination')
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->collapsible(),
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
                                Textarea::make('description')->label('Description')->required()->rows(3)->maxLength(1200)->columnSpanFull(),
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
                    ])
                    ->collapsed()
                    ->collapsible(),
                Section::make('Benefits and callout')
                    ->schema([
                        Repeater::make('content.benefits.cards')
                            ->label('Comparison cards')
                            ->schema([
                                Select::make('icon')->options($this->iconOptions())->required(),
                                TextInput::make('title')->required()->maxLength(120),
                                Textarea::make('text')->label('Copy')->required()->rows(3)->maxLength(1000)->columnSpanFull(),
                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add comparison card')->columnSpanFull(),
                        TextInput::make('content.benefits.callout_title')->label('Callout lead')->maxLength(120),
                        Textarea::make('content.benefits.callout_text')->label('Callout text')->rows(2)->maxLength(500),
                        TextInput::make('content.benefits.callout_link_label')->label('Callout link label')->maxLength(100),
                        Select::make('content.benefits.callout_link_url')->label('Callout link target')->options($this->anchorOptions()),
                    ])
                    ->columns(2)->collapsed()->collapsible(),
                Section::make('Audience cards')
                    ->schema([
                        Repeater::make('content.audience.cards')
                            ->label('Audience cards')
                            ->schema([
                                TextInput::make('title')->required()->maxLength(140),
                                Textarea::make('text')->label('Copy')->required()->rows(3)->maxLength(900)->columnSpanFull(),
                                TextInput::make('link_label')->label('Link label')->required()->maxLength(100),
                                Select::make('link_url')->label('Link target')->options($this->anchorOptions())->required(),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add audience card')->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
                Section::make('Application steps and applicant groups')
                    ->schema([
                        Repeater::make('content.process.steps')
                            ->label('Application steps')
                            ->schema([
                                Select::make('icon')->options($this->iconOptions())->required(),
                                TextInput::make('title')->required()->maxLength(140),
                                Textarea::make('text')->label('Copy')->required()->rows(2)->maxLength(800)->columnSpanFull(),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add step')->columnSpanFull(),
                        TextInput::make('content.process.audience_heading')->label('Applicant group heading')->maxLength(140),
                        Repeater::make('content.process.audience_cards')
                            ->label('Applicant cards')
                            ->schema([
                                TextInput::make('title')->required()->maxLength(140),
                                Textarea::make('text')->label('Copy')->required()->rows(2)->maxLength(600)->columnSpanFull(),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add applicant card')->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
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
                        Textarea::make('content.documents.note')->label('Closing note')->rows(2)->maxLength(500)->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
                Section::make('Cost and duration cards')
                    ->schema([
                        Repeater::make('content.value.cards')
                            ->label('Comparison cards')
                            ->schema([
                                TextInput::make('label')->label('Short label')->required()->maxLength(40),
                                TextInput::make('title')->required()->maxLength(120),
                                Textarea::make('text')->label('Copy')->required()->rows(3)->maxLength(900)->columnSpanFull(),
                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add comparison card')->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
                Section::make('Fee guidance')
                    ->schema([
                        TextInput::make('content.fees.list_heading')->label('Fee list heading')->maxLength(140),
                        Repeater::make('content.fees.items')
                            ->label('Fee questions')
                            ->schema([
                                Select::make('icon')->options($this->iconOptions())->required(),
                                TextInput::make('title')->required()->maxLength(120),
                                Textarea::make('text')->label('Copy')->required()->rows(2)->maxLength(600)->columnSpanFull(),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add fee detail')->columnSpanFull(),
                        TextInput::make('content.fees.compare_kicker')->label('Quote comparison eyebrow')->maxLength(100),
                        TextInput::make('content.fees.compare_heading')->label('Quote comparison heading')->maxLength(140),
                        Textarea::make('content.fees.compare_paragraph_one')->label('Quote comparison paragraph 1')->rows(2)->maxLength(500),
                        Textarea::make('content.fees.compare_paragraph_two')->label('Quote comparison paragraph 2')->rows(2)->maxLength(500),
                        TextInput::make('content.fees.compare_link_label')->label('Quote comparison link label')->maxLength(100),
                        Textarea::make('content.fees.note')->label('Closing guidance')->rows(2)->maxLength(500)->columnSpanFull(),
                        TextInput::make('content.fees.cta_label')->label('Enquiry CTA label')->maxLength(100),
                    ])
                    ->columns(2)->collapsed()->collapsible(),
                Section::make('Before-you-apply checklist')
                    ->schema([
                        Repeater::make('content.checklist.items')
                            ->label('Checklist cards')
                            ->schema([
                                TextInput::make('title')->required()->maxLength(120),
                                Textarea::make('text')->label('Copy')->required()->rows(2)->maxLength(700)->columnSpanFull(),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add checklist item')->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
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
                    ])
                    ->collapsed()->collapsible(),
                Section::make('Programme catalogue')
                    ->description('Use the approved Bachelor route categories for subject filters. The public table and filter counts update from these entries.')
                    ->schema([
                        Repeater::make('content.catalogue.rows')
                            ->label('Programme listings')
                            ->schema([
                                TextInput::make('name')->label('Programme')->required()->maxLength(180),
                                TextInput::make('institution')->label('Institution')->required()->maxLength(160),
                                TextInput::make('subject')->label('Displayed subject area')->required()->maxLength(100),
                                Select::make('filter')
                                    ->label('Filter category')
                                    ->options($this->subjectOptions())
                                    ->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->addActionLabel('Add programme')
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->collapsible(),
                Section::make('Route questions')
                    ->schema([
                        Repeater::make('content.questions.items')
                            ->label('Question and answer cards')
                            ->schema([
                                Select::make('icon')->options($this->iconOptions())->required(),
                                TextInput::make('question')->required()->maxLength(220),
                                Textarea::make('answer')->required()->rows(3)->maxLength(1200)->columnSpanFull(),
                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                Select::make('link_url')->label('Optional link target')->options($this->anchorOptions()),
                            ])
                            ->columns(2)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                            ->addActionLabel('Add route question')->columnSpanFull(),
                    ])
                    ->collapsed()->collapsible(),
                Section::make('Frequently asked questions')
                    ->schema([
                        Repeater::make('content.faq.items')
                            ->label('FAQ items')
                            ->schema([
                                TextInput::make('question')->label('Question')->required()->maxLength(240),
                                Textarea::make('answer')->label('Answer')->required()->rows(3)->maxLength(1800)->columnSpanFull(),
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
                    ])
                    ->collapsed()
                    ->collapsible(),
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
        $this->normalizeContentLists($content);

        $allowedIcons = array_keys($this->iconOptions());
        foreach ($content['partners']['cards'] as &$card) {
            $card['icon'] = in_array($card['icon'] ?? null, $allowedIcons, true) ? $card['icon'] : 'briefcase';
            $card['link_url'] = in_array($card['link_url'] ?? null, ['#programmes', '#admission-documents', '#fees', '#faq'], true)
                ? $card['link_url']
                : '#programmes';
        }
        unset($card);
        foreach ($content['programmes']['routes'] as &$route) {
            $route['icon'] = in_array($route['icon'] ?? null, $allowedIcons, true) ? $route['icon'] : 'book';
        }
        unset($route);
        foreach ($content['faq']['items'] as &$item) {
            $item['link_url'] = in_array($item['link_url'] ?? null, ['', '#admission-documents', '#fees'], true)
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
                Textarea::make("content.{$key}.intro")
                    ->label('Introduction')
                    ->rows(3)
                    ->maxLength(1600)
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->collapsed()
            ->collapsible();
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
    private function iconOptions(): array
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
    private function subjectOptions(): array
    {
        return [
            'Business management' => 'Business management',
            'Marketing' => 'Marketing',
            'Finance & accounting' => 'Finance & accounting',
            'Economics' => 'Economics',
            'Human resources' => 'Human resources',
            'IT & information systems' => 'IT & information systems',
            'Hospitality & tourism' => 'Hospitality & tourism',
        ];
    }
}
