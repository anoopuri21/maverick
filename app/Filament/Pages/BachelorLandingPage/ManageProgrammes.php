<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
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

class ManageProgrammes extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Programme';

    protected static ?string $slug = 'blp-programme';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-programmes';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        $programmes = is_array($content['programmes'] ?? null) ? $content['programmes'] : [];
        $programmes['routes'] = array_values(array_filter(
            is_array($programmes['routes'] ?? null) ? $programmes['routes'] : [],
            'is_array',
        ));
        foreach ($programmes['routes'] as &$route) {
            $route['tags'] = array_values(array_filter(
                is_array($route['tags'] ?? null) ? $route['tags'] : [],
                'is_array',
            ));
        }
        unset($route);
        $content['programmes'] = $programmes;

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Bachelor programme content')
                    ->tabs([
                        Tab::make('Programmes')
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Placeholder::make('_programmes_hint')
                                    ->label('')
                                    ->content('Manage the Bachelor landing page section with ID programmes, including its route cards and prior-study copy. Programme availability and award details should be confirmed with the relevant institution.'),
                                Section::make('Programme section introduction')
                                    ->schema([
                                        TextInput::make('content.ui.eyebrows.programmes')
                                            ->label('Section eyebrow')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.programmes.heading')
                                            ->label('Section heading')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                        $this->richEditor('content.programmes.intro')
                                            ->label('Section introduction')
                                            ->required()
                                            ->maxLength(1600)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Programme route cards')
                                    ->description('Add, remove or reorder routes and their tags. Keep programme claims aligned with the current information provided by each institution.')
                                    ->schema([
                                        Repeater::make('content.programmes.routes')
                                            ->label('Routes')
                                            ->schema([
                                                Select::make('icon')
                                                    ->label('Icon')
                                                    ->options(BachelorLandingPageOptions::icons())
                                                    ->required(),
                                                TextInput::make('flow_label')
                                                    ->label('Flow label')
                                                    ->required()
                                                    ->maxLength(60),
                                                TextInput::make('title')
                                                    ->label('Programme title')
                                                    ->required()
                                                    ->maxLength(180)
                                                    ->columnSpanFull(),
                                                TextInput::make('subtitle')
                                                    ->label('Subtitle')
                                                    ->required()
                                                    ->maxLength(180)
                                                    ->columnSpanFull(),
                                                $this->richEditor('description')
                                                    ->label('Description')
                                                    ->required()
                                                    ->maxLength(1200)
                                                    ->columnSpanFull(),
                                                Repeater::make('tags')
                                                    ->label('Tags')
                                                    ->schema([
                                                        TextInput::make('text')
                                                            ->label('Tag text')
                                                            ->required()
                                                            ->maxLength(100),
                                                    ])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add tag')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Programme route')
                                            ->addActionLabel('Add programme route')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Prior study and top-up copy')
                                    ->description('These cards appear at the bottom of the Programmes section.')
                                    ->schema([
                                        TextInput::make('content.ui.prior_study.heading')
                                            ->label('Prior study cards heading')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                        TextInput::make('content.ui.prior_study.diploma_title')
                                            ->label('Diploma or HND card title')
                                            ->required()
                                            ->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.diploma_text')
                                            ->label('Diploma or HND card copy')
                                            ->required()
                                            ->maxLength(600),
                                        TextInput::make('content.ui.prior_study.credits_title')
                                            ->label('University credits card title')
                                            ->required()
                                            ->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.credits_text')
                                            ->label('University credits card copy')
                                            ->required()
                                            ->maxLength(600),
                                        TextInput::make('content.ui.prior_study.before_title')
                                            ->label('Before proceeding card title')
                                            ->required()
                                            ->maxLength(120),
                                        $this->richEditor('content.ui.prior_study.before_text')
                                            ->label('Before proceeding card copy')
                                            ->required()
                                            ->maxLength(600),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Catalogue')
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Placeholder::make('_catalogue_hint')
                                    ->label('Catalogue listings')
                                    ->content('Catalogue rows come from active Bachelor and Bachelors programme records with public slugs. Add, edit, activate or reorder those records in the Programme management area; this tab manages the Bachelor landing page section copy and interface labels.'),
                                Section::make('Catalogue section introduction')
                                    ->schema([
                                        TextInput::make('content.ui.eyebrows.catalogue')
                                            ->label('Section eyebrow')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.catalogue.heading')
                                            ->label('Section heading')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                        $this->richEditor('content.catalogue.intro')
                                            ->label('Section introduction')
                                            ->required()
                                            ->maxLength(1600)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Catalogue interface copy')
                                    ->description('Subject filters use a fixed taxonomy. These fields change the visible labels and guidance, not the underlying programme records or filter categories.')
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
            Notification::make()->title('Could not save programme content')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];

        $programmes = is_array(data_get($data, 'content.programmes')) ? $data['content']['programmes'] : [];
        $programmes['routes'] = array_values(array_filter(
            is_array($programmes['routes'] ?? null) ? $programmes['routes'] : [],
            'is_array',
        ));
        $allowedIcons = array_keys(BachelorLandingPageOptions::icons());
        foreach ($programmes['routes'] as &$route) {
            $route['icon'] = in_array($route['icon'] ?? null, $allowedIcons, true) ? $route['icon'] : 'book';
            $route['tags'] = array_values(array_filter(
                is_array($route['tags'] ?? null) ? $route['tags'] : [],
                'is_array',
            ));
        }
        unset($route);
        $content['programmes'] = $programmes;

        $catalogue = is_array(data_get($data, 'content.catalogue')) ? $data['content']['catalogue'] : [];
        $content['catalogue'] = $catalogue;

        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $content['ui']['eyebrows'] = is_array($content['ui']['eyebrows'] ?? null) ? $content['ui']['eyebrows'] : [];
        $content['ui']['eyebrows']['programmes'] = data_get($data, 'content.ui.eyebrows.programmes');
        $content['ui']['eyebrows']['catalogue'] = data_get($data, 'content.ui.eyebrows.catalogue');
        $content['ui']['prior_study'] = is_array(data_get($data, 'content.ui.prior_study'))
            ? $data['content']['ui']['prior_study']
            : [];
        $content['ui']['catalogue_ui'] = is_array(data_get($data, 'content.ui.catalogue_ui'))
            ? $data['content']['ui']['catalogue_ui']
            : [];

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor programme sections saved')->success()->send();
        }
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
