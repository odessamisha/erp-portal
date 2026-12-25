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
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();
    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт Telegram не привʼязан до жодного нашого клієнта. Відправте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }

})->description('Початкова сторінка');


$bot->onCommand('start {param}', function (Nutgram $bot, string $param) {
    $items = explode('=', $param);

    if ($items[0] === "register") {
        $client = Client::where('access_token', $items[1])->first();

        if (! $client) {
            $bot->sendMessage("Користувача з токеном «{$items[1]}» не знайдено.");
            return;
        }

        $client->update([
            'telegram_chat_id' => $bot->chatId(),
        ]);

        $bot->sendMessage("✅ Аккаунт {$client->name} успішно привʼязан!");

    }else{
        $bot->sendMessage("Вы перешли по метке: {$param}");
    }
});

$bot->onCommand('balance', function (Nutgram $bot) {
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();

    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт не привʼязан до Telegram. Відправте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }

    $balance = number_format($client->balance, 2, '.', ' ');

    $bot->sendMessage(
        text: "💰 <b>Ваш поточний баланс:</b> {$balance} грн.",
        parse_mode: ParseMode::HTML
    );
})->description('Перевірка балансу');

// 1. Быстрый вариант: /register alexey
$bot->onCommand('register {user_token}', function (Nutgram $bot, string $user_token) {
    $client = Client::where('access_token', $user_token)->first();

    if (! $client) {
        $bot->sendMessage("Користувача з токеном «{$user_token}» не знайдено.");
        return;
    }

    $client->update([
        'telegram_chat_id' => $bot->chatId(),
    ]);

    $bot->sendMessage("✅ Аккаунт {$client->name} успішно привʼязан!");
});

// 2. Пошаговый вариант: просто /register
$bot->onCommand('register', RegisterConversation::class)->description('Реєстрація токену');

// 3. Проверка операций
$bot->onCommand('operations', function (Nutgram $bot) {
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();

    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт не привʼязан до Telegram. Відправте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }

    $balance = number_format($client->balance, 2, '.', ' ');

    $bot->sendMessage(
        text: "💰 <b>Ваші поточні операції:</b>",
        parse_mode: ParseMode::HTML
    );
})->description('Остані операції');

// Обработка любого текстового сообщения

$bot->fallback(function (Nutgram $bot) {
    
    $client = Client::where('telegram_chat_id', $bot->chatId())->first();

    if (! $client) {
        $bot->sendMessage(
            text: 'Ваш аккаунт не привʼязан до Telegram. Відправте команду /register <ВАШ ТОКЕН>'
        );
        return;
    }
    $text = $bot->message()?->text;
    if ($text) {
        $crm_chat_id = config('nutgram.crm_chat_id');
        $bot->sendMessage("Ваше повідомлення передано в службу підтримки користувачів");
        //$bot->sendMessage(
        //    text: "Новое сообщение от {$client->name}:<br>{$text}",
        //    chat_id: '-1006078191330',
        //    parse_mode: ParseMode::HTML // или ParseMode::MARKDOWN_LEGACY
        //);

    }
});

