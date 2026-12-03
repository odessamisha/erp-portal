<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientMessage extends Model
{
    //
    protected $fillable = ['client_id','messenger','message_id','message','status','type','error_message','delivered_at'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    
    public function manualSend(): void
    {
        $this->status = 'delivered';
        $this->error_message = 'Отправлено вручную';
        $this->delivered_at = now();
        $this->save();

    }
    

    public function send(): void
    {
        // Логика для повторной отпраки сообщения
        // Например, вы можете вызвать сервис для отправки сообщения через выбранный мессенджер
        // После успешной отправки обновите статус и другие поля при необходимости
        $client = $this->client;
        $start_text ="
=============
-Armatel GPS-  
=============\n\n";
        //отправка сообщения только для клиентов с exchange_id = 1 (Viber)
        if ($client->exchange_id == 1) {
            $messenger = new \App\Services\EchatMessanger();
            $message_id = $this->message_id ?? str()->random();
            $message_text = $start_text.$this->message ?? 'No message';
            $message_number = $client->contact_phone ?? '+380674730054'; // Замените на реальный номер клиента
            
            $result = $messenger->messages_send([
                "message" => [
                    "id" => $message_id,
                    "text" => $message_text,
                ],
                "contact" => [
                    "number" => $message_number
                ]  
            ]);
            
            $response = json_decode($result, true);
            if (isset($response['status']) && $response['status'] === 'Success') {
                $this->status = 'sending';
                $this->save();
            }
            else {
                $this->status = 'error';
                $this->error_message = $response['message'] ?? 'Unknown error';
                $this->save();
            }
            
        }
        
    }
}
