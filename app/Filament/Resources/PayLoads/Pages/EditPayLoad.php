<?php

namespace App\Filament\Resources\PayLoads\Pages;

use App\Filament\Resources\PayLoads\PayLoadResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayLoad extends EditRecord
{
    protected static string $resource = PayLoadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
