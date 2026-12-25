<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Enums\EventType;
use App\Models\Client;
use App\Models\User;
use App\Models\Auto;
use App\Models\Server;
use App\Models\ClientEvent;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Select;
//use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Xint0\WialonPhp\Wialon;
use Xint0\WialonPhp\WialonException;
use App\Filament\Resources\AutoResource;
use App\Filament\Resources\Clients\ClientResource;
use Carbon\Carbon;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Fake;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->persistSearchInSession()
            ->columns([
                IconColumn::make('is_active')
                    ->label('#')
                    ->boolean(),

                TextColumn::make('name')
                    ->label('Название клиента')
                    ->color(fn($record): string => $record->is_locked ? 'danger' : 'black')
                    ->weight(FontWeight::Bold)
                    ->description(function($record){
                        if ($record->is_locked){
                            
                            return 'Учетная запись заблокирована '.Carbon::parse($record->block_date)->format('d-m-Y');
                        }
                    })
                    ->searchable()
                    ->sortable('ASC'),

                TextColumn::make('contact_phone')
                    ->searchable()
                    ->sortable()
                    ->label('Контактный телефон')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500)
                    ->toggleable(),    


                TextColumn::make('provider.name')
                    ->label('Поставщик услуг')
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('autos_count')
                    ->numeric()
                    ->label('Объекты')
                    ->badge()
                    ->counts(['autos' => fn (Builder $query) => $query,])
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('balance')
                    ->label('Баланс')
                    ->numeric()
                    ->weight(FontWeight::Bold)
                    ->description(fn($record):string =>'Кредит: '.-1*$record->credit_balance)
                    ->color(function($record) {
                        if ($record->balance >= 0){
                            return 'primary';
                        } else {
                            $diff = $record->balance - $record->credit_balance;
                            if ( $diff > 0 ){
                                return 'danger';
                            } else
                            {
                                return 'info';
                            }
                        }
                        
                         

                    })
                    ->sortable(), 
                    
            ])
            ->defaultSort('balance','asc')
            ->filters([
                //
                Filter::make('is_locked')
                    ->label('Без объектов')
                    ->query(function (Builder $query): Builder {
                        return $query
                        ->whereHas('autos', function (Builder $query) {
                            $query->where('is_active', true);
                        }, '=', 0);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('sendBalance')
                    ->label('Отправить баланс')
                    ->icon('heroicon-o-banknotes')
                    ->hidden(fn($record): bool => $record->telegram_chat_id == NULL)
                    ->action(function($record){
                        // Получаем экземпляр Nutgram
                        $bot = app(Nutgram::class);
                        $bot->setRunningMode(Fake::class);
                        // Отправляем сообщение клиенту по его telegram_id
                        $balance = number_format($record->balance, 2, '.', ' ');
                        $bot->sendMessage(
                            text: "💰 <b>Ваш текущий баланс:</b> {$balance} грн.",
                            chat_id: $record->telegram_chat_id,
                            parse_mode: ParseMode::HTML // или ParseMode::MARKDOWN_LEGACY
                        );
                    }),
                ])

                
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
               // BulkActionGroup::make([
               //     DeleteBulkAction::make(),
               // ]),
                CreateAction::make()->label('Добавить клиента'),
                            
                Action::make('SearchObjects')
                    ->label('Поиск объектов по коду клиента')
                    ->schema([
                        Select::make('client_id')
                            ->label('Выберите имя клиента')
                            ->options( function(){
                                    $client_list = Client::query()->pluck('name', 'id');            
                                    return $client_list;
                                })    
                            ->required()
                            ->searchable()
                    ])
                    ->action(function (array $data){
                    $query = Client::get()->where('id', $data['client_id']);
                    $selected_client = $query->first();
                    $username = $selected_client->username;
                    $server_id = $selected_client->server_id;
                    $query = Server::get()->where('id', $server_id);
                    $server = $query->first();
                    $baseUri = $server->url;
                    $token = $server->token;
                    $wialon = new Wialon($baseUri);
                            
                    try {
                        $wialon->login($token);
                        
                        //поиск ID пользователя
                        $svc = 'core/search_items';
                        $params = [
                            'spec' => [
                                'itemsType' => 'user',
                                'propName' => 'sys_name',
                                'propValueMask' => $username,
                                'sortType' => '',
                                'propType' => '',
                                'or_logic' => false,
                            ],
                            'force' => 1,
                            'flags' => 0x501,
                            'from' => 0,
                            'to' => 0,
                        ];
                        $objects = $wialon->unitByName($svc,$params);
                        if (count($objects['items']) <> 0)
                            {
                                $user_id = $objects['items'][0]['id'];
                                //выбираем все доступные объекты
                                $svc = 'user/get_items_access';
                                $params = [
                                    'userId' => $user_id,
                                    'directAccess' => false,
                                    'itemSuperclass' => 'avl_unit',
                                    'flags' => '0x2'
                                ];
                                $objects = $wialon->unitByName($svc,$params);
                                $object_list = array_keys($objects);
                                foreach ($object_list as $item){
                                    $params = [
                                        'spec' => [
                                            'itemsType' => 'avl_unit',
                                            'propName' => 'sys_id',
                                            'propValueMask' => $item,
                                            'sortType' => '',
                                            'propType' => '',
                                            'or_logic' => false,
                                        ],
                                        'force' => 1,
                                        'flags' => 0x501,
                                        'from' => 0,
                                        'to' => 0,
                                    ];
                                    $svc = 'core/search_items';
                                    $objects = $wialon->unitByName($svc,$params);
                                    $cur_auto_imei = $objects['items'][0]['uid'];
                                    //проверяем есть ли уже в базе такое авто
                                    $query = Auto::where('imei', $cur_auto_imei)
                                        ->where('server_id', $server_id)
                                        ->get();  
                                    $cur_auto = $query[0];
                                    $cur_auto['client_id'] = $data['client_id'];
                                    $cur_auto->save();    
                                }
                            }
                        
                        $wialon->logout();

                    } catch (WialonException $exception) {
                        // WialonException is thrown when request fails or service returns error response.
                    }
                }),  

            
                Action::make('handleCreditLimit')
                    ->label('Пересчитать кредитный лимит')
                    ->icon('heroicon-o-currency-dollar')
                    ->requiresConfirmation()
                    ->action(function (array $data){
                        $clients = Client::all();
                        foreach ($clients as $client){
                            $client->handleCreditLimit();
                        }
                    }),    
                Action::make('test')
                        ->label('Проверить задания')
                        ->action(function (array $data){
                            // Получаем экземпляр Nutgram
                            $bot = app(Nutgram::class);
                            $bot->setRunningMode(Fake::class);
                            $crm_chat_id = config('nutgram.crm_chat_id');
                            $bot->sendMessage(
                                text: "Новое сообщение <b>ффффф</b>",
                                chat_id: $crm_chat_id,
                                parse_mode: ParseMode::HTML // или ParseMode::MARKDOWN_LEGACY
                            );
     
                            $curEvent = ClientEvent::whereDate('reminder_date','<=',now())
                                ->where('status','in_progress')
                                ->where('event_type', EventType::CALL)
                                ->get();
                            foreach( $curEvent as $event ){
                                Notification::make()
                                    ->title('Напоминание о звонке')
                                    ->body("Незавершенное событие для клиента {$event->client->name}.")
                                    ->warning() // иконка статуса (success, warning, danger, info)
                                    ->actions([
                                        Action::make('viewClient')
                                        ->label('Проверить событие')
                                        ->button()
                                        ->url(ClientResource::getUrl('edit',['record' => $event->client_id]))
                                    ])
                                    ->sendToDatabase(User::all());
                                }
                           // dd($curEvent);
                            
                        })
            ]);
    }
}
