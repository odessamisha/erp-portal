<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use App\Models\Client;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    public function getTabs(): array
    {
        $counts = Client::query()
            ->selectRaw('COUNT(CASE WHEN client_type = '.'"private"'.' THEN 1 END) AS private')
            ->selectRaw('COUNT(CASE WHEN client_type = '.'"business"'.' AND provider_id = 5 THEN 1 END) AS business_l')
            ->selectRaw('COUNT(CASE WHEN client_type = '.'"business"'.' AND provider_id = 3 THEN 1 END) AS business_s')
            ->selectRaw('COUNT(CASE WHEN client_type = '.'"business"'.' AND provider_id = 2 THEN 1 END) AS business_a')
            ->selectRaw('COUNT(CASE WHEN balance <= credit_balance and balance < 0 THEN 1 END) AS dolgi')
            ->selectRaw('COUNT(CASE WHEN is_locked IS TRUE THEN 1 END) AS block')
            ->selectRaw('COUNT(CASE WHEN is_active IS FALSE THEN 1 END) AS garbage')

            ->first();  

        return [
            'private' => Tab::make()->label('Физ. лица')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','private');
                })
                ->badge($counts->private)
                ->badgeColor('info'),

            'business_l' => Tab::make()->label('Юр. лица (Лена)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',5);
                })
                ->badge($counts->business_l)
                ->badgeColor('info'),

            'business_s' => Tab::make()->label('Юр. лица (Степан)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',3);
                })
                ->badge($counts->business_s)
                ->badgeColor('info'),    

            'business_a' => Tab::make()->label('Юр. лица (Артем)')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('client_type','business')->where('provider_id',2);
                })
                ->badge($counts->business_a)
                ->badgeColor('info'),    

            'dolgi' => Tab::make()->label('Должники')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereRaw('balance <= credit_balance and balance < 0');
                })
                ->badge($counts->dolgi)
                ->badgeColor('info'),

            'block' => Tab::make()->label('Заблокированные')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('is_locked',true);
                })
                ->badge($counts->block)
                ->badgeColor('danger'),

            'garbage' => Tab::make()->label('Корзина')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('is_active',false);
                })
                ->badge($counts->garbage)
                ->badgeColor('warning')
            ,    
        ];
    }

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
