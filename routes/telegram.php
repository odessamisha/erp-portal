<?php
/** @var SergiX44\Nutgram\Nutgram $bot */

use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use App\Models\Client;
use App\Telegram\Conversations\RegisterConversation;

/*
|--------------------------------------------------------------------------
| Nutgram Handlers
|--------------------------------------------------------------------------
|
| Here is where you can register telegram handlers for Nutgram. These
| handlers are loaded by the NutgramServiceProvider. Enjoy!
|
*/

$bot->onCommand('start', function (Nutgram $bot) {
    $bot->sendMessage('Вас вітає TelegramBot системи обслуговування клієнтів Armatel GPS');
})->description('Стартовая страница');

$bot->onCommand('balance', function (Nutgram $bot) {
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();

    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт Telegram не привязан. Отправьте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }

    $balance = number_format($client->balance, 2, '.', ' ');

    $bot->sendMessage(
        text: "💰 <b>Ваш текущий баланс:</b> {$balance} грн.",
        parse_mode: ParseMode::HTML
    );
})->description('Проверка баланса');

// 1. Быстрый вариант: /register alexey
$bot->onCommand('register {user_token}', function (Nutgram $bot, string $user_token) {
    $client = Client::where('access_token', $user_token)->first();

    if (! $client) {
        $bot->sendMessage("Пользователь с токеном «{$user_token}» не найден.");
        return;
    }

    $client->update([
        'telegram_chat_id' => $bot->chatId(),
    ]);

    $bot->sendMessage("✅ Аккаунт {$client->name} успешно привязан!");
});

// 2. Пошаговый вариант: просто /register
$bot->onCommand('register', RegisterConversation::class)->description('Регистрация');

// 3. Проверка операций
$bot->onCommand('operations', function (Nutgram $bot) {
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();

    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт Telegram не привязан. Отправьте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }

    $balance = number_format($client->balance, 2, '.', ' ');

    $bot->sendMessage(
        text: "💰 <b>Ваш текущие операции:</b>",
        parse_mode: ParseMode::HTML
    );
})->description('Последние операции');
