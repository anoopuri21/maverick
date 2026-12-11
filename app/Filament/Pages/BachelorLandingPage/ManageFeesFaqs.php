<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Settings\BachelorLandingPageSettings;
use App\Settings\GbpComparisonSettings;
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
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManageFeesFaqs extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Fees & FAQs';

    protected static ?string $slug = 'blp-fees-faqs';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-fees-faqs';

    public array $data = [];

    public array $saveDebug = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        $sharedFees = safe_settings(GbpComparisonSettings::class)->toArray();
        $sharedFees['heading'] = "Bachelor's Degree Fees in UAE & GCC: Compare Study Costs";
        $bachelorFees = is_array($content['fees_comparison'] ?? null) ? $content['fees_comparison'] : [];
        $content['fees_comparison'] = array_replace($sharedFees, $bachelorFees);
        $content['fees_comparison']['cards'] = array_values(array_filter(
            is_array($content['fees_comparison']['cards'] ?? null) ? $content['fees_comparison']['cards'] : [],
            'is_array',
        ));
        foreach ($content['fees_comparison']['cards'] as &$card) {
            $bullets = is_array($card['bullets'] ?? null) ? $card['bullets'] : [];
            $card['bullets'] = array_values(array_map(
                static fn ($bullet): array => is_array($bullet) ? $bullet : ['text' => (string) $bullet],
                $bullets,
            ));
            $card['prices'] = array_values(array_filter(
                is_array($card['prices'] ?? null) ? $card['prices'] : [],
                'is_array',
            ));
        }
        unset($card);
        $content['faq']['items'] = array_values(array_filter(
            is_array($content['faq']['items'] ?? null) ? $content['faq']['items'] : [],
            'is_array',
        ));

        $formContent = [];
        foreach (['value', 'fees_comparison', 'faq'] as $section) {
            data_set($formContent, $section, $content[$section]);
            data_set($formContent, "ui.eyebrows.{$section}", data_get($content, "ui.eyebrows.{$section}"));
        }

        $this->form->fill(['content' => $formContent]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_fees_faqs_hint')
                    ->label('')
                    ->content('Manage cost and duration, the Bachelor-only fee comparison, and FAQs. Fee edits here are isolated from the Global Bachelors Pathway page.'),
                Tabs::make('Bachelor fees and FAQ sections')
                    ->tabs([
                        Tab::make('Cost & Duration')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                $this->sectionCopy('value'),
                                Section::make('Comparison cards')
                                    ->schema([
                                        Repeater::make('content.value.cards')
                                            ->label('Cost and duration cards')
                                            ->schema([
                                                TextInput::make('label')->label('Short label')->required()->maxLength(40),
                                                TextInput::make('title')->label('Card title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Card copy')->required()->maxLength(900)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options(BachelorLandingPageOptions::anchors()),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Comparison card')
                                            ->addActionLabel('Add comparison card')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Fees')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Section::make('Section eyebrow')
                                    ->schema([
                                        TextInput::make('content.ui.eyebrows.fees')
                                            ->label('Section eyebrow')
                                            ->required()
                                            ->maxLength(100),
                                    ]),
                                Section::make('Bachelor fee comparison heading')
                                    ->description('This content is stored with Bachelor landing-page settings and does not change the shared Global Bachelors Pathway comparison.')
                                    ->schema([
                                        $this->richEditor('content.fees_comparison.heading')
                                            ->label('Heading')
                                            ->required()
                                            ->maxLength(500)
                                            ->columnSpanFull(),
                                        Repeater::make('content.fees_comparison.cards')
                                            ->label('Fee comparison cards')
                                            ->schema([
                                                Toggle::make('is_recommended')->label('Mark as recommended'),
                                                TextInput::make('title')->label('Card title')->required()->maxLength(140),
                                                TextInput::make('duration')->label('Duration')->maxLength(100),
                                                TextInput::make('tagline')->label('Card tagline')->maxLength(120)->columnSpanFull(),
                                                Repeater::make('bullets')
                                                    ->label('Included points')
                                                    ->schema([
                                                        TextInput::make('text')->label('Point')->required()->maxLength(200),
                                                    ])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add point')
                                                    ->columnSpanFull(),
                                                Select::make('price_mode')
                                                    ->label('Price display')
                                                    ->options(['single' => 'Single price', 'rows' => 'Price by country/route'])
                                                    ->helperText('Choose Single price to use the value below, or Price by country/route to use the price rows.')
                                                    ->required(),
                                                TextInput::make('price_label')->label('Price label')->maxLength(100),
                                                TextInput::make('price_value')->label('Single price value')->maxLength(100)->helperText('Used only when Price display is Single price.'),
                                                Repeater::make('prices')
                                                    ->label('Country or route prices')
                                                    ->helperText('Used only when Price display is Price by country/route.')
                                                    ->schema([
                                                        TextInput::make('country')->label('Country or route')->required()->maxLength(100),
                                                        TextInput::make('amount')->label('Amount')->required()->maxLength(100),
                                                    ])
                                                    ->columns(2)
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add price row')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Fee card')
                                            ->addActionLabel('Add fee card')
                                            ->columnSpanFull(),
                                        TextInput::make('content.fees_comparison.callout_label')->label('Callout label')->maxLength(100),
                                        TextInput::make('content.fees_comparison.callout_value')->label('Callout value')->maxLength(140),
                                        $this->richEditor('content.fees_comparison.callout_description')
                                            ->label('Callout description')
                                            ->maxLength(800)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('FAQ')
                            ->icon('heroicon-o-question-mark-circle')
                            ->schema([
                                $this->sectionCopy('faq'),
                                Section::make('Frequently asked questions')
                                    ->schema([
                                        Repeater::make('content.faq.items')
                                            ->label('FAQ items')
                                            ->schema([
                                                TextInput::make('question')->label('Question')->required()->maxLength(240),
                                                $this->richEditor('answer')->label('Answer')->required()->maxLength(1800)->columnSpanFull(),
                                                TextInput::make('link_label')->label('Optional link label')->maxLength(100),
                                                Select::make('link_url')->label('Optional link target')->options(BachelorLandingPageOptions::faqAnchors()),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'FAQ item')
                                            ->addActionLabel('Add FAQ item')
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
            Notification::make()->title('Could not save fees and FAQ sections')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];
        foreach (['value', 'faq'] as $section) {
            $sectionData = data_get($data, "content.{$section}");
            if (is_array($sectionData)) {
                $content[$section] = array_replace(
                    is_array($content[$section] ?? null) ? $content[$section] : [],
                    $sectionData,
                );
            }
        }

        $valueCards = data_get($data, 'content.value.cards', []);
        $content['value']['cards'] = array_values(array_filter(is_array($valueCards) ? $valueCards : [], 'is_array'));
        foreach ($content['value']['cards'] as &$card) {
            $card['link_url'] = in_array($card['link_url'] ?? null, array_keys(BachelorLandingPageOptions::anchors()), true)
                ? $card['link_url']
                : '';
        }
        unset($card);

        $comparisonInput = data_get(
            $this->data,
            'content.fees_comparison',
            data_get($data, 'content.fees_comparison', []),
        );
        $comparison = is_array($comparisonInput) ? $comparisonInput : [];
        $comparison['cards'] = array_values(array_filter(is_array($comparison['cards'] ?? null) ? $comparison['cards'] : [], 'is_array'));
        foreach ($comparison['cards'] as &$card) {
            $card['is_recommended'] = filter_var($card['is_recommended'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $card['price_mode'] = in_array($card['price_mode'] ?? null, ['single', 'rows'], true) ? $card['price_mode'] : 'single';
            $card['bullets'] = array_values(array_filter(
                array_map(
                    static fn ($bullet): string => is_array($bullet) ? trim((string) ($bullet['text'] ?? '')) : trim((string) $bullet),
                    is_array($card['bullets'] ?? null) ? $card['bullets'] : [],
                ),
                static fn (string $bullet): bool => $bullet !== '',
            ));
            $card['prices'] = array_values(array_filter(
                is_array($card['prices'] ?? null) ? $card['prices'] : [],
                'is_array',
            ));
        }
        unset($card);
        $content['fees_comparison'] = $comparison;

        $faqItems = data_get($data, 'content.faq.items', []);
        $content['faq']['items'] = array_values(array_filter(is_array($faqItems) ? $faqItems : [], 'is_array'));
        $faqAnchors = array_keys(BachelorLandingPageOptions::faqAnchors());
        foreach ($content['faq']['items'] as &$item) {
            $item['link_url'] = in_array($item['link_url'] ?? null, $faqAnchors, true) ? $item['link_url'] : '';
        }
        unset($item);

        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $content['ui']['eyebrows'] = is_array($content['ui']['eyebrows'] ?? null) ? $content['ui']['eyebrows'] : [];
        foreach (['value', 'fees', 'faq'] as $section) {
            $content['ui']['eyebrows'][$section] = data_get($data, "content.ui.eyebrows.{$section}");
        }

        $this->saveDebug = [
            'comparisonInput' => $comparisonInput,
            'comparison' => $comparison,
            'contentComparison' => $content['fees_comparison'] ?? null,
        ];
        $saved = $this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content]);
        $this->saveDebug['saved'] = $saved;
        $this->saveDebug['persistedComparison'] = safe_settings(BachelorLandingPageSettings::class)->content['fees_comparison'] ?? null;

        if ($saved) {
            Notification::make()->title('Bachelor fees and FAQ sections saved')->success()->send();
        }
    }

    private function sectionCopy(string $key): Section
    {
        return Section::make('Section introduction')
            ->schema([
                TextInput::make("content.ui.eyebrows.{$key}")
                    ->label('Section eyebrow')
                    ->required()
                    ->maxLength(100),
                TextInput::make("content.{$key}.heading")
                    ->label('Section heading')
                    ->required()
                    ->maxLength(180)
                    ->columnSpanFull(),
                $this->richEditor("content.{$key}.intro")
                    ->label('Section introduction')
                    ->required()
                    ->maxLength(1600)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
