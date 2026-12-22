<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class ClientPortalController extends Controller
{
    // Форма ввода токена (/portal)
    public function entry()
    {
        return view('client.entry');
        //return 'sss';
    }


        // Проверка введенного вручную токена
    public function authenticate(Request $request)
    {
        $request->validate([
            'token' => 'required|string|exists:clients,access_token',
        ], [
            'token.exists' => 'Клиент с таким токеном не найден.',
        ]);

        return redirect()->route('client.portal', ['client' => $request->token]);
    }
    
    // Главная страница кабинета (/portal/{token})
    public function show(Client $client)
    {
        // 1. Сохраняем в сессию и принудительно записываем её
        session()->put('client_token', $client->access_token);
        session()->save();

        
        return view('client.portal', compact('client'));
    }
}