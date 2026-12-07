<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Services\HtaccessRedirectSynchronizer;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return app(HtaccessRedirectSynchronizer::class)->validateRedirect(
            $data['source_path'] ?? '',
            $data['destination_path'] ?? '',
            (int) $this->record->getKey(),
        );
    }

    protected function afterSave(): void
    {
        RedirectResource::synchronizeAndNotify();
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->after(fn () => RedirectResource::synchronizeAndNotify()),
        ];
    }
}
