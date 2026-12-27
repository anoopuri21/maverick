<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Settings\CareerPageSettings;
use App\Settings\CareerSeoSettings;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageCareerPage extends Page implements HasForms
{
    use SavesSettingsGroups;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'Site Settings';
    protected static ?string $navigationLabel = 'Career Page';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.manage-career-page';

    public array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'content' => safe_settings(CareerPageSettings::class)->toArray(),
            'seo' => safe_settings(CareerSeoSettings::class)->toArray(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Tabs::make('Career Page')
                    ->tabs([
                        Tab::make('Content')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                TextInput::make('content.eyebrow')->label('Eyebrow'),
                                TextInput::make('content.heading')->label('Heading'),
                                TextInput::make('content.heading_italic')->label('Heading Italic Accent'),
                                RichEditor::make('content.description')->columnSpanFull(),
                                MediaPicker::forField('content.hero_background_image', 'career/hero')
                                    ->label('Hero Background Image'),
                                TextInput::make('content.cta_label')->label('Hero CTA Label'),
                                TextInput::make('content.form_title')->label('Application Form Title'),
                                Textarea::make('content.form_subtitle')->label('Application Form Subtitle')->rows(3),
                                Textarea::make('content.empty_message')->label('Empty Positions Message')->rows(3)->columnSpanFull(),
                            ]),
                        Tab::make('SEO')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                TextInput::make('seo.meta_title')->label('Meta Title'),
                                Textarea::make('seo.meta_description')->label('Meta Description')->rows(3),
                                Textarea::make('seo.meta_keywords')->label('Meta Keywords')->rows(2),
                                Grid::make(2)->schema([
                                    TextInput::make('seo.canonical_url')->label('Canonical URL'),
                                    Select::make('seo.robots')->label('Robots')
                                        ->options([
                                            'index, follow' => 'Index, Follow (Default)',
                                            'noindex, follow' => 'No Index, Follow',
                                            'index, nofollow' => 'Index, No Follow',
                                            'noindex, nofollow' => 'No Index, No Follow',
                                        ]),
                                ]),
                                TextInput::make('seo.og_title')->label('OG Title')->maxLength(60),
                                Textarea::make('seo.og_description')->label('OG Description')->rows(3)->maxLength(200),
                                MediaPicker::forField('seo.og_image_url', 'career/seo')->label('OG Image'),
                                Grid::make(2)->schema([
                                    Select::make('seo.og_type')->label('OG Type')
                                        ->options(['website' => 'Website', 'article' => 'Article', 'profile' => 'Profile']),
                                    Select::make('seo.twitter_card')->label('Twitter Card')
                                        ->options(['summary' => 'Summary', 'summary_large_image' => 'Summary Large Image']),
                                ]),
                                TextInput::make('seo.twitter_title')->label('Twitter Title')->maxLength(70),
                                Textarea::make('seo.twitter_description')->label('Twitter Description')->rows(3)->maxLength(200),
                                MediaPicker::forField('seo.twitter_image_url', 'career/seo')->label('Twitter Image'),
                                Textarea::make('seo.schema_json')->label('Schema.org JSON-LD')->rows(6),
                                Textarea::make('seo.custom_head_scripts')->label('Custom Head Scripts')->rows(4),
                                Textarea::make('seo.custom_body_scripts')->label('Custom Body Scripts')->rows(4),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();

            $content = $data['content'] ?? [];
            $content = MediaPicker::syncFieldFromAsset($content, 'hero_background_image');
            $seo = $data['seo'] ?? [];
            $seo = MediaPicker::syncFieldFromAsset($seo, 'og_image_url');
            $seo = MediaPicker::syncFieldFromAsset($seo, 'twitter_image_url');

            $this->saveSettingsGroup(CareerPageSettings::class, $content);
            $this->saveSettingsGroup(CareerSeoSettings::class, $seo);

            Notification::make()
                ->title('Career Page saved')
                ->success()
                ->send();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Could not save Career Page')
                ->danger()
                ->send();
        }
    }
}
