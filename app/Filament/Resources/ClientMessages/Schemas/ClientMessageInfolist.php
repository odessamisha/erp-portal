<?php

namespace App\Filament\Resources\ClientMessages\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(5)
            ->components([
                //Section::make([])
                TextEntry::make('client.name')
                    ->label('Название клиента')
                    ->numeric(),
                
                TextEntry::make('status')
                ->label('Статус')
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
                        })    
                ->badge(),

                TextEntry::make('created_at')
                    ->label('Время создания')
                    ->dateTime()
                    ->placeholder('-'),

                TextEntry::make('delivered_at')
                    ->label('Время отправки')
                    ->dateTime()
                    ->placeholder('-'),    

                TextEntry::make('error_message')
                    ->label('Ответ сервера сообщения')
                     ->placeholder('-'),
                
            
                TextEntry::make('message')
                    ->label('Сообщение')
                    ->columnSpan(5),
            
                
            ]);
    }
}
