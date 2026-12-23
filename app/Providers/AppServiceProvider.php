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

        $this->app->singleton(Configuration::class, function () {
        $stack = HandlerStack::create();

        // Принудительно меняем протокол любого запроса на HTTP/1.1 перед отправкой в cURL
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
            return $request->withProtocolVersion('1.1');
        }));

        return new Configuration(
            enableHttp2: false,
            clientOptions: [
                'handler' => $stack,
                'version' => '1.1',
            ]
        );
    });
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
    }

    

}
