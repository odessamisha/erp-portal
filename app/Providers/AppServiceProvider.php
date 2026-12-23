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
use SergiX44\Nutgram\Configuration;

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
            return new Configuration(
                enableHttp2: false,
                clientOptions: [
                    'version' => 1.1,
                    'curl' => [
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    ],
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
