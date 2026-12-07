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
            Actions\Action::make('import')
                ->label('Import from .htaccess')
                ->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    try {
                        $result = app(HtaccessRedirectSynchronizer::class)->importFromHtaccess();

                        Notification::make()
                            ->title('Compared .htaccess with the redirect list')
                            ->body(sprintf(
                                '%d imported, %d already matched, %d conflicts left unchanged, %d unsupported rules skipped. .htaccess was not modified.',
                                $result['imported'],
                                $result['matched'],
                                $result['conflicts'],
                                $result['unsupported'],
                            ))
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->title('Could not compare .htaccess')
                            ->body('No file changes were made. '.$exception->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
