<?php

namespace App\Filament\Resources\Operations\Tables;

//use App\Models\Auto;

use App\Enums\MonthName;
use App\Filament\Resources\Clients\ClientResource;
use App\Models\Operation;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Enums\FiltersLayout;

use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\HtmlString;

use Filament\Forms\Components\Select;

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
                    ->wrap()
                    ->url(function ($record){
                        if (isset($record->client_id)) {
                        return ClientResource::getUrl('edit',['record' => $record->client_id]);    
                        }
                        
                    })
                    ->openUrlInNewTab()
                    ->description(function ($record){
                        if (isset($record->client_id)) {
                            return $record->client->client_type;
                        }
                    })
                    ->sortable()
                    ->searchable(),

                SelectColumn::make('status')
                    ->label('Статус операции')
                    ->options(function ($record){
                        if (isset($record->client_id)) {
                            return array('pending' => 'В процессе', 'approved' => 'Подтверждена');
                        } else {
                            return array('pending' => 'В процессе');
                        }    
                }),

                TextColumn::make('operation_type.description')
                    ->label('Операция')
                    ->badge()
                    ->description(function ($record){
                        if (isset($record->client_id)) {
                            if ($record->client->client_type == 'business') {
                                return $record->bas_status;
                            }
                        }    
                    })    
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
            ],layout: FiltersLayout::AboveContentCollapsible)             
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
                ],
               
            //position: RecordActionsPosition::BeforeCells
            )
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Удалить из БД'),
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
                        }),
                    BulkAction::make('changePeriod')
                        ->label('Изменить период операций')
                        ->icon('heroicon-o-calendar-days')
                        ->schema([
                            Select::make('period_month')
                                ->label('Выберите месяц начисления')
                                ->options(MonthName::class)
                                ->default(date('M'))
                                ->required(),

                            Select::make('period_year')
                                ->label('Выберите год начисления')
                                ->options(
                                    array_combine(
                                        range(date('Y'), date('Y') + 10),
                                        range(date('Y'), date('Y') + 10)
                                    )
                                )
                                ->default(date('Y'))
                                ->required(),
                        ])    
                        ->action(function ($records, array $data) {
                            foreach($records as $record){    
                                $record->period_month = $data['period_month'];
                                $record->period_year = $data['period_year'];;
                                $record->save();
                            }
                        })
                    
                ]),
 
            ]);
    }
}
