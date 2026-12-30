<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Models\Client;
use App\Models\Tarif;
use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Actions\ActionGroup;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Filament\Actions\BulkAction;

use Filament\Schemas\Components\Actions;
use Illuminate\Support\Facades\Storage;
use Filament\Forms\Components\FileUpload;

class AutosRelationManager extends RelationManager
{
    protected static string $relationship = 'autos';
    protected static ?string $title ='';
   // protected static ?string $modelLabel = 'name';
    


    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Список авто')
            ->badge($ownerRecord->autos()->count())
            ->badgeColor('info')
            ->badgeTooltip('Кол-во объектов клиента')
            ->icon('heroicon-m-truck');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([

                TextInput::make('name')
                    ->label('Имя объекта')
                    ->required(),

                TextInput::make('imei')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                      'unique' => 'Такой imei уже есть'
                    ])
                    ->label('Имей'),

                Select::make('tracker_supplier_id')
                    ->label('Модель трекера')
                    ->required()
                    ->relationship('tracker_supplier', 'name')
                    ->preload()
                    ->searchable()
                    ->createOptionForm([
                        TextInput::make('name')
                        ->label('Модель трекера')
                        ->required(),
                        TextInput::make('description')
                        ->label('Полное название')
                        ->required(),
                    ])
                    ->default(1),
            
                    TextInput::make('sim_number')
                    ->label('Сим-карта (Номер)')
                    ->unique(ignoreRecord: true)
                    ->tel()
                    ->regex('/^\+?[3,8]\d{9}\d+$/')
                    ->validationMessages([
                      'regex' => 'Номер должен начинаться на +38 или +88',
                      'unique' => 'Такой номер уже есть'
                    ])
                    ->required(),

                TextInput::make('sim_serial_number')
                    ->label('Сим-карта (Серийник)')
                    ->regex('/^\d{11}\d+$/')
                    ->validationMessages([
                      'regex' => 'Серийный номер должен содержать только цифры (мин. - 12 цифр)',
                      'unique' => 'Такой номер уже есть'
                    ])
                    ->live(onBlur: true)
                    ->afterStateUpdated(function(?string $state, Set $set ){
                        if(filled($state)){
                            $cleaned = Str::remove(' ',$state);
                            $set('sim_serial_number', $cleaned);
                        }
                    })
                    ->required(),    

                
                Select::make('server_id')
                    ->label('Сервер по умолчанию')
                    ->required()
                    ->relationship('server', 'name'),
                    
