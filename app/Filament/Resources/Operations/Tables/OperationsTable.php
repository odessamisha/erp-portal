<?php

namespace App\Filament\Resources\Operations\Tables;

use App\Models\Auto;

use App\Models\ClientMessage;
use App\Models\Operation;
use App\Models\Client;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Tables\Enums\RecordActionsPosition;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\Layout\Split;

use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\HtmlString;

use function PHPUnit\Framework\assertNotTrue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

//use Illuminate\Pagination\CursorPaginator;
use Filament\Tables\Filters\Filter;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Filament\Tables\Filters\SelectFilter;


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
                    
                    
                TextColumn::make('operation_flow')
                    ->label('Операция')
                    ->badge()
                    ->sortable(),
                TextColumn::make('operation_period')
                    ->label('Период')
                    ->state(fn ($record) => "{$record->period_month} {$record->period_year}")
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
                    //->html()
                    ->limit(50)
                    ->searchable()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }
                        return $state; // показує повний текст у тултіпі, якщо він обрізаний
                    })    ,

                    
                TextColumn::make('operation_ts')
                    ->label('Дата операции')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable()
                    ,
            ])
            ->filters([
                //
                DateRangeFilter::make('operation_ts')
                    ->label('Дата операции'),  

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
            ],)             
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
                        $payroll_operations = Operation::query()
                            ->where('operation_type_id',1)
                            ->whereNull('note')
                            ->get();
                        foreach($payroll_operations as $payroll)
                            {
                                if($payroll->client->client_type == 'business')
                                    {
                                       $payroll_id = $payroll->id;
                                        $payroll_types = DB::table('operation_autos')
                                            ->select(DB::raw('count(*) as price_count, price'))
                                            ->where('operation_id',$payroll_id)
                                            ->groupBy('price')
                                            ->get();
                                        $note ='';    
                                        foreach($payroll_types as $item){
                                            $price = $item->price;
                                            $price_count = $item->price_count;
                                            $note = $note . "Тариф {$price}грн. -- {$price_count}шт.\n";
                                        }    
                                        $payroll->note = $note;
                                        $payroll->save();
                                    }  
                            }    
                          
                    })    
            ]);
    }
}
