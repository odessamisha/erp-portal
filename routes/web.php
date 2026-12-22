<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;


// Редирект с корневой страницы
Route::get('/', function (Request $request) {
    // 1. Если перешли по ссылке вида site.ru/?token=xyz
    if ($request->filled('token')) {
        return redirect()->route('client.portal', ['client' => $request->query('token')]);
    }

    // 2. Если клиент уже заходил ранее и токен сохранен в сессии
    if ($token = session('client_token')) {
        return redirect()->route('client.portal', ['client' => $token]);
    }

    // 3. Иначе отправляем на страницу ввода токена
    return redirect()->route('client.portal.entry');
});

// Страница входа по токену (если зашли без прямой ссылки)
Route::get('/portal', [ClientPortalController::class, 'entry'])->name('client.portal.entry');

Route::post('/portal', [ClientPortalController::class, 'authenticate'])->name('client.portal.auth');

// Личный кабинет по токену (с защитой от перебора: максимум 30 запросов в минуту)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/portal/{client:access_token}', [ClientPortalController::class, 'show'])
        ->name('client.portal');

    Route::post('/portal/{client:access_token}/pay', [ClientPortalController::class, 'pay'])
        ->name('client.portal.pay');
});

Route::post('/webhook/incoming_messages', [\App\Http\Controllers\WebhookController::class, 'incomingMessages']);
Route::post('/webhook/status_message', [\App\Http\Controllers\WebhookController::class, 'statusMessage']);

/*
Route::get('/test-session', function () {
    $clients = \App\Models\Client::all();
    foreach ($clients as $client) {
        $client->access_token = Str::random(20);
        $client->save();
    }
    return 'ready';
});

*/
