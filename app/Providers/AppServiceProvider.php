<?php

namespace App\Providers;

use App\Messaging\RabbitMqPublisher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RabbitMqPublisher::class, function () {
            return new RabbitMqPublisher(config('messaging.rabbitmq'));
        });
    }

    public function boot(): void
    {
    }
}
