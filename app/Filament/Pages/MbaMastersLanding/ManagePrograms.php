<?php

namespace App\Filament\Pages\MbaMastersLanding;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Pages\MbaMastersLanding\Concerns\ManagesMbaMastersChunk;
use App\Settings\MbaMastersFeesSettings;
use App\Settings\MbaMastersJourneySettings;
use App\Settings\MbaMastersLearningSettings;
use App\Settings\MbaMastersMastersSettings;
use App\Settings\MbaMastersMbaSettings;
use App\Settings\MbaMastersOverviewSettings;
use App\Settings\MbaMastersWhySettings;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class ManagePrograms extends Page implements HasForms
{
    use InteractsWithForms;
    use ManagesMbaMastersChunk;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Master Landing page';

    protected static ?string $navigationLabel = 'MBA Masters — Programs';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.mba-masters-landing.chunk';

    public function mount(): void
    {
        $overview = safe_settings(MbaMastersOverviewSettings::class)->toArray();
        $overview['items'] = array_values($overview['items'] ?? []);

        $why = safe_settings(MbaMastersWhySettings::class)->toArray();
        $why['chapters'] = array_values($why['chapters'] ?? []);

        $journey = safe_settings(MbaMastersJourneySettings::class)->toArray();
        $journey['steps'] = array_values($journey['steps'] ?? []);

        $mba = safe_settings(MbaMastersMbaSettings::class)->toArray();
        $mba['tabs'] = array_values($mba['tabs'] ?? []);
        foreach ($mba['tabs'] as &$tab) {
            $tab['universities'] = array_values($tab['universities'] ?? []);
            $tab['universities'] = $this->hydrateRepeaterMediaFields($tab['universities'], 'logo');
            $tab['universities'] = $this->hydrateRepeaterMediaFields($tab['universities'], 'image');
            foreach ($tab['universities'] as &$uni) {
                $uni['programs'] = array_values($uni['programs'] ?? []);
            }
            unset($uni);
        }
        unset($tab);

        $masters = safe_settings(MbaMastersMastersSettings::class)->toArray();
        $masters['universities'] = array_values($masters['universities'] ?? []);
        $masters['universities'] = $this->hydrateRepeaterMediaFields($masters['universities'], 'logo');
        $masters['universities'] = $this->hydrateRepeaterMediaFields($masters['universities'], 'image');
        foreach ($masters['universities'] as &$uni) {
            $uni['programs'] = array_values($uni['programs'] ?? []);
        }
        unset($uni);
        $masters['trending'] = array_values($masters['trending'] ?? []);

        $fees = safe_settings(MbaMastersFeesSettings::class)->toArray();
        $fees['rows'] = array_values($fees['rows'] ?? []);
        $fees['blocks'] = array_values($fees['blocks'] ?? []);

        $learning = safe_settings(MbaMastersLearningSettings::class)->toArray();
        $learning['points'] = array_values($learning['points'] ?? []);

        $this->form->fill([
            'overview' => $overview,
            'why' => $why,
            'journey' => $journey,
            'mba' => $mba,
            'masters' => $masters,
            'fees' => $fees,
            'learning' => $learning,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->chunkHint('Edits overview, why, admission journey, MBA/Master’s catalogs, fees and learning only.'),
                Section::make('Program overview')
                    ->schema([
                        TextInput::make('overview.label')->label('Section label'),
                        TextInput::make('overview.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('overview.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        TextInput::make('overview.core_kicker')->label('Circle kicker'),
                        Textarea::make('overview.core_text')->label('Circle text')->rows(2)->columnSpanFull()
                            ->helperText('Each line appears on its own line inside the circle.'),
                        TextInput::make('overview.guide_label')->label('Guide link text'),
                        TextInput::make('overview.guide_url')->label('Guide link URL')->columnSpanFull(),
                        TextInput::make('overview.plate_image')->hidden(),
                        MediaPicker::forField('overview.plate_image', 'mba-masters-landing/overview')
                            ->label('Editorial plate image')
                            ->columnSpanFull(),
                        Repeater::make('overview.items')
                            ->schema([
                                TextInput::make('title')->label('Title')->required(),
                                $this->richEditor('text', 'Text'),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add rail')
                            ->columnSpanFull(),
                        TextInput::make('overview.cta_primary_label')->label('Primary CTA label'),
                        TextInput::make('overview.cta_primary_url')->label('Primary CTA URL'),
                        TextInput::make('overview.cta_secondary_label')->label('Secondary CTA label'),
                        TextInput::make('overview.cta_secondary_url')->label('Secondary CTA URL'),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Why choose Maverick')
                    ->schema([
                        TextInput::make('why.label')->label('Section label'),
                        TextInput::make('why.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('why.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        Repeater::make('why.chapters')
                            ->schema([
                                TextInput::make('title')->label('Title')->required(),
                                $this->richEditor('text', 'Text'),
                                TextInput::make('anchor')->label('Optional link (#mlp-mba)')->placeholder('#mlp-enquire'),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add chapter')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Admission journey')
                    ->schema([
                        TextInput::make('journey.label')->label('Section label'),
                        TextInput::make('journey.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('journey.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        Repeater::make('journey.steps')
                            ->schema([
                                TextInput::make('title')->label('Title')->required(),
                                $this->richEditor('text', 'Text'),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add step')
                            ->columnSpanFull(),
                        TextInput::make('journey.cta_label')->label('CTA label'),
                        TextInput::make('journey.cta_url')->label('CTA URL'),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('MBA specializations')
                    ->schema([
                        TextInput::make('mba.label')->label('Section label'),
                        TextInput::make('mba.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('mba.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        TextInput::make('mba.stage_image')->hidden(),
                        MediaPicker::forField('mba.stage_image', 'mba-masters-landing/mba')
                            ->label('Section stage image')
                            ->columnSpanFull(),
                        Repeater::make('mba.tabs')
                            ->label('Tabs')
                            ->schema([
                                TextInput::make('key')->label('Key')->placeholder('general')->required(),
                                TextInput::make('label')->label('Tab label')->required(),
                                Repeater::make('universities')
                                    ->schema([
                                        TextInput::make('name')->label('University')->required()->columnSpanFull(),
                                        Hidden::make('specification'),
                                        TextInput::make('logo')->hidden(),
                                        MediaPicker::forField('logo', 'mba-masters-landing/mba/logos')->label('Logo'),
                                        TextInput::make('image')->hidden(),
                                        MediaPicker::forField('image', 'mba-masters-landing/mba/campuses')
                                            ->label('MBA card image (shown on website)'),
                                        Repeater::make('programs')
                                            ->schema([
                                                TextInput::make('title')->label('Program title')->required(),
                                            ])
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->addActionLabel('Add program')
                                            ->columnSpanFull(),
                                    ])
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                    ->addActionLabel('Add university')
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->addActionLabel('Add tab')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Master\'s programs')
                    ->schema([
                        TextInput::make('masters.label')->label('Section label'),
                        TextInput::make('masters.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('masters.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        TextInput::make('masters.stage_image')->hidden(),
                        MediaPicker::forField('masters.stage_image', 'mba-masters-landing/masters')
                            ->label('Section stage image')
                            ->columnSpanFull(),
                        Repeater::make('masters.universities')
                            ->label('Universities')
                            ->schema([
                                TextInput::make('name')->label('University')->required()->columnSpanFull(),
                                Hidden::make('specification'),
                                TextInput::make('logo')->hidden(),
                                MediaPicker::forField('logo', 'mba-masters-landing/masters/logos')->label('Logo'),
                                TextInput::make('image')->hidden(),
                                MediaPicker::forField('image', 'mba-masters-landing/masters/campuses')->label('Campus / plate image'),
                                Repeater::make('programs')
                                    ->schema([
                                        TextInput::make('title')->label('Program title')->required(),
                                    ])
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->addActionLabel('Add program')
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->addActionLabel('Add university')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Trending specialisations')
                    ->schema([
                        TextInput::make('masters.trending_title')
                            ->label('Title')
                            ->helperText('Two-tone: text before | renders dark navy, text after | renders gold. Example: Trending|Specialisations')
                            ->columnSpanFull(),
                        Repeater::make('masters.trending')
                            ->label('Trending specialisations')
                            ->schema([
                                TextInput::make('label')->label('Specialisation')->required()->columnSpanFull(),
                                TextInput::make('percent')->label('Percent %')->numeric()->required()->minValue(0)->maxValue(100),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->addActionLabel('Add specialisation')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Fees & payment')
                    ->schema([
                        TextInput::make('fees.label')->label('Section label'),
                        TextInput::make('fees.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('fees.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        Textarea::make('fees.note')->label('Footnote / disclaimer')->rows(2)->columnSpanFull(),
                        TextInput::make('fees.banner_label')->label('Fee banner label'),
                        TextInput::make('fees.banner_value')->label('Fee banner value'),
                        TextInput::make('fees.stage_image')->hidden(),
                        MediaPicker::forField('fees.stage_image', 'mba-masters-landing/fees')
                            ->label('Background plate image')
                            ->columnSpanFull(),
                        Repeater::make('fees.rows')
                            ->label('Fee rows')
                            ->schema([
                                TextInput::make('program')->label('Program')->required()->columnSpanFull(),
                                TextInput::make('duration')->label('Duration'),
                                TextInput::make('mode')->label('Study mode'),
                                TextInput::make('payment')->label('Payment option'),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['program'] ?? null)
                            ->addActionLabel('Add row')
                            ->columnSpanFull(),
                        Repeater::make('fees.blocks')
                            ->label('Fee detail blocks')
                            ->schema([
                                TextInput::make('title')->label('Title')->required()->columnSpanFull(),
                                Textarea::make('text')->label('Text')->rows(3)->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add block')
                            ->columnSpanFull(),
                        TextInput::make('fees.cta_primary_label')->label('Primary CTA label'),
                        TextInput::make('fees.cta_primary_url')->label('Primary CTA URL'),
                        TextInput::make('fees.cta_secondary_label')->label('Secondary CTA label'),
                        TextInput::make('fees.cta_secondary_url')->label('Secondary CTA URL'),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
                Section::make('Learning experience')
                    ->schema([
                        TextInput::make('learning.label')->label('Section label'),
                        TextInput::make('learning.heading')->label('Heading')->columnSpanFull(),
                        Textarea::make('learning.intro')->label('Intro')->rows(2)->columnSpanFull(),
                        TextInput::make('learning.plate_image')->hidden(),
                        MediaPicker::forField('learning.plate_image', 'mba-masters-landing/learning')
                            ->label('Study desk plate image')
                            ->columnSpanFull(),
                        TextInput::make('learning.plate_caption')->label('Plate caption')->columnSpanFull(),
                        Repeater::make('learning.points')
                            ->label('Learning points')
                            ->schema([
                                TextInput::make('title')->label('Title')->required(),
                                $this->richEditor('text', 'Text'),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add point')
                            ->columnSpanFull(),
                        TextInput::make('learning.cta_primary_label')->label('Primary CTA label'),
                        TextInput::make('learning.cta_primary_url')->label('Primary CTA URL'),
                        TextInput::make('learning.cta_secondary_label')->label('Secondary CTA label'),
                        TextInput::make('learning.cta_secondary_url')->label('Secondary CTA URL'),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->getFormStateOrNotify();
        if ($data === null) {
            return;
        }

        $existingMba = safe_settings(MbaMastersMbaSettings::class)->toArray();
        $existingMasters = safe_settings(MbaMastersMastersSettings::class)->toArray();

        $overview = $this->syncImageIfSelected($data['overview'] ?? [], 'plate_image');
        $overview['items'] = array_values($overview['items'] ?? []);

        $why = $data['why'] ?? [];
        $why['chapters'] = array_values($why['chapters'] ?? []);

        $journey = $data['journey'] ?? [];
        $journey['steps'] = array_values($journey['steps'] ?? []);

        $mba = $this->syncImageIfSelected($data['mba'] ?? [], 'stage_image');
        foreach ($mba['tabs'] ?? [] as $ti => &$tab) {
            $tab['universities'] = $this->hydrateRepeaterMediaFields($tab['universities'] ?? [], 'logo');
            $tab['universities'] = $this->hydrateRepeaterMediaFields($tab['universities'] ?? [], 'image');
            foreach ($tab['universities'] ?? [] as &$uni) {
                $uni = $this->syncImageIfSelected($uni, 'logo');
                $uni = $this->syncImageIfSelected($uni, 'image');
                $uni['programs'] = array_values($uni['programs'] ?? []);
            }
            unset($uni);
            $tab['universities'] = $this->preserveRepeaterImageFields(
                array_values($tab['universities'] ?? []),
                $existingMba['tabs'][$ti]['universities'] ?? [],
                'logo'
            );
            $tab['universities'] = $this->preserveRepeaterImageFields(
                $tab['universities'],
                $existingMba['tabs'][$ti]['universities'] ?? [],
                'image'
            );
        }
        unset($tab);
        $mba['tabs'] = array_values($mba['tabs'] ?? []);

        $masters = $this->syncImageIfSelected($data['masters'] ?? [], 'stage_image');
        $masters['universities'] = $this->hydrateRepeaterMediaFields($masters['universities'] ?? [], 'logo');
        $masters['universities'] = $this->hydrateRepeaterMediaFields($masters['universities'] ?? [], 'image');
        foreach ($masters['universities'] ?? [] as &$uni) {
            $uni = $this->syncImageIfSelected($uni, 'logo');
            $uni = $this->syncImageIfSelected($uni, 'image');
            $uni['programs'] = array_values($uni['programs'] ?? []);
        }
        unset($uni);
        $masters['universities'] = $this->preserveRepeaterImageFields(
            array_values($masters['universities'] ?? []),
            $existingMasters['universities'] ?? [],
            'logo'
        );
        $masters['universities'] = $this->preserveRepeaterImageFields(
            $masters['universities'],
            $existingMasters['universities'] ?? [],
            'image'
        );
        $masters['trending'] = array_values($masters['trending'] ?? []);

        $fees = $this->syncImageIfSelected($data['fees'] ?? [], 'stage_image');
        $fees['rows'] = array_values($fees['rows'] ?? []);
        $fees['blocks'] = array_values($fees['blocks'] ?? []);

        $learning = $this->syncImageIfSelected($data['learning'] ?? [], 'plate_image');
        $learning['points'] = array_values($learning['points'] ?? []);

        $ok = $this->saveSettingsGroup(MbaMastersOverviewSettings::class, $overview)
            && $this->saveSettingsGroup(MbaMastersWhySettings::class, $why)
            && $this->saveSettingsGroup(MbaMastersJourneySettings::class, $journey)
            && $this->saveSettingsGroup(MbaMastersMbaSettings::class, $mba)
            && $this->saveSettingsGroup(MbaMastersMastersSettings::class, $masters)
            && $this->saveSettingsGroup(MbaMastersFeesSettings::class, $fees)
            && $this->saveSettingsGroup(MbaMastersLearningSettings::class, $learning);

        if ($ok) {
            $this->notifySaved('Programs');
        }
    }
}
