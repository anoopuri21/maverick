<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use App\Rules\ValidRedirectPath;
use App\Services\HtaccessRedirectSynchronizer;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?string $navigationGroup = 'Site Settings';

    protected static ?string $navigationLabel = 'URL Redirects';

    protected static ?int $navigationSort = 90;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('source_path')
                ->label('Old URL')
                ->placeholder('/old-page')
                ->helperText('Same-site path only. Leading slash is optional; trailing slashes are normalized.')
                ->required()
                ->maxLength(500)
                ->rules([new ValidRedirectPath]),
            TextInput::make('destination_path')
                ->label('New URL')
                ->placeholder('/new-page')
                ->helperText('Same-site path only. Use / to redirect to the homepage.')
                ->required()
                ->maxLength(2048)
                ->rules([new ValidRedirectPath]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')
                    ->label('Old URL')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('destination_path')
                    ->label('New URL')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('source_path')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->after(fn () => static::synchronizeAndNotify()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }

    public static function synchronizeAndNotify(): bool
    {
        try {
            app(HtaccessRedirectSynchronizer::class)->synchronize();

            Notification::make()
                ->title('Redirect rules synchronized')
                ->success()
                ->send();

            return true;
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Database saved, but .htaccess was not synchronized')
                ->body('The redirect list has changed, but the rule may not be active yet. Check file permissions or markers, then use “Sync .htaccess” to retry.')
                ->danger()
                ->persistent()
                ->send();

            return false;
        }
    }
}
