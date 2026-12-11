<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Settings\BachelorLandingSeoSettings;
use Filament\Forms\Components\Placeholder;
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

class ManageSeo extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $slug = 'bachelor-seo';

    protected static ?string $navigationLabel = 'Bachelor Landing Page — SEO';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-seo';

    public array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'seo' => safe_settings(BachelorLandingSeoSettings::class)->toArray(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_seo_hint')
                    ->label('')
                    ->content('These SEO settings apply only to /bachelor-degrees-uae-gcc. MBA & Masters SEO has its own separate page. The canonical URL is fixed; structured data is generated from visible page content.'),
                Section::make('Search result metadata')
                    ->schema([
                        TextInput::make('seo.meta_title')->label('Meta title')->required()->maxLength(70),
                        Textarea::make('seo.meta_description')->label('Meta description')->required()->rows(3)->maxLength(180)->columnSpanFull(),
                        Select::make('seo.robots')
                            ->label('Robots directive')
                            ->options([
                                'index, follow' => 'Index, follow',
                                'noindex, follow' => 'Noindex, follow',
                                'index, nofollow' => 'Index, nofollow',
                                'noindex, nofollow' => 'Noindex, nofollow',
                            ])
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Social sharing')
                    ->schema([
                        TextInput::make('seo.og_title')->label('Open Graph title')->maxLength(100),
                        Textarea::make('seo.og_description')->label('Open Graph description')->rows(2)->maxLength(300),
                        TextInput::make('seo.og_image_url')
                            ->label('Open Graph image URL')
                            ->url()
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        Select::make('seo.twitter_card')
                            ->label('Twitter card')
                            ->options([
                                'summary' => 'Summary',
                                'summary_large_image' => 'Summary large image',
                            ])
                            ->required(),
                        TextInput::make('seo.twitter_title')->label('Twitter title')->maxLength(100),
                        Textarea::make('seo.twitter_description')->label('Twitter description')->rows(2)->maxLength(300),
                        TextInput::make('seo.twitter_image_url')
                            ->label('Twitter image URL')
                            ->url()
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save SEO settings')->danger()->send();

            return;
        }

        if ($this->saveSettingsGroup(BachelorLandingSeoSettings::class, $data['seo'] ?? [])) {
            Notification::make()->title('Bachelor landing page SEO saved')->success()->send();
        }
    }
}
