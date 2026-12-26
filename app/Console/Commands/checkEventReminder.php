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
use Throwable;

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
        $curEvents = ClientEvent::with('client')
            ->whereDate('reminder_date','<=',today())
            ->whereNull('reminded_at')
            ->where('status','in_progress')
            ->where('event_type', EventType::CALL)
            ->get();

        if (count($curEvents) == 0){
            $this->info('No events');
            return;
        }    

        foreach( $curEvents as $event ){
            try{

                // 1. Находим всех пользователей с нужной ролью (или массивом ролей)
                // Или для нескольких ролей: User::role(['admin', 'manager'])->get();
                $recipients = User::role('Buhgalters')->get(); 

                // 2. Отправляем в колокольчик Filament v5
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
                ->sendToDatabase($recipients);
                
                // 3. Фиксируем время отправки
                $event->update([
                    'reminded_at' => now(),
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->info("Обработано напоминаний: {$curEvents->count()}");

    }
}
