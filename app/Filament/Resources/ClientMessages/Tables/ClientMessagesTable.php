<?php

namespace App\Filament\Resources\ClientMessages\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ActionGroup;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\QueryBuilder;
use Filament\QueryBuilder\Constraints\SelectConstraint;



class ClientMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->persistFiltersInSession()
            ->columns([
                TextColumn::make('client.name')
                    ->label('Название Клиента')
                    ->limit(50)
                    ->numeric()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Время создания')
                    ->sortable()
                    ->dateTime('d.m.Y H:i:s'),

                TextColumn::make('message')
                    ->label('Сообщение')
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }
                        return $state; // показує повний текст у тултіпі, якщо він обрізаний
                    })
                    ->searchable(),
                    
                TextColumn::make('status')
                    ->label('Статус')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->toggleable()
                    ->colors([
                        'primary' => 'sending',
                        'success' => 'delivered',
                        'danger' => 'error',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'sending' => 'Отправка',
                        'prepared' => 'Подготовлено',
                        'delivered' => 'Доставлено',
                        'read' => 'Прочитано',
                        'error' => 'Ошибка',
                        }),

                TextColumn::make('error_message')
                    ->label('Сообщение о доставке')
                    ->wrap()
                    ->limit(50)
                    ->sortable()
                    ->toggleable()
                    ->searchable(),
        

                    
                TextColumn::make('messenger')
                    ->label('Мессенджер')
                    ->sortable()
                    ->searchable(),
                    
                 TextColumn::make('type')
                    ->label('Направление')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'incoming_message' => 'Входящее',
                        'outgoing_message' => 'Исходящее',
                        })
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),    
                
                TextColumn::make('delivered_at')
                    ->label('Время отправки')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable()
                    ->searchable(),
            ])
            ->defaultSort('created_at', direction: 'desc')
            ->filters([
                
                DateRangeFilter::make('created_at')
                    ->label('Дата сообщения'),
                
                SelectFilter::make('status')
                    ->label('Состояние сообщения')
                    ->options([
                        'error' => 'Ошибка',
                        'prepared' => 'Подготовлено',
                        'sending' => 'В очереди на отправку',
                        'delivered' =>'Доставлено',
                    ])
                    ,
                SelectFilter::make('messenger')
                    ->label('Мессенджер')
                    ->options([
                        'Viber' => 'Viber',
                        'Telegram' => 'Telegram',
                        'Whatsapp' => 'Whatsapp',
                        'Other' => 'Без мессенджера'
                    ]),   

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
            ->recordActions([
                //ViewAction::make(),

                ActionGroup::make([
                    Action::make('resend')
                        ->label('Отправить повторно')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->action(function ($record) {
                            // Логика для повторной отправки сообщения
                            $record->send();
                        })
                        ->requiresConfirmation()
                        ->color('success'),

                    Action::make('manualSend')
                        ->label('Отправить вручную')
                        ->icon('heroicon-m-envelope')
                        ->action(function ($record) {
                            $record->manualSend();
                        })
                        ->requiresConfirmation()
                        ->color('success'),

                    ViewAction::make(),
                ])
            ],position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                   // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
