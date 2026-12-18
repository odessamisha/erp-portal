<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OneCInvoiceController;
use App\Http\Middleware\VerifyOneCToken;


Route::middleware(VerifyOneCToken::class)
    ->prefix('1c')
    ->group(function(){
        Route::get('/invoices', [OneCInvoiceController::class, 'index']);
        Route::post('/invoices/ack',[OneCInvoiceController::class, 'acknowledge']);
    });
