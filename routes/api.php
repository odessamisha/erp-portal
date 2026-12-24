<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OneCInvoiceController;
//use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Middleware\VerifyOneCToken;
use SergiX44\Nutgram\Configuration;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Fake;
use SergiX44\Nutgram\RunningMode\Webhook;

Route::middleware(VerifyOneCToken::class)
    ->prefix('1c')
    ->group(function(){
        Route::get('/invoices', [OneCInvoiceController::class, 'index']);
        Route::post('/invoices/ack',[OneCInvoiceController::class, 'acknowledge']);
    });

Route::post('/telegram/webhook', function(Nutgram $bot){
    // Создаем инстанс с токеном из конфига (включая ваши настройки HTTP 1.1)
   // $config = Configuration::fromArray(config('nutgram.config', []));
   // $bot = new Nutgram(config('nutgram.token'), $config);

    $bot->setRunningMode(Webhook::class);
    $bot->run();
})->name('telegram.webhook');    
