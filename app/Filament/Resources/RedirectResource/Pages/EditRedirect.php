<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Models\Redirect;
use App\Services\HtaccessRedirectSynchronizer;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;

    private ?string $legacySourcePathBeforeSave = null;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->legacySourcePathBeforeSave = $this->record->source_path;

        return app(HtaccessRedirectSynchronizer::class)->validateRedirect(
            $data['source_path'] ?? '',
            $data['destination_path'] ?? '',
            (int) $this->record->getKey(),
        );
    }

    protected function afterSave(): void
    {
        RedirectResource::synchronizeAndNotify($this->legacySourcePathBeforeSave);
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->after(fn (Redirect $record) => RedirectResource::synchronizeAndNotify($record->source_path)),
        ];
    }
}
