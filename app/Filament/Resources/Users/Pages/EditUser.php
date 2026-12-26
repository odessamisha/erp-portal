<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn($record): bool => (int) $record->id !== (int) Auth::user()->id)
                ->modalHeading('Удалить пользователя')
                ->successNotificationTitle('Пользователь удален'),
        ];
    }

    protected function getNotificationTitle(): ?string
    {
        return 'Пользователь успешно обновлен';
    }

        protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
