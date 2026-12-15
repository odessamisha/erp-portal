<?php

namespace App\Filament\Resources\Operations\Tables;

//use App\Models\Auto;

//use App\Models\ClientMessage;
use App\Models\Operation;
//use App\Models\Client;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\Action;


use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\HtmlString;

class OperationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->persistFiltersInSession()
            ->persistColumnSearchesInSession()
            ->columns([
                TextColumn::make('client.name')
                    ->label('Название клиента')
                    ->url(function ($record){
                        if (isset($record->client_id)) {
                            return route('filament.admin.resources.clients.edit',['record' => $record->client_id]);
                        }
                        
                    })
                    ->openUrlInNewTab()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('client.client_type')
                    ->label('Тип клиента')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                    
                    
                TextColumn::make('operation_type.description')
                    ->label('Операция')
                    ->badge()
                    ->sortable(),
                TextColumn::make('operation_period')
                    ->label('Период')
                    ->state(fn ($record) => "{$record->period_month?->getLabel()} {$record->period_year}")
                    ->searchable(['period_month', 'period_year']),

                TextColumn::make('operation_autos_count')
                    ->numeric()
                    ->label('Кол-во машин')
                    ->counts(['operation_autos' => fn (Builder $query) => $query,])
                    ->toggleable(isToggledHiddenByDefault: true),
                        

                TextColumn::make('total')
                    ->label('Сумма операции')
                    ->money('UAH')
                    ->summarize(Sum::make())
                    ->sortable()
                    ->searchable(),

                TextColumn::make('provider.name')
                    ->label('Получатель платежа')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),    

                TextColumn::make('note')
                    ->label('Содержание')
                    ->wrap()
                    ->limit(10)
                    ->lineClamp(3)
                    ->formatStateUsing(fn (string $state): HtmlString => new HtmlString($state))
                    ->tooltip(function (TextColumn $column): ?HtmlString {
                        $state = $column->getState();
                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }
                        return new HtmlString($state); // показує повний текст у тултіпі, якщо він обрізаний
                    })    
                    ->searchable(),

                    
                TextColumn::make('operation_ts')
                    ->label('Дата операции')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable()
                    ,
            ])
            ->filters([
                //
                DateRangeFilter::make('operation_ts')
                    ->label('Дата операции')
                    ->placeholder('Выберите диапазон дат'),

                SelectFilter::make('provider_id')
                    ->label('Получатель платежа')
                    ->relationship('provider', 'name')
                    ->multiple()
                    ->placeholder('Выберите получателя платежа'),    
                
                SelectFilter::make('client.client_type')
                    ->label('Тип клиента')
                    ->options([
                        'private' => 'Физическое лицо',
                        'business' => 'Юридическое лицо',
                    ])
                    ->modifyQueryUsing(function (Builder $query, array $data) {
                        if (isset($data['value']) and $data['value'] !== '') {
                            $query->whereHas('client', function (Builder $query) use ($data) {
                                $query->where('client_type', $data['value']);
                            });
                        } else {
                            return $query;
                        }

                        
                }),
            ])             
            ->selectable()
            ->defaultSort('operation_ts','desc')
            ->recordActions([
                
                EditAction::make()
                    ->iconButton()
                    ->hidden(fn (Operation $record) : bool => $record->operation_flow === 'payroll' || $record->active == false),        
                
                Action::make('toGarbage1')
                        ->label('Перенести в корзину')
                        ->iconButton()
                        ->color('primary')
                        ->icon('heroicon-o-inbox-arrow-down')
                        ->hidden(fn (Operation $record) : bool => $record->active == false || $record->client_id <> NULL)
                        ->requiresConfirmation()
                        ->action(function ($record){
                                $record->active = false;
                                $record->save();
                }),
                
                Action::make('fromGarbage')
                        ->label('Перенести из корзины')
                        ->iconButton()
                        ->color('primary')
                        ->icon('heroicon-o-document-arrow-up')
                        ->hidden(fn (Operation $record) : bool => $record->active == true)        
                        ->requiresConfirmation()
                        ->action(function ($record){
                                $record->active = true;
                                $record->save();
                })
                ,
                /*
                DeleteAction::make()
                    ->label('Удалить из БД')
                    ->iconButton()
                    ->hidden(fn (Operation $record) : bool => $record->operation_flow === 'payroll' || $record->active == false)        
            */        
                ],
               
            //position: RecordActionsPosition::BeforeCells
            )
            ->toolbarActions([
                BulkActionGroup::make([
                    //DeleteBulkAction::make(),
                    BulkAction::make('toGarbage')
                        ->label('Перенести в корзину')
                        ->color('primary')
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation()
                        ->action(function ($records){
                            foreach($records as $record){    
                                $record->active = false;
                                $record->save();
                            }
                        })
                    
                ]),

                Action::make('AddClient')
                    ->label('Добавить клиента')
                    ->url('/admin/clients/create'),

                Action::make('TestAction')
                    ->label('Тест сервиса')
                    ->action(function () {

                    $query = Operation::with(['client','operation_items'])
                       ->where('bas_status','ready_for_1c');
                
                    $query->whereHas('provider',function (Builder $query) {
                        $query->where('iban', 'UA383052990000026003044922252');
                    });

                    $operations = $query->get();
                    dd($operations);

                    $data = $operations->map(function (Operation $operation) {
                        return [
                            'crm_id'  => (string) $operation->id,
                            'date'    => $operation->created_at->format('Y-m-d\TH:i:s'),
                            'comment' => $operation->operation_code ?? '',
                            'client'  => [
                                'name'      => $operation->client->name,
                                'edrpou'    => $operation->client->bank_account ?? '',
                            ],
                            'items' => $operation->operation_items->map(function ($item) {
                                return [
                                    'sku'              => $item->sku ?? '',
                                    'name'             => $item->name,
                                    'is_service'       => (bool) $item->is_service,
                                    'qty'              => (float) $item->qty,
                                    'price'            => (float) $item->price,
                                    'vat_rate'         => (int) ($item->vat_rate ?? 20),
                                ];
                            })->values(),
                        ];
                    })->values();
                    dd($data);    
                          
                    })    
            ]);
    }
}
