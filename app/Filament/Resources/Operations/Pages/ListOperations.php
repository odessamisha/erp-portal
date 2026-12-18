<?php

namespace App\Filament\Resources\Operations\Pages;

use App\Enums\MonthName;
use App\Filament\Resources\Operations\OperationResource;

use App\Models\Client;
use App\Models\Operation;
use App\Models\OperationAuto;
use App\Models\OperationItem;
use App\Models\Provider;
use App\Models\PayLoad;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\DatePicker;
use Carbon\Carbon;


use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Sashalenz\Privat24BusinessApi\Privat24BusinessApi;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ListOperations extends ListRecords
{
    protected static string $resource = OperationResource::class;

    public function getTabs(): array
    {
        $counts = Operation::query()
            ->selectRaw('COUNT(CASE WHEN active = '.'1'.' THEN 1 END) AS is_active')
            ->selectRaw('COUNT(CASE WHEN active = '.'0'.' THEN 1 END) AS is_deleted')
            ->selectRaw('COUNT(CASE WHEN client_id IS NOT NULL AND operation_type_id = 1 AND active = '.'1'.' THEN 1 END) AS payroll')
            ->selectRaw('COUNT(CASE WHEN client_id IS NOT NULL AND operation_flow = '.'"payroll"'.' AND operation_type_id <> 1 AND active = '.'1'.' THEN 1 END) AS sale')
            ->selectRaw('COUNT(CASE WHEN operation_flow = '.'"incoming"'.' AND operation_type_id = 2 AND active = '.'1'.' THEN 1 END) AS incoming_bank')
            ->selectRaw('COUNT(CASE WHEN client_id IS NOT NULL AND operation_flow = '.'"incoming"'.' AND operation_type_id <> 2 AND active = '.'1'.' THEN 1 END) AS incoming_other')
            ->selectRaw('COUNT(CASE WHEN operation_flow = '.'"incoming"'.'AND status = '.'"pending"'.' AND active = '.'1'.' THEN 1 END) AS pending')
            ->selectRaw('COUNT(CASE WHEN client_id IS NOT NULL THEN 1 END) AS with_client')
            ->first();  

        return [
            'dont_approved' => Tab::make()->label('Кандидаты')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('status','pending')
                        ->where('operation_flow','incoming')
                        ->where('active',true);
                })
                ->icon('heroicon-m-magnifying-glass')
                ->badge($counts->pending)
                ->badgeColor('danger'),

            'payroll' => Tab::make()->label('Начисл. абонплаты')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('operation_type_id',1)->where('active',true);
                })
                ->icon('heroicon-m-circle-stack')
                ->badge($counts->payroll)
                ->badgeColor('info'),
            
            'incoming_bank' => Tab::make()->label('Банк')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('operation_flow','incoming')->where('operation_type_id',2)->where('active',true);
                })
                ->icon('heroicon-m-building-library')
                ->badge($counts->incoming_bank)
                ->badgeColor('info'),

            'incoming_other' => Tab::make()->label('Др. поступления')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('operation_flow','incoming')->where('operation_type_id','<>',2)->where('active',true);
                })
                ->icon('heroicon-m-banknotes')
                ->badge($counts->incoming_other)
                ->badgeColor('info'),

            
            'sales' => Tab::make()->label('Продажи/Услуги')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('operation_flow','payroll')->where('operation_type_id','<>',1)->where('active',true);
                })
                ->icon('heroicon-m-bug-ant')
                ->badge($counts->sale)
                ->badgeColor('info'),
            
                
            'garbage' => Tab::make()->label('Корзина')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('active',false)->where('operation_flow','incoming');
                })
                ->icon('heroicon-m-trash')
                ->badge($counts->is_deleted)
                ->badgeColor('info')
                ,        
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Создать операцию вручную')
                ->icon('heroicon-m-plus-circle')
                ->color('info'),
            Action::make('PayrollProcess')
                ->label('Запустить начисление абонплаты')
                ->icon('heroicon-m-calculator')
                ->color('warning')
                ->schema([
                    Section::make()
                        ->columns(2)
                        ->label('Параметры начисления')
                        ->schema([
                            Select::make('client_type')
                                ->label('Выберите тип клиентов')
                                ->columnSpan(2)
                                
                                ->options([
                                    'private' => 'Физические лица',
                                    'business' => 'Юридические лица',
                                ])
                                ->default('private'),  

                            Select::make('payroll_type')
                                ->label('Выберите тип начисления')
                                ->columnSpan(2)
                                ->options([
                                    'prepay' => 'Предоплата (Начало месяца)',
                                    'postpay' => 'Постоплата (Конец месяца)'
                                ])
                                ->default('prepay')
                                ->live(),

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
                ])    
                ->action(function (array $data) {
                    $cur_payroll_type = $data['payroll_type'];
                    $client_type = $data['client_type'];
                    
                    $opr_month = $data['period_month'];
                    $opr_year = $data['period_year'];
                    //исключаем клиентов созданных после месяца начисления
                    $limit_date = date('Y-m-t',strtotime("$opr_year $opr_month->value"));
                    
                    //отбираем всех активных клиентов
                    $clients = Client::query()
                        ->where('is_active', true)
                        ->where('payroll_type',$cur_payroll_type)
                        ->where('client_type', $client_type)
                        ->where('created_at','<=', $limit_date)
                        ->get();
                
                    foreach ($clients as $client) {
                        //код_клиента
                        $client_id = $client->id;
                        //тип начисления
                        $client_payroll_type = $client->payroll_type;
                        
                        //проверяем есть ли уже в базе такое начисление
                        $query = Operation::where('operation_flow', 'payroll')
                            ->where('period_year',$data['period_year'])
                            ->where('period_month',$data['period_month'])
                            ->where('client_id', $client_id)
                            ->where('operation_type_id', 1)
                            ->get();
                        //если начисления не было, создаем его
                        if (count($query) == 0) {
                            //общая сумма операции
                            $total = 0;
                            
                            //отбираем все авто клиента
                            $autos = $client->autos;
                            //если у клиента есть авто, то создаем начсиление operation_type_id => 1
                            if (count($autos) <> 0) {
                                $record = array(
                                'client_id' => $client_id,
                                'user_id' => Auth::user()->id,
                                'operation_flow' => 'payroll',
                                'operation_type_id' => 1,
                                'operation_code' => str()->random(),
                                'operation_ts' => now(),
                                'period_month' => $data['period_month'],
                                'period_year' => $data['period_year'],
                                'status' => 'approved',
                                'provider_id' => $client->provider_id,
                                'bas_status' => '',
                                );
                                //если это юр.лицо добавляем флаг выгрузки в 1С
                                if($client_type == 'business'){
                                    $record['bas_status'] = 'ready_for_1c';
                                }    
                                //создаем операцию
                                $cur_operation = Operation::create($record);

                                //Проходимся по всем авто клиента
                                
                                foreach ($autos as $auto) {
                                    switch ($auto->status) {
                                        case 'active': 
                                            $cur_price = $auto->tarif->price;
                                            $cur_price_description = $auto->tarif->name;
                                            $cur_price_sku = $auto->tarif->sku ?? 'service_ukraine';
                                            $cur_price_bas_name = $auto->tarif->bas_name ?? '';  
                                            break;
                                        case 'sleep': 
                                            /* проверка дату заморозки.
                                            */
                                            $sleep_month = date('M', strtotime($auto->sleep_date));
                                            $sleep_year = date('Y', strtotime($auto->sleep_date));
                                            //если заморозка была в текущем месяце и тип начисления postpay
                                            //, то начисляем по полной
                                            if ($cur_payroll_type == 'postpay' && $sleep_month == $data['period_month'] && $sleep_year == $data['period_year']) {
                                                $cur_price = $auto->tarif->price;
                                                $cur_price_description = $auto->tarif->name; 
                                                $cur_price_sku = $auto->tarif->sku ?? 'service_ukraine';
                                                $cur_price_bas_name = $auto->tarif->bas_name ?? '';   
                                            } else {
                                                $cur_price = $auto->sleep_tarif->price;
                                                $cur_price_description = $auto->sleep_tarif->name;
                                                $cur_price_sku = $auto->sleep_tarif->sku ?? 'sleep';
                                                $cur_price_bas_name = $auto->sleep_tarif->bas_name ?? '';
                                            }
                                            break;    
                                        case 'deleted':
                                            $cur_price = $auto->tarif->price;
                                            $cur_price_description = $auto->tarif->name;
                                            $cur_price_sku = $auto->tarif->sku ?? 'service_ukraine';
                                            $cur_price_bas_name = $auto->tarif->bas_name ?? '';
                                            break;    
                                    }

                                    $total += $cur_price;
                                    
                                    $obj = array(
                                        'operation_id' => $cur_operation->id,
                                        'auto_id' => $auto->id,
                                        'auto_name' => $auto->name,
                                        'price' => $cur_price,
                                        'price_desc' => $cur_price_description ?? 'none',
                                        'sku' => $cur_price_sku,
                                        'bas_name' => $cur_price_bas_name
                                    );
                                    //добавляем инфо о авто в операцию
                                    OperationAuto::create($obj);

                                    /* проверка даты отключения.
                                        После отключения авто становится свободным
                                    */
                                    //проверяем поле delete_date     
                                    if ($auto->delete_date !== null) {
                                        $delete_month = date('M', strtotime($auto->delete_date));
                                        $delete_year = date('Y', strtotime($auto->delete_date));

                                        if ($delete_month == $data['period_month'] && $delete_year == $data['period_year']) {
                                            $auto['client_id'] = null;
                                            $auto['sleep_date'] = null;
                                            $auto['status'] = 'deleted';
                                            $auto->save();
                                        }   
                                    }                    
                                }    

                                $cur_operation->total = -1*$total;
                                
                                $payroll_types = DB::table('operation_autos')
                                        ->select(DB::raw('count(*) as price_count, sku, bas_name, price, price_desc'))
                                        ->where('operation_id',$cur_operation->id)
                                        ->groupBy(['sku','bas_name','price','price_desc'])
                                        ->get();
                                $note ='';    
                                foreach($payroll_types as $item){
                                    $price = $item->price;
                                    $price_desc = $item->price_desc;
                                    $price_count = $item->price_count;
                                    $note = $note . "Тариф {$price_desc}грн. -- {$price_count}шт.\n";
                                    
                                    $operation_item = array(
                                        'operation_id' => $cur_operation->id,
                                        'sku' => $item->sku,
                                        'name' => $item->bas_name." за {$opr_month->getUkrLabel()} {$opr_year}р.",
                                        'is_service' => true,
                                        'qty' => $price_count,
                                        'price' => $price,
                                        'vat_rate' => 20
                                    );
                                    //добавляем данные для счета
                                    OperationItem::create($operation_item);
                                    
                                }    
                                $cur_operation->note = $note;
                                $cur_operation->save();
                                // $client->balance -= $total;
                                $client->save();   
                            }
                        }
                    }        
            }),
            Action::make('IncomingProcess')
                ->label('Импорт платежей')
                ->icon('heroicon-m-calculator')
                ->schema([
                    Section::make()
                        ->columns(2)
                        ->schema([
                            DatePicker::make('start_date')
                                ->label('Начальная дата')
                                ->inlineLabel()
                                ->native(false)
                                ->time(false)
                                ->maxDate(now()->subDays(1))
                                ->default(now()->startOfMonth()->format('d-m-Y'))
                                ->displayFormat('d-m-Y')
                                ->placeholder(now()->startOfMonth()->format('d-m-Y'))
                                ->closeOnDateSelection()
                            ,
                            DatePicker::make('end_date') 
                                ->label('Конечная дата')
                                ->inlineLabel()
                                ->native(false)
                                ->time(false)
                                ->displayFormat('d-m-Y')
                                ->maxDate(now())
                                ->default(now()->format('d-m-Y'))
                                ->placeholder(now()->format('d-m-Y'))
                                ->closeOnDateSelection()
                                ,
                            Select::make('provider_id')
                                ->label('Поставщик услуг')
                                ->options(Provider::query()->pluck('name','id'))
                                ->default(1)
                                ->columnSpan(2)
                                ->required(),
                        ])
                ])
                ->action(function (array $data) {
                        $provider = Provider::find($data['provider_id']);

                        $token = $provider->token;
                        $acc = $provider->iban;
                        $followId = '';
                        $startDate = Carbon::parse($data['start_date']);
                        $endDate = Carbon::parse($data['end_date']);
                        
                        $exist_next_page = true;
                        
                        while ($exist_next_page) {
                            $response = Privat24BusinessApi::statements()
                                ->token($token)
                                ->transactions(
                                    startDate: $startDate,
                                    endDate: $endDate,
                                    acc: $acc,
                                    limit: 10,
                                    followId: $followId
                            );
                        
                            //проверяем есть ли след. страница
                            $exist_next_page = $response->exist_next_page;
                            if ($exist_next_page){
                                //передаем сслыку на след. страницу
                                $followId = $response->next_page_id;
                            }                
                            //#1 перебираем все транзакции из банка
                            //dd($response->transactions);
                            if (count($response->transactions) > 0){
                                foreach ($response->transactions as $tx) {
                                    //dd($tx);
                                    //проверяем тип операции
                                    if ($tx->TRANTYPE == 'C'){
                                        //проверяем есть ли такая операция в базе
                                        $query = Operation::where('operation_ref', $tx->REF)
                                            ->whereDate('operation_ts',$tx->DATE_TIME_DAT_OD_TIM_P)
                                            ->get();
                                        if (count($query) == 0){
                                            $record = array(
                                                'client_id' => null,
                                                'user_id' => Auth::user()->id,
                                                'operation_flow' => 'incoming',
                                                'operation_type_id' => 2,
                                                'operation_code' => $tx->NUM_DOC,
                                                'operation_ref' => $tx->REF,
                                                'operation_ts' => $tx->DATE_TIME_DAT_OD_TIM_P->toDateTimeString(),
                                                'period_month' => date('M'),
                                                'period_year' => date('Y'),
                                                'total' => $tx->SUM,
                                                'transaction_total' => $tx->SUM,
                                                'status' => 'pending',
                                                'active' => true,
                                                'provider_id' => $data['provider_id'],
                                                'note' => $tx->AUT_CNTR_NAM.' => ('.$provider->name.') '.$tx->OSND
                                            );
                                            //ищем контрагента
                                            $client = Client::where('bank_account', $tx->AUT_CNTR_CRF)->get(['id','name']);
                                            //dd($tx);
                                            if(count($client) <> 0){
                                                $record['client_id'] = $client[0]['id'];
                                            }
                                            //сохраняем операцию в базе
                                            $cur_operation = Operation::create($record);

                                            //добавляем запись в протокол
                                            $payload = PayLoad::firstOrNew([
                                                'provider_id' => $data['provider_id'],
                                                'load_date' => $tx->DATE_TIME_DAT_OD_TIM_P->format('Y-m-d'),
                                            ]);
                                            $payload->qty += 1;
                                            $payload->suma += $tx->SUM;
                                            $payload->name = "Импорт платежей за {$tx->DATE_TIME_DAT_OD_TIM_P->format('d-m-Y')}";
                                            $payload->save();                                           
                                        }
                                        
                                    }
                                    
                                }
                            }
                            //#1
                        }
                            
                            
            }),       
        ];
    }
}
