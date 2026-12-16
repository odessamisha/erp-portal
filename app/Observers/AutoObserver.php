<?php

namespace App\Observers;

use App\Enums\EventType;
use App\Models\Auto;
use App\Models\Client;
use App\Models\Tarif;
use App\Models\Operation;
use App\Models\OperationAuto;
use App\Models\ClientEvent;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;


class AutoObserver
{
    /**
     * Handle the Auto "created" event.
     */
    public function created(Auto $auto): void
    {
        //
        $cur_day = date('d');
        //dd($cur_day);
        if ($auto->client_id <> NULL) {
            $event = new ClientEvent();
                $event->client_id = $auto->client->id;
                $event->event_type = EventType::BILLING;
                $event->status = 'completed';
                $event->closed_at = now();
                $event->event_description = "Создано новое авто - {$auto->name}";
                $event->save();
        }
    }

    /**
     * Handle the Auto "updated" event.
     */
    public function updated(Auto $auto): void
    {
        
        //замена imei
        if($auto->wasChanged('imei') and $auto->client_id <> NULL){
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::TECHNICAL;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Для авто {$auto->name} был изменен imei: {$auto->getOriginal('imei')} => {$auto->imei}";
            $event->save();
          //  return;
        }

        //замена сим-карты
        if(($auto->wasChanged('sim_serial_number') or $auto->wasChanged('sim_number')) and !$auto->wasChanged('status') and $auto->client_id <> NULL){
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::TECHNICAL;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Для авто {$auto->name} была заменена сим-карта: {$auto->getOriginal('sim_number')} (серийник:{$auto->getOriginal('sim_serial_number')}) => {$auto->sim_number} (серийник:{$auto->sim_serial_number})";
            $event->save();
            //return;
        }


        $prevStatus = $auto->getOriginal('status');
        $newStatus = $auto->status;
        $payroll_type = $auto->client->payroll_type ?? 'none';
        
        
        $cur_day = date('d');
        $cur_month = date('M');
        $cur_year = date('Y');

        $client_id = $auto->client_id;
        if ($cur_day < 15 and $payroll_type <> 'prepay'){
            //dd($cur_year);


        }
        //замена тарифа
        
        if ($auto->wasChanged('tarif_id') and $payroll_type == 'prepay' and $newStatus == 'active'){
            $oldTarifId = $auto->getOriginal('tarif_id');
            
            $oldTarif = Tarif::query()->where('id',$oldTarifId)->get()[0]->price ?? 0;
            $oldTarif_name = Tarif::query()->where('id',$oldTarifId)->get()[0]->name ?? '';

            $newTarif = $auto->tarif->price ?? 0;
            $newTarif_name = $auto->tarif->name ?? '';
            $diffTarif = $newTarif - $oldTarif;
            
            if ($diffTarif>0 and $this->checkCurrentOperation($auto->client)){
                $this->adjustOperation($auto,$diffTarif); 
            }

            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Для авто {$auto->name} замена тарифа {$oldTarif_name} => {$newTarif_name}";
            $event->save();

        }

        if ($prevStatus == 'deleted' and $newStatus == 'active'){
            return;
        }

        //назначение авто клиенту - запись события
        if ($auto->wasChanged('client_id') and $auto->getOriginal('client_id') == NULL and $prevStatus == 'active'){
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} было добавлено";
            $event->save();
        }    
        
        //назначение авто клиенту - доначисление абонплаты
        if ($auto->wasChanged('client_id') and $auto->getOriginal('client_id') == NULL and $payroll_type == 'prepay' and $prevStatus == 'active' and $this->checkCurrentOperation($auto->client) ){
            $this->adjustOperation($auto,$auto->tarif->price);    
        }


        //восстановление из корзины - доначисление
        if ($auto->wasChanged('client_id') and $payroll_type == 'prepay' and $prevStatus == 'deleted'){
            if ($this->checkCurrentOperation($auto->client)){
                $this->adjustOperation($auto,$auto->tarif->price); 
            }
            $auto->update(['status' => 'active']);
        }

