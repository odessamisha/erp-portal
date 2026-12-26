<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Database\Eloquent\Builder;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Основная информация')
                        ->columns(3)
                        ->schema([
                            Section::make()
                                ->columnSpan(2)
                                ->columns(3)
                                ->schema([
                                    TextInput::make('name')
                                        ->columnSpan(2)
                                        ->label('Название клиента')
                                        ->maxLength(255)
                                        ->unique(Client::class, 'name', ignoreRecord: true)
                                        ->required(),

                                    Select::make('client_type')
                                        ->default('business')
                                        ->label('Тип клиента')
                                        ->options(['private' => 'Физ. лицо', 'business' => 'Юр. лицо'])
                                        ->required()
                                        ->live()
                                        ,
                                    Select::make('payroll_type')
                                        ->label('Тип начисления')
                                        
                                        ->options(function(Get $get){
                                            if ($get('client_type') === 'private') {
                                                return array('prepay' => 'Предоплата (PREPAY)');
                                            } else {
                                                return array('prepay' => 'Предоплата (PREPAY)','postpay' => 'По факту (POSTPAY)');
                                            }
                                        })     
                                        
                                        ->required()
                                        ,
                                    Select::make('provider_id')
                                        ->columnSpan(2)
                                        ->default(1)
                                        ->label('Поставщик услуг')
                                        ->relationship(
                                            name: 'provider',
                                            titleAttribute: 'name',
                                            modifyQueryUsing: function (Builder $query, Get $get) {
                                                if ($get('client_type') === 'private') {
                                                    return $query->whereLike('name','%без договор%');
                                                }elseif ($get('client_type') === 'business'){
                                                    return $query->whereLike('name','%по договору%');
                                                }
                                            }

                                        )
                                        ->required(),

                                    Fieldset::make()
                                        ->columns(3)
                                        ->schema([
                                            TextInput::make('bank_account')
                                                ->label('Код ОКПО:')
                                                ->placeholder('Введите Код ОКПO клиента')
                                                ->required(fn (Get $get): bool => $get('client_type') == 'business'),    

                                            TextInput::make('contract_number')
                                                ->label('Номер договора'),
                                            
                                            DatePicker::make('contract_date')
                                                ->label('Дата договора')
                                                ->default(now()),
                                        ])
                                        ->hidden(fn (Get $get): bool => $get('client_type') == 'private')
                                        ->columnSpan(3),
                                    
                                    Select::make('manager_id')
                                        ->default(1)
                                        ->columnSpan(2)
                                        ->label('Менеджер')
                                        ->relationship('manager', 'name')
                                        ->required(),

                                    Select::make('city_id')
                                        ->columnSpan(1)
                                        ->label('Город')
                                        ->default(1)
                                        ->searchable()
                                        ->relationship('city', 'name')
                                        ->createOptionForm([
                                            TextInput::make('name')
                                                ->label('Введите название города')
                                                ->required(),    
                                        ])
                                        ->required(),
                                ]),
                            Section::make()
                                ->schema([
                                    TextInput::make('balance')
                                        ->label('Текущий баланс')
                                        ->default(0)
                                        ->prefix('UAH')
                                        ->disabled(function(string $operation, $record){
                                            
                                            if ($operation === 'edit' and !auth()->user()->can('delete', $record)){
                                                return true;
                                            }
                                        })
                                        ->saved()
                                        ,
                                        
                                    ToggleButtons::make('is_locked')
                                        ->label('Статус блокировки')
                                        ->boolean()
                                        ->inline()
                                        ->live()
                                        ->default(false)
                                        ->options([
                                            true => 'Заблокирован',
                                            false => 'Активный'
                                        ])
                                        ->colors([
                                            true => 'danger',
                                            false => 'primary'
                                        ])
                                        ->icons([
                                            true => Heroicon::OutlinedBoltSlash,
                                            false => Heroicon::OutlinedBolt,
                                            
                                        ])
                                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                            if ($state == true){
                                               $set('block_date',now());
                                            } else {
                                               $set('block_date',null);
                                            }
                                        })
                                        ,
                                    DatePicker::make('block_date')
                                        ->label('Дата блокировки')
                                        ->format('d-m-Y')    
                                        ->disabled()
                                        ->saved()
                                    ,    
                                    ToggleButtons::make('is_active')
                                        ->label('Статус активности')
                                        ->boolean()
                                        ->inline()
                                        ->default(true)
                                        ->options([
                                            true => 'Включен',
                                            false => 'Отключен'
                                        ])
                                        ->colors([
                                            false => 'danger',
                                            true => 'primary'
                                        ])
                                        ->icons([
                                            false => Heroicon::OutlinedBoltSlash,
                                            true => Heroicon::OutlinedBolt,
                                            
                                        ])
                                        ,

                                    TextInput::make('user_id')    
                                        ->default(Auth::user()->id)
                                        ->hidden(fn (string $operation): bool => $operation === 'edit'),
                                ]),

                            Section::make()
                                ->columnSpan(3)
                                ->schema([
                                    TextInput::make('search_phrases')
                                        ->label('Поисковые фразы')
                                        ->placeholder('Введите поисковые фразы через запятую')
                                        ->helperText('Используется для поиска клиента по ключевым словам. Например: "ключевое слово1, ключевое слово2, ключевое слово3"')
                                        ->columnSpan(3),
                                    RichEditor::make('other')
                                        ->label('Дополнительная информация')
                                        ->columnSpan(3)
                                ])
                        ]),
                    Tab::make('Контакты')
                        ->columns(2)
                        ->schema([
                            Section::make()
                                ->schema([

                                    TextInput::make('address')
                                        ->hidden(fn (Get $get): bool => $get('client_type') == 'private')
                                        ->label('Юридический адрес:'),

                                    TextInput::make('delivery_address')
                                        ->label('Почтовый адрес (Укр Почта/Новая Почта):'),
                                    
                                    Select::make('exchange_id')
                                        ->label('Тип документооборота:')
                                        ->relationship('exchange', 'name')
                                        ->required()
                                        ->default(4),
                                       

                                    TextInput::make('contact_name')
                                        ->label('Контактное лицо:')
                                        ->placeholder('Введите имя контактного лица'),

                                    TextInput::make('contact_phone')
                                        ->label('Контактный номер телефона:')
                                        ->tel()
                                        ->regex('/^\+380\d{9}$/')
                                        ->validationMessages([
                                        'regex' => 'Номер должен начинаться на +380',
                                        ])
                                        ->default('+380')
                                        ->trim()
                                ]),
                            Section::make()
                                ->hidden(fn (Get $get): bool => $get('client_type') == 'private')
                                ->schema([
                                    TextInput::make('buhgalter_name')
                                        ->label('Имя бухгалтера:'),
                                    TextInput::make('buhgalter_phone')
                                        ->label('Номер телефона бухгалтера:')
                                        ->tel()
                                        ->regex('/^\+380\d{9}$/')
                                        ->validationMessages([
                                        'regex' => 'Номер должен начинаться на +380',
                                        ])
                                        ->default('+380')
                                        ->trim(),
                                    TextInput::make('buhgalter_email')
                                        ->label('Email бухгалтера:')
                                        ->placeholder('user1@example.com, user2@example.com'),
                                        
                                    TextInput::make('bank_account')
                                        ->label('Код ОКПО:')
                                        ->placeholder('Введите Код ОКПO клиента')
                                        ->required(fn (Get $get): bool => $get('client_type') == 'business'),

                                    DatePicker::make('call_date')
                                        ->label('Дата последнего звонка:')
                                        ->placeholder('Введите дату последнего звонка'),    
                                     
                                ]), 
                            Section::make()
                                ->hidden(fn (Get $get): bool => $get('client_type') == 'private')
                                ->columnSpan(2)
                                ->schema([
                                        
                                    RichEditor::make('contact_additional_info')
                                        ->label('Дополнительная контактная информация')
                                        ->columnSpanFull()   
                                ])

                        ]),
                    Tab::make('Документооборот')
                        ->columns(3)
                        ->schema([
                            Select::make('exchange_id')
                                ->label('Тип документооборота')
                                ->relationship('exchange', 'name')
                                ->default(1),
                            TextInput::make('exchange_data')
                                ->label('Данные для обмена'),

                            TextInput::make('access_token')
                            ->label('Токен доступа:'),

                            TextEntry::make('tg_link')
                            ->label('Ссылка для регистрации в ТГ:')
                            ->default(function ($record, $operation) {
                                if ($operation == 'edit') {
                                    return "https://t.me/armatel_erp_bot/?start=register={$record->access_token}";
                                }
                            })
                            ->copyable()
                            
                             
                        ]),
                    Tab::make('Система мониторинга')
                    ->columns(2)
                    ->schema([
                        TextInput::make('username')
                            ->label('Имя пользователя (Логин):')
                            ->placeholder('username')
                            ->trim(),

                        Select::make('server_id')
                            ->label('Адрес сервера:')
                            ->default(1)
                            ->required()
                            ->relationship('server', 'name'),
                        
                    ])
                ])

            ]);
    }
}
