<?php

namespace App\Filament\Resources\PayLoads\Pages;

use App\Filament\Resources\PayLoads\PayLoadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPayLoads extends ListRecords
{
    protected static string $resource = PayLoadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