                Select::make('tarif_id')
                    //->columnSpan(2)
                    ->default(1)
                    ->label('Тариф рабочий')
                     ->relationship(
                        name:'tarif',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query) => $query->where('tarif_type','base'),
                        )
                    ->preload()
                    ->searchable()
                    ->createOptionForm([
                        TextInput::make('name')
                        ->label('Название тарифа')
                        ->required(),
                        Select::make('tarif_type')
                        ->label('Тип тарифа')
                        ->options(['base' => 'Основной', 'sleep' => 'Для заморозки'])
                        ->required(),
                        TextInput::make('sku')
                        ->label('Артикул')
                        ->required(),
                        TextInput::make('bas_name')
                        ->label('Наменклатура для 1С')
                        ->required(),
                        TextInput::make('price')
                        ->label('Ставка')
                        ->required(),
                    ])
                    ->required(),

                Select::make('sleep_tarif_id')
                    //->columnSpan(2)
                    ->default(1)
                    ->label('Тариф для заморозки')
                     ->relationship(
                        name:'tarif',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query) => $query->where('tarif_type','sleep'),
                        )
                    ->preload()
                    ->searchable()
                    ->default(3)
                    ->required(),
     
                Select::make('installer_id')
                    ->label('Установщик')
                    ->required()
                    ->relationship('installer', 'name'),

                DatePicker::make('installation_date')
                    ->label('Дата установки')
                    ->default(now())
                    ->required(),    

                DatePicker::make('sleep_date')
                    ->label('Дата заморозки'),
                    
                DatePicker::make('delete_date')
                    ->label('Дата удаления'),
   
                ToggleButtons::make('status')
                    ->label('Статус объекта')
                    ->required()
                    ->default('active')
                    ->columnSpan(3)
                    ->inline()
                    ->options([
                        'active' => 'Активный',
                        'sleep' => 'Хранение',
                        'deleted' => 'Удален',
                    ])
                    ->colors([
                        'active' => 'primary',
                        'sleep' => 'warning',
                        'deleted' => 'danger',
                    ])
                    ->icons([
                        'active' => Heroicon::OutlinedCheckCircle,
                        'sleep' => Heroicon::OutlinedClock,
                        'deleted' => Heroicon::OutlinedTrash,
                    ])
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                            if ($state == 'active'){
                                $set('sleep_date',NULL);
                                $set('delete_date',NULL);
                            }
                            if ($state == 'sleep'){
                                $set('sleep_date',now());
                                $set('delete_date',NULL);
                            }

                            if ($state == 'deleted'){
                                $set('sleep_date',NULL);
                                $set('delete_date',now());
                            }

                    }),
                Textarea::make('notes')
                    ->label('Комментарии')
                    ->columnSpan(3),    

                FileUpload::make('attachment')
                    ->label('WialonConfig')
                    ->disk('local') // Диск из config/filesystems.php
                    ->directory(fn ($record): string => 'wialon_config/' . $record->imei)
                    ->preserveFilenames()
                    ->visibility('private')
                    ->columnSpanFull(),

                
                Actions::make([
                        Action::make('download')
                            ->label('Скачать файл')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('success')
                            // Кнопка появится только если запись уже сохранена в БД и файл есть на диске
                            ->visible(fn (?Model $record): bool => filled($record?->attachment) && Storage::disk('local')->exists($record->attachment))
                            ->action(fn (Model $record) => Storage::disk('local')->download($record->attachment)),
                ])        

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->description(function($record){
                        switch ($record->status){
                            case 'active': 
                                return 'Дата установки '.Carbon::parse($record->installation_date)->format('d-m-Y');
                                break;

                            case 'sleep': 
                                return 'Дата заморозки '.Carbon::parse($record->sleep_date)->format('d-m-Y');
                                break;

                            case 'deleted': 
                                return 'Дата удаления '.Carbon::parse($record->delete_date)->format('d-m-Y');
                                break;        
                        }
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('tarif.name')
                    ->label('Тариф(рабочий)')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),        
                
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'sleep' => 'warning',
                        'deleted' => 'danger',
                        })
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            'active' => 'Активный',
                            'sleep' => 'Хранение',
                            'deleted' => 'На удаление',
                        })
                        ->sortable()
                        ->searchable(),

                TextColumn::make('installation_date')
                    ->label('Дата установки')
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('sleep_date')
                    ->label('Дата заморозки')
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
        
                TextColumn::make('imei')
                    ->label('Имей')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500)
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('sim_number')
                    ->label('Сим-карта')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),    
                
                TextColumn::make('trackersupplier.name')
                    ->label('Трекер')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('server.name')
                    ->label('Сервер')
                    ->sortable()
                    ->searchable(),
                
                
                TextColumn::make('last_sync')
                    ->label('Дата Синхронизации')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),    
            
                TextColumn::make('sleep_tarif.name')
                    ->label('Тариф(заморозка)')
                    ->toggleable(isToggledHiddenByDefault: true),
                    
            
                              
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                      ->modalHeading('Редактировать запись'),
                    //DetachAction::make(),
                    Action::make('toGarbage')
                        ->label('Перенести в корзину')
                        ->icon('heroicon-o-trash'),
                    
                    
                    DeleteAction::make()
                        ->label('Удалить из БД')    
                ])
            ], position: RecordActionsPosition::BeforeColumns)
            
            ->headerActions([
                 
            ])

            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeClient')
                        ->label('Поменять клиента')
                        ->schema([
                            Select::make('client_id')
                                ->label('Выберите клиента')
                                ->required()
                                ->options(Client::query()->pluck('name', 'id'))
                                ->searchable(),
                        ])
                        ->action(function ($records, $data){
                            
                            foreach($records as $record){    
                                $record->client_id = $data['client_id'];
                                $record->save();
                            }
                        }),

                    BulkAction::make('changeTarif')
                        ->label('Поменять тарифы')
                        ->icon('heroicon-m-arrow-right-end-on-rectangle')
                        ->requiresConfirmation()
                        ->schema([
                            Select::make('tarif_id')
                                ->label('Выберите основной тариф')
                                ->required()
                                ->default(1)
                                ->options( fn() => Tarif::query()->where('tarif_type','base')->pluck('name', 'id')),

                            Select::make('sleep_tarif_id')
                                ->label('Выберите тариф для хранения')
                                ->required()
                                ->default(3)
                                ->options( fn() => Tarif::query()->where('tarif_type','sleep')->pluck('name', 'id')),
                        ])
                        ->action(function ($records, $data){
                            
                            foreach($records as $record){    
                                $record->tarif_id = $data['tarif_id'];
                                $record->sleep_tarif_id = $data['sleep_tarif_id'];
                                $record->save();
                            }
                        })
                ]),
                CreateAction::make()
                    ->label('Создать новое авто'),
                
                AssociateAction::make('assoc1')
                    ->label('Перенести авто от другого клиента')
                    ->color('primary')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->whereNotNull('client_id')->where('status','<>','deleted')),
                    
                AssociateAction::make('assoc2')
                    ->label('Перенести авто из корзины')
                    ->color('primary')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->where('status','deleted')),    
            ]);
    }
}
