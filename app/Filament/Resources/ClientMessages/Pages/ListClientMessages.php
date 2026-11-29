<?php

namespace App\Filament\Resources\ClientMessages\Pages;

use App\Filament\Resources\ClientMessages\ClientMessageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\ClientMessage;

class ListClientMessages extends ListRecords
{
    protected static string $resource = ClientMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
          //  CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        
        $counts = ClientMessage::query()
            ->selectRaw('COUNT(CASE WHEN status = '.'"delivered"'.' THEN 1 END) AS is_delivered')
            ->selectRaw('COUNT(CASE WHEN status = '.'"prepared"'.' THEN 1 END) AS is_undelivered')
            ->selectRaw('COUNT(CASE WHEN status = '.'"error"'.' THEN 1 END) AS is_error')

            ->first();  

    
        return [
            'all' => Tab::make()->label('Все сообщения')
                ->badge(ClientMessage::all()->count()),

            'delivered' => Tab::make()->label('Доставленные')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('status','delivered');
                })
                ->badge($counts->is_delivered)
                ->badgeColor('info'),
            'undilevered' => Tab::make()->label('Не доставленные')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('status','prepared');
                })
                ->badge($counts->is_undelivered)
                ->badgeColor('warning'),

            'errors' => Tab::make()->label('Ошибки')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('status','error');
                })
                ->badge($counts->is_error)
                ->badgeColor('danger'),    
        ];
    }

}
