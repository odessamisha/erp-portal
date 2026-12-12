<?php

namespace App\Observers;

use App\Enums\EventType;
use App\Models\Client;
use App\Models\ClientEvent;
use App\Models\Server;
use Xint0\WialonPhp\Wialon;
use Xint0\WialonPhp\WialonException;
use App\Models\ClientMessage;

class ClientObserver
{
    

    /**
     * Handle the Client "created" event.
     */
    public function created(Client $client): void
    {
        //
    }

    /**
     * Handle the Client "updated" event.
     */
    public function updated(Client $client): void
    {
        //Блокировка пользователя
        if ($client->wasChanged('is_locked') && $client->getOriginal('is_locked') == 0){
            $this->blockUser($client, true);
            
            $full_message = 'Ваш аккаунт був заблокован. Заборгованність по абонплаті - '.abs($client->balance).'грн.';
            $this->sendMessage($client,$full_message); 
            $event = new ClientEvent();
            $event->client_id = $client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = 'Учетная запись заблокирована';
            $event->save();
        }

        //Разблокировка пользователя
        if ($client->wasChanged('is_locked') && $client->getOriginal('is_locked') == 1){
            $this->blockUser($client, false);
            $full_message = 'Ваш аккаунт розблокован';
            $this->sendMessage($client,$full_message); 
            $event = new ClientEvent();
            $event->client_id = $client->id;
            $event->event_type = EventType::BILLING;
            $event->status = 'completed';
            $event->closed_at = now();
            $event->event_description = 'Учетная запись разблокирована';
            $event->save();
        }

        //погашение задолженности
        if ($client->wasChanged('balance') && $client->getOriginal('is_locked') == 1 && $client->balance >= 0 && !$client->wasChanged('is_locked')){
            $client->update(['is_locked' => 0]);
        }
    }

    /**
     * Handle the Client "deleted" event.
     */
    public function deleted(Client $client): void
    {
        //
    }

    /**
     * Handle the Client "restored" event.
     */
    public function restored(Client $client): void
    {
        //
    }

    /**
     * Handle the Client "force deleted" event.
     */
    public function forceDeleted(Client $client): void
    {
        //
    }
    //$block=true - block
    //$block=false - unblock
    protected function blockUser(Client $client, bool $block): void
    {
        $username = $client->username;
        //if (!isset($username)) return; 
        $server_id = $client->server_id;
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
               // dd($user_id);
                //отправляем команду на блокировку
                $svc = 'user/update_user_flags';
                if ($block) 
                    {
                        $params = [
                            'userId' => $user_id,
                            'flagsMask' => '0x01',
                            'flags' => '0x01'
                        ];
                    }
                else 
                    {
                        $params = [
                            'userId' => $user_id,
                            'flagsMask' => '0x01',
                            'flags' => '0x00'
                        ];
                    }    
                
                $result = $wialon->unitByName($svc,$params);
                
            }            
            $wialon->logout();

        } catch (WialonException $exception) {
        // WialonException is thrown when request fails or service returns error response.
        }
    }

    protected function sendMessage(Client $client, string $message): void
    {
        if ($message == '')
        {
            return;
        }
        $clientMessage = new ClientMessage();
        $clientMessage->client_id = $client->id;
        $clientMessage->message_id = str()->random();
        $clientMessage->message = $message ? $message : 'No message';
        $clientMessage->status = 'prepared';
        $clientMessage->type = 'outgoing_message';
        if ($client->exchange->name == 'Viber' || $client->exchange->name == 'Telegram'|| $client->exchange->name == 'Whatsapp')
        {
            $clientMessage->messenger = $client->exchange->name;
        }
        else 
        {
            $clientMessage->messenger ='Other';
        }
        $clientMessage->save();
          
    }
}
