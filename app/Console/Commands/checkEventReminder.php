<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\ClientEvent;
use App\Enums\EventType;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use App\Filament\Resources\Clients\ClientResource;
use App\Models\User;

#[Signature('app:check-event-reminder')]
#[Description('Check events reminder')]
class checkEventReminder extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        $curEvent = ClientEvent::whereDate('reminder_date','<=',now())
            ->where('status','in_progress')
            ->where('event_type', EventType::CALL)
            ->get();

        if (count($curEvent) == 0){
            $this->info('No events');
            return;
        }    
        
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

    }
}
