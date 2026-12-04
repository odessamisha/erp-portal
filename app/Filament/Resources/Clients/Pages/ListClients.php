<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    public function getTabs(): array
    {
        return [
            'private' => Tab::make()->label('Физ. лица')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','private');
                }),
            'business_l' => Tab::make()->label('Юр. лица (Лена)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',5);
                }),
            'business_s' => Tab::make()->label('Юр. лица (Степан)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',3);
                }),    
            'business_a' => Tab::make()->label('Юр. лица (Артем)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',2);
                }),    
            'dolgi' => Tab::make()->label('Должники')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('balance','<',0);
                }),
            'block' => Tab::make()->label('Заблокированные')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('is_locked',true);
                }),
            'garbage' => Tab::make()->label('Корзина')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('is_active',false);
                })
            ,    
        ];
    }

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
