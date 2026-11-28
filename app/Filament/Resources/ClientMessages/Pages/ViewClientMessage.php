<?php

namespace App\Filament\Resources\ClientMessages\Pages;

use App\Filament\Resources\ClientMessages\ClientMessageResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewClientMessage extends ViewRecord
{
    protected static string $resource = ClientMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
           // EditAction::make(),
        ];
    }

     public function getTitle(): string|Htmlable
    {
        return 'Сообщение для клиента - '.$this->getBaseRecord()->getAttributeValue('messenger');
    }
}
