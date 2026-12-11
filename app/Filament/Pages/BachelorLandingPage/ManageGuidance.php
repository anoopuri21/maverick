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

class ManageGuidance extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Guidance';

    protected static ?string $slug = 'blp-guidance';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-guidance';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        foreach ([
            'questions.items',
            'benefits.cards',
            'audience.cards',
            'process.steps',
            'process.audience_cards',
        ] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items) ? array_values(array_filter($items, 'is_array')) : []);
        }

        $formContent = [];
        foreach (['questions', 'benefits', 'audience', 'process'] as $section) {
            data_set($formContent, $section, $content[$section]);
            data_set($formContent, "ui.eyebrows.{$section}", data_get($content, "ui.eyebrows.{$section}"));
        }
        foreach ([
            'audience_one', 'audience_one_asset_id', 'audience_one_alt',
            'audience_two', 'audience_two_asset_id', 'audience_two_alt',
            'audience_three', 'audience_three_asset_id', 'audience_three_alt',
        ] as $field) {
            data_set($formContent, "media.{$field}", data_get($content, "media.{$field}"));
        }

        $this->form->fill(['content' => $formContent]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_guidance_hint')
                    ->label('')
                    ->content('Use these tabs for four Bachelor landing-page sections. Each section has its own copy and repeatable content; audience images are managed alongside its cards.'),
                Tabs::make('Bachelor guidance sections')
                    ->tabs([
                        Tab::make('Questions')
                            ->icon('heroicon-o-question-mark-circle')
                            ->schema([
                                $this->sectionCopy('questions', 'Section eyebrow', false),
                                Section::make('Question cards')
                                    ->schema([
                                        Repeater::make('content.questions.items')
                                            ->label('Questions')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options(BachelorLandingPageOptions::icons())->required(),
                                                TextInput::make('question')->label('Question')->required()->maxLength(220)->columnSpanFull(),
                                                $this->richEditor('answer')->label('Answer')->required()->maxLength(1200)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options(BachelorLandingPageOptions::anchors()),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Question')
                                            ->addActionLabel('Add question')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Benefits')
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                $this->sectionCopy('benefits', 'Section eyebrow'),
                                Section::make('Benefit cards and callout')
                                    ->schema([
                                        Repeater::make('content.benefits.cards')
                                            ->label('Benefit cards')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options(BachelorLandingPageOptions::icons())->required(),
                                                TextInput::make('title')->label('Card title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Card copy')->required()->maxLength(1000)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options(BachelorLandingPageOptions::anchors()),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Benefit card')
                                            ->addActionLabel('Add benefit card')
                                            ->columnSpanFull(),
                                        TextInput::make('content.benefits.callout_title')->label('Callout title')->maxLength(120),
                                        $this->richEditor('content.benefits.callout_text')->label('Callout copy')->maxLength(500)->columnSpanFull(),
                                        TextInput::make('content.benefits.callout_link_label')->label('Callout link label')->maxLength(100),
                                        Select::make('content.benefits.callout_link_url')->label('Callout link target')->options(BachelorLandingPageOptions::anchors()),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Audience')
                            ->icon('heroicon-o-users')
                            ->schema([
                                $this->sectionCopy('audience', 'Section eyebrow', false),
                                Section::make('Audience cards and images')
                                    ->description('Images appear in card order. If there are more than three cards, additional cards use text only.')
                                    ->schema([
                                        Repeater::make('content.audience.cards')
                                            ->label('Audience cards')
                                            ->schema([
                                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Card copy')->required()->maxLength(900)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Link label')->required()->maxLength(100),
                                                Select::make('link_url')->label('Link target')->options(BachelorLandingPageOptions::anchors())->required(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Audience card')
                                            ->addActionLabel('Add audience card')
                                            ->columnSpanFull(),
                                        TextInput::make('content.media.audience_one')->hidden(),
                                        MediaPicker::forField('content.media.audience_one', 'bachelor-landing/audience')->label('Audience card image 1'),
                                        TextInput::make('content.media.audience_one_alt')->label('Image 1 alternative text')->required()->maxLength(180),
                                        TextInput::make('content.media.audience_two')->hidden(),
                                        MediaPicker::forField('content.media.audience_two', 'bachelor-landing/audience')->label('Audience card image 2'),
                                        TextInput::make('content.media.audience_two_alt')->label('Image 2 alternative text')->required()->maxLength(180),
                                        TextInput::make('content.media.audience_three')->hidden(),
                                        MediaPicker::forField('content.media.audience_three', 'bachelor-landing/audience')->label('Audience card image 3'),
                                        TextInput::make('content.media.audience_three_alt')->label('Image 3 alternative text')->required()->maxLength(180),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Process')
                            ->icon('heroicon-o-clipboard-document-check')
                            ->schema([
                                $this->sectionCopy('process', 'Section eyebrow', false),
                                Section::make('Application steps')
                                    ->schema([
                                        Repeater::make('content.process.steps')
                                            ->label('Steps')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options(BachelorLandingPageOptions::icons())->required(),
                                                TextInput::make('title')->label('Step title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Step copy')->required()->maxLength(800)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Application step')
                                            ->addActionLabel('Add step')
                                            ->columnSpanFull(),
                                        TextInput::make('content.process.audience_heading')->label('Applicant group heading')->maxLength(140),
                                        Repeater::make('content.process.audience_cards')
                                            ->label('Applicant cards')
                                            ->schema([
                                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                                $this->richEditor('text')->label('Card copy')->required()->maxLength(600)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Applicant card')
                                            ->addActionLabel('Add applicant card')
                                            ->columnSpanFull(),
                                    ]),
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
            Notification::make()->title('Could not save guidance sections')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];
        foreach (['questions', 'benefits', 'audience', 'process'] as $section) {
            $sectionData = data_get($data, "content.{$section}");
            if (is_array($sectionData)) {
                $content[$section] = array_replace(
                    is_array($content[$section] ?? null) ? $content[$section] : [],
                    $sectionData,
                );
            }
        }

        foreach ([
            'questions.items',
            'benefits.cards',
            'audience.cards',
            'process.steps',
            'process.audience_cards',
        ] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items) ? array_values(array_filter($items, 'is_array')) : []);
        }

        $icons = array_keys(BachelorLandingPageOptions::icons());
        $anchors = array_keys(BachelorLandingPageOptions::anchors());
        foreach ($content['questions']['items'] as &$question) {
            $question['icon'] = in_array($question['icon'] ?? null, $icons, true) ? $question['icon'] : 'message';
            $question['link_url'] = in_array($question['link_url'] ?? null, $anchors, true) ? $question['link_url'] : '';
        }
        unset($question);
        foreach ($content['benefits']['cards'] as &$card) {
            $card['icon'] = in_array($card['icon'] ?? null, $icons, true) ? $card['icon'] : 'message';
            $card['link_url'] = in_array($card['link_url'] ?? null, $anchors, true) ? $card['link_url'] : '';
        }
        unset($card);
        foreach ($content['audience']['cards'] as &$card) {
            $card['link_url'] = in_array($card['link_url'] ?? null, $anchors, true) ? $card['link_url'] : '#programmes';
        }
        unset($card);
        foreach ($content['process']['steps'] as &$step) {
            $step['icon'] = in_array($step['icon'] ?? null, $icons, true) ? $step['icon'] : 'message';
        }
        unset($step);

        $content['benefits']['callout_link_url'] = in_array($content['benefits']['callout_link_url'] ?? null, $anchors, true)
            ? $content['benefits']['callout_link_url']
            : '#route-checklist';

        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $content['ui']['eyebrows'] = is_array($content['ui']['eyebrows'] ?? null) ? $content['ui']['eyebrows'] : [];
        foreach (['questions', 'benefits', 'audience', 'process'] as $section) {
            $content['ui']['eyebrows'][$section] = data_get($data, "content.ui.eyebrows.{$section}");
        }

        $formMedia = data_get($data, 'content.media', []);
        $content['media'] = is_array($content['media'] ?? null) ? $content['media'] : [];
        foreach (['audience_one', 'audience_two', 'audience_three'] as $field) {
            foreach (["{$field}", "{$field}_asset_id", "{$field}_alt"] as $key) {
                if (is_array($formMedia) && array_key_exists($key, $formMedia)) {
                    $content['media'][$key] = $formMedia[$key];
                }
            }
            $content['media'] = MediaPicker::syncFieldFromAsset($content['media'], $field);
        }

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor guidance sections saved')->success()->send();
        }
    }

    private function sectionCopy(string $key, string $eyebrowLabel, bool $withIntro = true): Section
    {
        $schema = [
            TextInput::make("content.ui.eyebrows.{$key}")
                ->label($eyebrowLabel)
                ->required()
                ->maxLength(100),
            TextInput::make("content.{$key}.heading")
                ->label('Section heading')
                ->required()
                ->maxLength(180)
                ->columnSpanFull(),
        ];

        if ($withIntro) {
            $schema[] = $this->richEditor("content.{$key}.intro")
                ->label('Section introduction')
                ->required()
                ->maxLength(1600)
                ->columnSpanFull();
        }

        return Section::make('Section introduction')
            ->schema($schema)
            ->columns(2);
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
