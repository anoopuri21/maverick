<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Settings\BachelorLandingPageSettings;
use App\Support\BachelorLandingPageContentDefaults;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManageExploreDegree extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Explore Degree';

    protected static ?string $slug = 'blp-explore-degree';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-explore-degree';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_explore_degree_hint')
                    ->label('')
                    ->content('Manage only the Bachelor landing page section with ID online-degrees-uae. The illustration, layout and in-section destinations remain fixed; edit its copy below.'),
                Section::make('Introduction')
                    ->description('The eyebrow, heading and opening paragraphs at the start of the section.')
                    ->schema([
                        TextInput::make('content.ui.eyebrows.overview')
                            ->label('Section eyebrow')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('content.overview.heading')
                            ->label('Section heading')
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),
                        $this->richEditor('content.overview.intro')
                            ->label('Introduction')
                            ->maxLength(1600)
                            ->columnSpanFull(),
                        $this->richEditor('content.overview.secondary')
                            ->label('Additional introduction')
                            ->maxLength(1400)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Degree graphic')
                    ->description('Text within the fixed CSS illustration, including its accessible description.')
                    ->schema([
                        TextInput::make('content.ui.overview_graphic.aria_label')
                            ->label('Graphic accessible description')
                            ->required()
                            ->maxLength(220)
                            ->columnSpanFull(),
                        TextInput::make('content.ui.overview_graphic.overline')->label('Graphic overline')->required()->maxLength(100),
                        TextInput::make('content.ui.overview_graphic.credential_top')->label('Credential line 1')->required()->maxLength(30),
                        TextInput::make('content.ui.overview_graphic.credential_bottom')->label('Credential line 2')->required()->maxLength(30),
                        TextInput::make('content.ui.overview_graphic.issuer')->label('Awarding institution prompt')->required()->maxLength(140),
                        TextInput::make('content.ui.overview_graphic.issuer_note')->label('Awarding institution detail')->required()->maxLength(140),
                        TextInput::make('content.ui.overview_graphic.city_one')->label('Destination label 1')->required()->maxLength(24),
                        TextInput::make('content.ui.overview_graphic.city_two')->label('Destination label 2')->required()->maxLength(24),
                        TextInput::make('content.ui.overview_graphic.city_three')->label('Destination label 3')->required()->maxLength(24),
                        TextInput::make('content.ui.overview_graphic.city_four')->label('Destination label 4')->required()->maxLength(24),
                        $this->richEditor('content.ui.overview_graphic.caption')
                            ->label('Graphic caption')
                            ->required()
                            ->maxLength(300)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Comparison guide')
                    ->description('The four prompts and supporting copy that help applicants compare degree routes.')
                    ->schema([
                        TextInput::make('content.ui.overview_guide.kicker')->label('Guide kicker')->required()->maxLength(100),
                        TextInput::make('content.ui.overview_guide.heading')->label('Guide heading')->required()->maxLength(180)->columnSpanFull(),
                        $this->richEditor('content.ui.overview_guide.intro')->label('Guide introduction')->required()->maxLength(400)->columnSpanFull(),
                        TextInput::make('content.ui.overview_guide.award_label')->label('Prompt 1 label')->required()->maxLength(80),
                        $this->richEditor('content.ui.overview_guide.award_text')->label('Prompt 1 copy')->required()->maxLength(300),
                        TextInput::make('content.ui.overview_guide.format_label')->label('Prompt 2 label')->required()->maxLength(80),
                        $this->richEditor('content.ui.overview_guide.format_text')->label('Prompt 2 copy')->required()->maxLength(300),
                        TextInput::make('content.ui.overview_guide.entry_label')->label('Prompt 3 label')->required()->maxLength(80),
                        $this->richEditor('content.ui.overview_guide.entry_text')->label('Prompt 3 copy')->required()->maxLength(300),
                        TextInput::make('content.ui.overview_guide.cost_label')->label('Prompt 4 label')->required()->maxLength(80),
                        $this->richEditor('content.ui.overview_guide.cost_text')->label('Prompt 4 copy')->required()->maxLength(300),
                    ])
                    ->columns(2),
                Section::make('Section actions')
                    ->description('Button/link text is editable; destinations remain fixed to their corresponding Bachelor sections.')
                    ->schema([
                        TextInput::make('content.ui.actions.overview_primary')->label('Primary CTA text')->required()->maxLength(100),
                        TextInput::make('content.ui.actions.overview_secondary')->label('Secondary link text')->required()->maxLength(100),
                    ])
                    ->columns(2),
                Section::make('Degree route cards')
                    ->description('Manage the three cards displayed together in this section.')
                    ->schema([
                        Section::make('Online BBA route')
                            ->schema([
                                TextInput::make('content.ui.overview_routes.bba_title')->label('Card title')->required()->maxLength(160),
                                $this->richEditor('content.ui.overview_routes.bba_text')->label('Card copy')->required()->maxLength(700)->columnSpanFull(),
                                TextInput::make('content.ui.overview_routes.bba_link')->label('Card link text')->required()->maxLength(100),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->columnSpanFull(),
                        Section::make('GAU BSc route')
                            ->schema([
                                TextInput::make('content.ui.overview_routes.gau_title')->label('Card title')->required()->maxLength(160),
                                $this->richEditor('content.ui.overview_routes.gau_text')->label('Card copy')->required()->maxLength(700)->columnSpanFull(),
                                TextInput::make('content.ui.overview_routes.gau_link')->label('Card link text')->required()->maxLength(100),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->columnSpanFull(),
                        Section::make('Additional award and top-up routes')
                            ->schema([
                                TextInput::make('content.ui.overview_routes.additional_title')->label('Card title')->required()->maxLength(180),
                                $this->richEditor('content.ui.overview_routes.additional_text')->label('Card copy')->required()->maxLength(1000)->columnSpanFull(),
                                TextInput::make('content.ui.overview_routes.additional_link')->label('Card link text')->required()->maxLength(100),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->columnSpanFull(),
                    ])
                    ->columns(1),
                Section::make('Closing guidance')
                    ->schema([
                        TextInput::make('content.ui.overview_footer.lead')->label('Closing lead')->required()->maxLength(180)->columnSpanFull(),
                        $this->richEditor('content.ui.overview_footer.text')->label('Closing copy')->required()->maxLength(400)->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save Explore Degree content')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $savedContent = is_array($savedContent) ? $savedContent : [];
        $content = array_replace_recursive($savedContent, $data['content'] ?? []);

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Explore Degree section saved')->success()->send();
        }
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
