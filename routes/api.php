<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OneCInvoiceController;
//use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Middleware\VerifyOneCToken;
use SergiX44\Nutgram\Nutgram;


Route::middleware(VerifyOneCToken::class)
    ->prefix('1c')
    ->group(function(){
        Route::get('/invoices', [OneCInvoiceController::class, 'index']);
        Route::post('/invoices/ack',[OneCInvoiceController::class, 'acknowledge']);
    });

Route::post('/telegram/webhook', function(Nutgram $bot){
    $bot->run();
})->name('telegram.webhook');    
