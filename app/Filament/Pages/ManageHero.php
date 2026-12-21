<?php

namespace App\Filament\Pages;

use App\Settings\HeroSettings;
use App\Support\HeroVideoStorage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\SettingsPage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ManageHero extends SettingsPage
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationGroup = 'Homepage';
    protected static ?string $navigationLabel = 'Hero Section';
    protected static ?int $navigationSort = 1;
    protected static string $settings = HeroSettings::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $path = HeroVideoStorage::pathFromUrl($data['video_url'] ?? null);
        $data['video_source'] = $path ? 'upload' : 'url';
        $data['video_upload'] = $path;
        if ($path) {
            $data['video_url'] = null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $source = $data['video_source'] ?? 'url';
        if (! in_array($source, ['url', 'upload'], true)) {
            throw ValidationException::withMessages(['data.video_source' => 'Choose a valid video source.']);
        }

        if ($source === 'upload') {
            $path = $data['video_upload'] ?? null;
            $url = is_string($path) ? '/storage/'.$path : null;
            if (! HeroVideoStorage::pathFromUrl($url) || ! Storage::disk('public')->exists($path)) {
                throw ValidationException::withMessages(['data.video_upload' => 'Upload a valid MP4 or WebM video.']);
            }
            $data['video_url'] = $url;
        }

        unset($data['video_source'], $data['video_upload']);

        return $data;
    }

    public function save(): void
    {
        $oldUrl = app(HeroSettings::class)->video_url;
        parent::save();
        // parent::save() only returns normally after a successful settings save,
        // or a halted save. Comparing persisted URLs also protects halted saves.
        app()->forgetInstance(HeroSettings::class);
        $newUrl = app(HeroSettings::class)->video_url;
        HeroVideoStorage::deletePrevious($oldUrl, $newUrl);
    }

    public function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Headline')
                ->schema([
                    TextInput::make('eyebrow')
                        ->label('Eyebrow Text')
                        ,
                    Grid::make(3)->schema([
                        TextInput::make('headline_line1'),
                        TextInput::make('headline_line2'),
                        TextInput::make('headline_line3')
                            ->label('Headline Line 3 (Accent/Red)')
                            ,
                    ]),
                    TextInput::make('subheading')->columnSpanFull(),
                ]),

            Section::make('CTA Buttons')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('cta_primary_text')->label('Primary Button Text'),
                        TextInput::make('cta_primary_url')->label('Primary Button URL'),
                        TextInput::make('cta_secondary_text')->label('Secondary Button Text'),
                        TextInput::make('cta_secondary_url')->label('Secondary Button URL'),
                    ]),
                ]),

            Section::make('Background Video')
                ->schema([
                    Radio::make('video_source')
                        ->label('Video source')
                        ->options(['url' => 'Video URL', 'upload' => 'Upload video'])
                        ->default('url')
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                    TextInput::make('video_url')
                        ->label('Background Video URL')
                        ->nullable()
                        ->visible(fn (Get $get): bool => $get('video_source') === 'url')
                        ->helperText('Use a direct MP4 or WebM video URL; YouTube page links are not supported.')
                        ->columnSpanFull(),
                    FileUpload::make('video_upload')
                        ->label('Upload background video')
                        ->disk('public')
                        ->directory(HeroVideoStorage::DIRECTORY)
                        ->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm'])
                        ->maxSize(51200)
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => HeroVideoStorage::filename($file->getMimeType()))
                        ->required(fn (Get $get): bool => $get('video_source') === 'upload')
                        ->visible(fn (Get $get): bool => $get('video_source') === 'upload')
                        ->helperText('MP4 or WebM, maximum 50 MB. Replacing this video or saving a URL deletes the old upload.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}