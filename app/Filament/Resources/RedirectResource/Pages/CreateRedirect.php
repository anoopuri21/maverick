<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Services\HtaccessRedirectSynchronizer;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return app(HtaccessRedirectSynchronizer::class)->validateRedirect(
            $data['source_path'] ?? '',
            $data['destination_path'] ?? '',
        );
    }

    protected function afterCreate(): void
    {
        RedirectResource::synchronizeAndNotify($this->record->source_path);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }
}