        //восстановление из корзины - запись события
        if ($auto->wasChanged('client_id') and $prevStatus == 'deleted' and $auto->client_id <> NULL){
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} восстановлено из корзины";
            $event->save();
            return;
        }

        //заморозка авто- запись события
        if ($newStatus == 'sleep' and $prevStatus == 'active'){
            
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} поставлено на хранение";
            $event->save(); 
        }

        //выход из заморозки - запись события
        if ($newStatus == 'active' and $prevStatus == 'sleep'){
            
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} снято с хранения";
            $event->save(); 
        }
        
        //выход из заморозки - доначисление абонплаты
        if ($newStatus == 'active' and $prevStatus == 'sleep' and $payroll_type == 'prepay' and $this->checkCurrentOperation($auto->client)){
            $diff = $auto->tarif->price - $auto->sleep_tarif->price;
            $this->adjustOperation($auto,$diff);  
        }

       //удаление объекта для POSTPAY
        if ($newStatus == 'deleted' and $payroll_type == 'postpay' and !$auto->wasChanged('client_id')){
            
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} было отмечено на удаление";
            $event->save();
            return;
        }
       
        //удаление объекта для PREPAY 
        if ($newStatus == 'deleted' and $payroll_type == 'prepay' and !$auto->wasChanged('client_id')){
            $auto->update([
                'client_id' => NULL,
                'sim_number' => NULL,
                'wln_id' => NULL
            ]);
            return;
        }

        //удаление объекта - создание события 
        if ($newStatus == 'deleted' and $auto->wasChanged('client_id')){
            $event = new ClientEvent();
            $event->client_id = $auto->getOriginal('client_id');;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Авто {$auto->name} было перемещено в корзину";
            $event->save();
            return;
        }
    }
    protected function checkCurrentOperation (Client $client): bool {
        
        $client_id = $client->id;
        $cur_month = date('M');
        $cur_year = date('Y');
        $operation = Operation::query()
            ->where('client_id', $client_id)
            ->where('operation_flow', 'payroll')
            ->where('period_month', $cur_month)
            ->where('period_year', $cur_year)
            ->where('operation_type_id', 1)
            ->get();
        if (count($operation) > 0){
            return true;
        } else {
            return false;
        }    
    }

    protected function adjustOperation (Auto $auto, int $sum): void {
        
        $client_id = $auto->client_id;
        $cur_day = date('d');
        $cur_month = date('M');
        $cur_year = date('Y');

        $operation = Operation::firstOrNew([
            'client_id' => $client_id,
            'operation_flow' => 'payroll',
            'period_month' => $cur_month,
            'period_year' => $cur_year,
            'operation_type_id' => 1,
            'status' => 'approved'

        ]);
        $operation->operation_code = $operation->operation_code ?? str()->random();
        $operation->operation_ts = $operation->operation_ts ?? now();
        
        $operation->total = $operation->total - $sum;


        $opr_id = $operation->id;
        $operationAuto = OperationAuto::firstOrNew([
                'operation_id' => $opr_id,
                'auto_id' => $auto->id
            ]);
        $operationAuto->auto_name = $auto->name;    
        $operationAuto->price = $auto->tarif->price;
        $operationAuto->price_desc = $auto->tarif->name;
        $operationAuto->save();    

        $payroll_types = DB::table('operation_autos')
                ->select(DB::raw('count(*) as price_count, price_desc'))
                ->where('operation_id',$opr_id)
                ->groupBy('price_desc')
                ->get();
        $note ='';    
        foreach($payroll_types as $item){
            $price = $item->price_desc;
            $price_count = $item->price_count;
            $note = $note . "Тариф {$price}грн. -- {$price_count}шт.\n";
        }    
        $operation->note = $note;
        $operation->save();


    }
    /**
     * Handle the Auto "deleted" event.
     */
    public function deleted(Auto $auto): void
    {
        if($auto->client_id <> NULL){
            $event = new ClientEvent();
            $event->client_id = $auto->client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = "Удалено авто {$auto->name} из БД";
            $event->save();
        }
        
    }

    /**
     * Handle the Auto "restored" event.
     */
    public function restored(Auto $auto): void
    {
        //
    }

    /**
     * Handle the Auto "force deleted" event.
     */
    public function forceDeleted(Auto $auto): void
    {
        //
    }
}
