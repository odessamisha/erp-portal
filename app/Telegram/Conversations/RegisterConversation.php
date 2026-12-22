<?php

namespace App\Telegram\Conversations;

use SergiX44\Nutgram\Conversations\Conversation;
use SergiX44\Nutgram\Nutgram;
use App\Models\Client;

class RegisterConversation extends Conversation
{
    // Первый шаг: спрашиваем username
    public function start(Nutgram $bot): void
    {
        $bot->sendMessage('Введите ваш username (или отправьте /cancel для отмены):');

        // Указываем, какой метод вызовет следующее сообщение от пользователя
        $this->next('handleUsername');
    }

        // Второй шаг: принимаем ответ и привязываем аккаунт
    public function handleUsername(Nutgram $bot): void
    {
        $username = trim((string) $bot->message()?->text);

        // Позволяем пользователю прервать диалог
        if ($username === '/cancel') {
            $bot->sendMessage('Регистрация отменена.');
            $this->end();
            return;
        }

        $client = Client::where('username', $username)->first();

        if (! $client) {
            $bot->sendMessage("Пользователь «{$username}» не найден. Попробуйте ввести еще раз или нажмите /cancel:");
            // Не вызываем $this->end(), бот снова ждет ввод в этот же метод
            return;
        }

        $client->update([
            'exchange_data' => $bot->chatId(),
        ]);

        $bot->sendMessage("✅ Аккаунт {$username} успешно привязан!");

        // Обязательно завершаем диалог, чтобы бот вернулся в обычный режим
        $this->end();
    }

}
