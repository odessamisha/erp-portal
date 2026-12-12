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
use Illuminate\Support\HtmlString;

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
                    ->formatStateUsing(fn($state): string => match($state){
                        'in_progress' => 'В процессе',
                        'completed' => 'Завершено',
                    })
                    
                    ->color(fn($state): string => match($state){
                        'in_progress' => 'info',
                        'completed' => 'success',
                    })

                    ->icon(fn($state): string => match($state){
                        'in_progress' => 'heroicon-s-arrow-path-rounded-square',
                        'completed' => 'heroicon-s-hand-thumb-up',
                    })

                    ->iconColor(fn($state): string => match($state){
                        'in_progress' => 'info',
                        'completed' => 'success',
                    })

                    ->sortable(),
                TextColumn::make('reminder_date')
                    ->label('Дата напоминания')
                    ->date('d-m-Y')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Дата создания')
                    ->date('d-m-Y H:i:s')
                    ->sortable(),
                
                TextColumn::make('closed_at')
                    ->label('Дата закрытия')
                    ->date('d-m-Y H:i:s')
                    ->sortable(),

                TextColumn::make('event_description')
                    ->label('Описание события')
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?HtmlString {
                        $state = $column->getState();

                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }
                        // Only render the tooltip if the column contents exceeds the length limit.
                        return new HtmlString($state);
                    })
                    //->wrap()
                    ->html()
                    ->sortable(),
            ])
            ->defaultSort('created_at','desc')
            ->recordActions([

                EditAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Добавить новое событие')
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
                    ->saved()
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
                    ->disabled()
                    ->saved()
                    ,
                
                RichEditor::make('event_description')
                    ->label('Описание события')
                    ->disabled(fn (Get $get) => $get('status') === 'completed')
                    ->saved()
                    ->required()
                    ->columnSpanFull(),    
            ]);
    }
}
