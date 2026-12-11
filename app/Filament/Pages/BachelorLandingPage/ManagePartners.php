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
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManagePartners extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Partners';

    protected static ?string $slug = 'blp-partners';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-partners';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        $partners = is_array($content['partners'] ?? null) ? $content['partners'] : [];
        $partners['cards'] = array_values(array_filter(
            is_array($partners['cards'] ?? null) ? $partners['cards'] : [],
            'is_array',
        ));
        $content['partners'] = $partners;

        $destinations = is_array($content['destinations'] ?? null) ? $content['destinations'] : [];
        $destinations['items'] = array_values(array_filter(
            is_array($destinations['items'] ?? null) ? $destinations['items'] : [],
            'is_array',
        ));
        foreach ($destinations['items'] as &$destination) {
            $destination['points'] = array_values(array_filter(
                is_array($destination['points'] ?? null) ? $destination['points'] : [],
                'is_array',
            ));
        }
        unset($destination);
        $content['destinations'] = $destinations;

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Bachelor landing page section controls')
                    ->tabs([
                        Tab::make('Partners')
                            ->icon('heroicon-o-building-library')
                            ->schema([
                                Placeholder::make('_partners_hint')
                                    ->label('')
                                    ->content('Manage only the Bachelor landing page section with ID partners. An optional card image overrides the matching university-record logo; without one, the existing university logo or the selected pathway icon is used.'),
                                Section::make('Section introduction')
                                    ->description('Heading and introduction displayed above the partner cards.')
                                    ->schema([
                                        TextInput::make('content.ui.eyebrows.partners')
                                            ->label('Section eyebrow')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.partners.heading')
                                            ->label('Section heading')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                        RichEditor::make('content.partners.intro')
                                            ->label('Section introduction')
                                            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                            ->required()
                                            ->maxLength(1600)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Partner cards')
                                    ->description('Reorder, add or remove cards. Titles matching an active university record continue to use that record’s logo unless you choose a Bachelor-specific image.')
                                    ->schema([
                                        Repeater::make('content.partners.cards')
                                            ->label('Cards')
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label('Card title')
                                                    ->required()
                                                    ->maxLength(140)
                                                    ->helperText('Keep university names aligned with their active Partner University record to retain its logo.'),
                                                Select::make('icon')
                                                    ->label('Pathway icon')
                                                    ->options(BachelorLandingPageOptions::icons())
                                                    ->required()
                                                    ->helperText('Shown when no matching university logo or custom card image is available.'),
                                                RichEditor::make('description')
                                                    ->label('Card description')
                                                    ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                                    ->required()
                                                    ->maxLength(900)
                                                    ->columnSpanFull(),
                                                TextInput::make('link_label')
                                                    ->label('Link text')
                                                    ->required()
                                                    ->maxLength(100),
                                                Select::make('link_url')
                                                    ->label('Link destination')
                                                    ->options(BachelorLandingPageOptions::partnerAnchors())
                                                    ->required(),
                                                TextInput::make('logo_url')->hidden(),
                                                MediaPicker::forField('logo_url', 'bachelor-landing/partners')
                                                    ->label('Optional Bachelor-specific card image/logo')
                                                    ->helperText('Leave empty to use the matching university-record logo; select an image here to override it for this Bachelor card only.')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Partner card')
                                            ->addActionLabel('Add partner card')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Study Destinations')
                            ->icon('heroicon-o-map')
                            ->schema([
                                Placeholder::make('_destinations_hint')
                                    ->label('')
                                    ->content('Manage only the Bachelor landing page section with ID study-destinations. Edit its section copy, destination cards and nested bullet points here.'),
                                Section::make('Section introduction')
                                    ->description('Copy shown before the destination cards.')
                                    ->schema([
                                        TextInput::make('content.ui.eyebrows.destinations')
                                            ->label('Section eyebrow')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.destinations.heading')
                                            ->label('Section heading')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                        RichEditor::make('content.destinations.intro')
                                            ->label('Section introduction')
                                            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                            ->required()
                                            ->maxLength(1600)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Destination cards')
                                    ->description('Reorder, add or remove destinations. Each card can contain its own ordered list of points and an optional note.')
                                    ->schema([
                                        Repeater::make('content.destinations.items')
                                            ->label('Destinations')
                                            ->schema([
                                                TextInput::make('code')
                                                    ->label('Short code')
                                                    ->required()
                                                    ->maxLength(3)
                                                    ->helperText('For example, AE or CY.'),
                                                TextInput::make('title')
                                                    ->label('Destination card title')
                                                    ->required()
                                                    ->maxLength(140),
                                                Repeater::make('points')
                                                    ->label('Card points')
                                                    ->schema([
                                                        Textarea::make('text')
                                                            ->label('Point text')
                                                            ->required()
                                                            ->rows(2)
                                                            ->maxLength(500),
                                                    ])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add point')
                                                    ->columnSpanFull(),
                                                RichEditor::make('note')
                                                    ->label('Optional card note')
                                                    ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                                    ->maxLength(500)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Destination card')
                                            ->addActionLabel('Add destination')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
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
            Notification::make()->title('Could not save Bachelor section content')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];
        $partners = is_array(data_get($data, 'content.partners')) ? $data['content']['partners'] : [];
        $partners['cards'] = array_values(array_filter(
            is_array($partners['cards'] ?? null) ? $partners['cards'] : [],
            'is_array',
        ));

        $allowedIcons = array_keys(BachelorLandingPageOptions::icons());
        $allowedAnchors = array_keys(BachelorLandingPageOptions::partnerAnchors());

        foreach ($partners['cards'] as &$card) {
            $card = MediaPicker::syncFieldFromAsset($card, 'logo_url');
            $card['icon'] = in_array($card['icon'] ?? null, $allowedIcons, true) ? $card['icon'] : 'briefcase';
            $card['link_url'] = in_array($card['link_url'] ?? null, $allowedAnchors, true)
                ? $card['link_url']
                : '#programmes';
        }
        unset($card);

        // Replace the repeater as a whole so removals and reordering are saved,
        // while leaving every other Bachelor section untouched.
        $content['partners'] = $partners;

        $destinations = is_array(data_get($data, 'content.destinations')) ? $data['content']['destinations'] : [];
        $destinations['items'] = array_values(array_filter(
            is_array($destinations['items'] ?? null) ? $destinations['items'] : [],
            'is_array',
        ));
        foreach ($destinations['items'] as &$destination) {
            $destination['points'] = array_values(array_filter(
                is_array($destination['points'] ?? null) ? $destination['points'] : [],
                'is_array',
            ));
        }
        unset($destination);
        $content['destinations'] = $destinations;

        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $content['ui']['eyebrows'] = is_array($content['ui']['eyebrows'] ?? null) ? $content['ui']['eyebrows'] : [];
        $content['ui']['eyebrows']['partners'] = data_get($data, 'content.ui.eyebrows.partners');
        $content['ui']['eyebrows']['destinations'] = data_get($data, 'content.ui.eyebrows.destinations');

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor Partners and Study Destinations saved')->success()->send();
        }
    }
}
