<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\MediaAsset;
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

class ManageHero extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Hero';

    protected static ?string $slug = 'blp-manage-hero';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-hero';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        $background = data_get($content, 'media.hero_background');
        $assetId = data_get($content, 'media.hero_background_asset_id');

        if (blank($assetId) && filled($background)) {
            $assetId = MediaAsset::query()->where('url', $background)->value('id');
        }

        $content['media']['hero_background_asset_id'] = $assetId;

        $this->form->fill(['content' => $content]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_hero_hint')
                    ->label('')
                    ->content('These settings apply only to the Bachelor landing page (/bachelor-degrees-uae-gcc); the homepage hero is not affected. Enquiry form field labels remain fixed; the rest of the hero copy, options and CTA labels can be updated here.'),
                Section::make('Hero content')
                    ->description('Copy shown above the fold, including the enquiry panel. The subheading supports rich text.')
                    ->schema([
                        TextInput::make('content.hero.heading')
                            ->label('Hero heading')
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),
                        RichEditor::make('content.hero.subheading')
                            ->label('Text beneath the heading')
                            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->required()
                            ->maxLength(1200)
                            ->columnSpanFull(),
                        TextInput::make('content.ui.hero_graphic.title')
                            ->label('Hero graphic title')
                            ->required()
                            ->maxLength(60),
                        TextInput::make('content.ui.hero_graphic.location_line')
                            ->label('Hero graphic location line')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('content.ui.hero_points.one')->label('Highlight 1')->required()->maxLength(180),
                        TextInput::make('content.ui.hero_points.two')->label('Highlight 2')->required()->maxLength(180),
                        TextInput::make('content.ui.hero_points.three')->label('Highlight 3')->required()->maxLength(180),
                        TextInput::make('content.ui.hero_points.four')->label('Highlight 4')->required()->maxLength(180),
                        TextInput::make('content.ui.actions.hero_primary')
                            ->label('Primary CTA button text')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('content.ui.actions.hero_secondary')
                            ->label('Secondary CTA button text')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('content.ui.hero_form_kicker')
                            ->label('Enquiry panel kicker')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('content.hero.form_heading')
                            ->label('Enquiry panel heading')
                            ->required()
                            ->maxLength(140),
                        RichEditor::make('content.hero.form_intro')
                            ->label('Enquiry panel introduction')
                            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->required()
                            ->maxLength(600)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Enquiry form copy')
                    ->description('Field labels remain fixed. Placeholder text, option names, privacy copy, status messages and the submit button text are editable.')
                    ->schema([
                        TextInput::make('content.ui.form_copy.name_placeholder')->label('Name placeholder')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.phone_placeholder')->label('Phone placeholder')->required()->maxLength(60),
                        TextInput::make('content.ui.form_copy.email_placeholder')->label('Email placeholder')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.country_placeholder')->label('Country placeholder')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.select_placeholder')->label('Programme select prompt')->required()->maxLength(60),
                        TextInput::make('content.ui.form_copy.programme_bba')->label('Programme option: BBA')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.programme_bsc')->label('Programme option: BSc')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.programme_uws')->label('Programme option: BA listing')->required()->maxLength(120),
                        TextInput::make('content.ui.form_copy.programme_topup')->label('Programme option: top-up')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.programme_unsure')->label('Programme option: undecided')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.timeline_not_decided')->label('Start timeline: undecided')->required()->maxLength(80),
                        TextInput::make('content.ui.form_copy.timeline_one_to_three')->label('Start timeline: 1–3 months')->required()->maxLength(80),
                        TextInput::make('content.ui.form_copy.timeline_three_to_six')->label('Start timeline: 3–6 months')->required()->maxLength(80),
                        TextInput::make('content.ui.form_copy.timeline_over_six')->label('Start timeline: over 6 months')->required()->maxLength(80),
                        TextInput::make('content.ui.form_copy.privacy_text')->label('Privacy statement')->required()->maxLength(240)->columnSpanFull(),
                        TextInput::make('content.ui.form_copy.privacy_link_label')->label('Privacy link text')->required()->maxLength(80),
                        TextInput::make('content.ui.actions.form_submit')->label('Enquiry submit button text')->required()->maxLength(100),
                        TextInput::make('content.ui.form_copy.wait_message')->label('Form preparation message')->required()->maxLength(180),
                        TextInput::make('content.ui.form_copy.captcha_load_error')->label('Security check load error')->required()->maxLength(220),
                        TextInput::make('content.ui.form_copy.captcha_required')->label('Security check required message')->required()->maxLength(180),
                        TextInput::make('content.ui.form_copy.sending_label')->label('Sending state text')->required()->maxLength(80),
                        TextInput::make('content.ui.form_copy.submit_error')->label('Submission error message')->required()->maxLength(180),
                    ])
                    ->columns(2),
                Section::make('Hero background')
                    ->description('Choose an image from the media library or upload a new one.')
                    ->schema([
                        TextInput::make('content.media.hero_background')->hidden(),
                        TextInput::make('content.media.hero_background_alt')
                            ->label('Background image alternative text')
                            ->required()
                            ->maxLength(180),
                        MediaPicker::forField('content.media.hero_background', 'bachelor-landing/hero')
                            ->label('Background image'),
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
            Notification::make()->title('Could not save Hero content')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $savedContent = is_array($savedContent) ? $savedContent : [];
        $content = array_replace_recursive($savedContent, $data['content'] ?? []);
        $content['media'] = is_array($content['media'] ?? null) ? $content['media'] : [];
        $content['media'] = MediaPicker::syncFieldFromAsset($content['media'], 'hero_background');

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor Hero content saved')->success()->send();
        }
    }
}
