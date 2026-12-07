<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Services\HtaccessRedirectSynchronizer;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('synchronize')
                ->label('Sync .htaccess')
                ->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    try {
                        app(HtaccessRedirectSynchronizer::class)->synchronize();

                        Notification::make()
                            ->title('Redirect rules synchronized')
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->title('Could not synchronize .htaccess')
                            ->body($exception->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
