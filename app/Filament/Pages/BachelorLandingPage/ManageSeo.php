<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\MediaAsset;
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
use Illuminate\Support\Facades\Cache;
use Throwable;

class ManageSeo extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $slug = 'bachelor-seo';

    protected static ?string $navigationLabel = 'Bachelor Landing Page — SEO';

    protected static ?int $navigationSort = 9;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-seo';

    public array $data = [];

    public function mount(): void
    {
        $seo = safe_settings(BachelorLandingSeoSettings::class)->toArray();

        foreach (['og_image_url', 'twitter_image_url'] as $field) {
            $seo["{$field}_asset_id"] = filled($seo[$field] ?? null)
                ? MediaAsset::query()->where('url', $seo[$field])->value('id')
                : null;
        }

        $this->form->fill(['seo' => $seo]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_seo_hint')
                    ->label('')
                    ->content('These SEO settings apply only to /bachelor-degrees-uae-gcc. MBA & Masters SEO has its own separate page. The canonical URL is fixed to this page’s approved route, and structured data is generated safely from the page title and description.'),
                Section::make('Search result metadata')
                    ->description('Keep the title specific and concise; write a useful summary that matches the visible page content.')
                    ->schema([
                        TextInput::make('seo.meta_title')
                            ->label('Meta title')
                            ->required()
                            ->maxLength(70)
                            ->helperText('Aim for about 50–60 characters. Maximum 70 characters.'),
                        Textarea::make('seo.meta_description')
                            ->label('Meta description')
                            ->required()
                            ->rows(3)
                            ->maxLength(180)
                            ->helperText('Aim for about 140–160 characters. Maximum 180 characters.')
                            ->columnSpanFull(),

                        Select::make('seo.robots')
                            ->label('Robots directive')
                            ->options([
                                'index, follow' => 'Index, follow',
                                'noindex, follow' => 'Noindex, follow',
                                'index, nofollow' => 'Index, nofollow',
                                'noindex, nofollow' => 'Noindex, nofollow',
                            ])
                            ->required()
                            ->helperText('Choose noindex only when this page should be excluded from search results.'),
                    ])
                    ->columns(2),
                Section::make('Social sharing')
                    ->description('Social titles and descriptions fall back to the search metadata when left blank.')
                    ->schema([
                        TextInput::make('seo.og_title')
                            ->label('Open Graph title')
                            ->maxLength(100)
                            ->helperText('Used for Facebook, WhatsApp, LinkedIn and other link previews.'),
                        Textarea::make('seo.og_description')
                            ->label('Open Graph description')
                            ->rows(2)
                            ->maxLength(300),
                        TextInput::make('seo.og_image_url')
                            ->label('Open Graph image URL')
                            ->url()
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(2000)
                            ->helperText('Use an HTTPS image URL, or choose a library image below. Clear the selected library image to switch back to a URL.')
                            ->columnSpanFull(),
                        MediaPicker::forField('seo.og_image_url', 'bachelor-landing/seo')
                            ->label('Choose Open Graph image')
                            ->helperText('Recommended landscape image: 1200 × 630 px. A selected library image replaces the URL above.')
                            ->columnSpanFull(),

                        Select::make('seo.twitter_card')
                            ->label('Twitter card')
                            ->options([
                                'summary' => 'Summary',
                                'summary_large_image' => 'Summary large image',
                            ])
                            ->required()
                            ->helperText('Choose summary_large_image when sharing a landscape image.'),
                        TextInput::make('seo.twitter_title')
                            ->label('X/Twitter title')
                            ->maxLength(100)
                            ->helperText('Leave blank to use the meta title.'),

                        Textarea::make('seo.twitter_description')->label('Twitter description')->rows(2)->maxLength(300),
                        TextInput::make('seo.twitter_image_url')
                            ->label('X/Twitter image URL')
                            ->url()
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(2000)
                            ->helperText('Use an HTTPS image URL, or choose a library image below. Clear the selected library image to switch back to a URL.')
                            ->columnSpanFull(),
                        MediaPicker::forField('seo.twitter_image_url', 'bachelor-landing/seo')
                            ->label('Choose X/Twitter image')
                            ->helperText('For summary_large_image, use a landscape image; blank uses the Open Graph image.')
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

        $seo = is_array($data['seo'] ?? null) ? $data['seo'] : [];
        $seo = MediaPicker::syncFieldFromAsset($seo, 'og_image_url');
        $seo = MediaPicker::syncFieldFromAsset($seo, 'twitter_image_url');
        unset($seo['og_image_url_asset_id'], $seo['twitter_image_url_asset_id']);

        if ($this->saveSettingsGroup(BachelorLandingSeoSettings::class, $seo, preserveExistingImages: false)) {
            $sitemapCacheKey = 'sitemap.xml.'.hash('sha256', request()->getSchemeAndHttpHost());
            try {
                Cache::forget($sitemapCacheKey);
            } catch (Throwable) {
                // SEO settings remain saved even if an optional cache store is unavailable.
            }

            Notification::make()->title('Bachelor landing page SEO saved')->success()->send();
        }
    }
}
