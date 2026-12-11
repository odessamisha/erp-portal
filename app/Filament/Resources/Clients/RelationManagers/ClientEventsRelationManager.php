<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Enums\EventType;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Columns\TextColumn;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;

class ClientEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'client_events';
    protected static ?string $recordTitleAttribute = 'event_type';
    protected static ?string $title = 'События клиента';
    
    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('События клиента')
            ->badge($ownerRecord->client_events()->count())
            ->badgeColor('info')
            ->badgeTooltip('Кол-во обытий клиента')
            ->icon('heroicon-m-calendar-days');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event_type')
                    ->label('Тип события')
                    
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    
                    ->sortable(),
                TextColumn::make('reminder_date')
                    ->label('Дата напоминания')
                    ->date()
                    ->sortable(),
                TextColumn::make('closed_at')
                    ->label('Дата закрытия')
                    ->dateTime('d-m-Y')
                    ->sortable(),
                TextColumn::make('event_description')
                    ->label('Описание события')
                    ->limit(50)
                    ->wrap()
                    ->sortable(),
            ])
            ->recordActions([

                EditAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->modalHeading('Добавить новое событие клиента')   
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('event_type')
                    ->label('Тип события')
                    ->options(EventType::class)
                    ->columnSpan(2)
                    ->disabled(fn (Get $get) => $get('status') === 'completed')
                    ->required(),

                Select::make('status')
                    ->label('Статус')
                    ->options([
                        'in_progress' => 'В процессе',
                        'completed' => 'Завершено',
                    ])
                    ->live()
                    ->disabled(fn (Get $get) => $get('status') === 'completed')
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                            if ($state == 'completed') {
                                $set('closed_at',now());
                            }
                    })
                    ->columnSpan(1)
                    ->required(), 

                DateTimePicker::make('created_at')
                    ->label('Время создания')
                    ->format('d.m.Y H:i:s')
                    ->disabled()
                    ->default(now()),
                
                DatePicker::make('reminder_date')
                    ->label('Дата напоминания')
                    ->disabled(fn (Get $get) => $get('status') === 'completed'),
                
                DateTimePicker::make('closed_at')
                    ->label('Дата закрытия')
                    ->disabled(),
                
                RichEditor::make('event_description')
                    ->label('Описание события')
                    ->disabled(fn (Get $get) => $get('status') === 'completed')
                    ->required()
                    ->columnSpanFull(),    
            ]);
    }
}
