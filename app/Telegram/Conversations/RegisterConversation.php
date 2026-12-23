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
        $bot->sendMessage('Введите ваш Токен (или отправьте /cancel для отмены):');

        // Указываем, какой метод вызовет следующее сообщение от пользователя
        $this->next('handleUserToken');
    }

        // Второй шаг: принимаем ответ и привязываем аккаунт
    public function handleUserToken(Nutgram $bot): void
    {
        $user_token = trim((string) $bot->message()?->text);

        // Позволяем пользователю прервать диалог
        if ($user_token === '/cancel') {
            $bot->sendMessage('Регистрация отменена.');
            $this->end();
            return;
        }

        $client = Client::where('access_token', $user_token)->first();

        if (! $client) {
            $bot->sendMessage("Пользователь с токеном «{$user_token}» не найден. Попробуйте ввести еще раз или нажмите /cancel:");
            // Не вызываем $this->end(), бот снова ждет ввод в этот же метод
            return;
        }

        $client->update([
            'telegram_chat_id' => $bot->chatId(),
        ]);

        $bot->sendMessage("✅ Аккаунт {$client->name} успешно привязан!");

        // Обязательно завершаем диалог, чтобы бот вернулся в обычный режим
        $this->end();
    }

}
