<?php

namespace App\Filament\Resources\Operations\Pages;

use App\Filament\Resources\Operations\OperationResource;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class DetailOperation extends Page
{
    use InteractsWithRecord;

    protected static string $resource = OperationResource::class;

    protected string $view = 'filament.resources.operations.pages.detail-operation';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }
}
