<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Operation;
use App\Observers\OperationObserver;
use App\Models\Auto;
use App\Observers\AutoObserver;

use App\Models\Client;
use App\Observers\ClientObserver;

use App\Models\ClientMessage;
use App\Observers\ClientMessageObserver;
use Illuminate\Support\Facades\URL;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use SergiX44\Nutgram\Configuration;
use SergiX44\Nutgram\Nutgram;
use Nutgram\Laravel\RunningMode\LaravelWebhook;
use Psr\SimpleCache\CacheInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //

        if (env(key: 'APP_ENV') !=='local') {
             URL::forceScheme(scheme:'https');
        }

        
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        Operation::observe(OperationObserver::class);
        Auto::observe(AutoObserver::class);
        ClientMessage::observe(ClientMessageObserver::class);
        Client::observe(ClientObserver::class);

        $this->app->extend(Nutgram::class, function ($bot, $app) {
            $stack = HandlerStack::create();
            $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
                return $request->withProtocolVersion('1.1');
            }));

            $config = new Configuration(
                cache: $app->make(CacheInterface::class), // Обязательно для работы Conversation!
                enableHttp2: false,
                clientOptions: [
                    'handler' => $stack,
                    'version' => '1.1',
                ]
            );

            $bot = new Nutgram(config('nutgram.token'), $config);

            // Если работаете через вебхук в продакшене:
            if (config('nutgram.safe_mode')) {
                $bot->setRunningMode(LaravelWebhook::class);
            }

            // Обязательно заново подключаем файл с командами и обработчиками!
            if (config('nutgram.routes')) {
                //require base_path('routes/telegram.php');
            }

            return $bot;
        });

    }

    

}
