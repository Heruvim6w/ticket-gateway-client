<?php

namespace App\Providers;

use App\Contracts\TicketGatewayInterface;
use Illuminate\Support\ServiceProvider;

class TicketGatewayServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(TicketGatewayInterface::class, function ($app) {
            $provider = config('ticketgateway.default');
            $providerClass = config("ticketgateway.providers.{$provider}.class");

            if (!$providerClass) {
                throw new \RuntimeException("Ticket gateway provider '{$provider}' is not configured.");
            }

            if (!class_exists($providerClass)) {
                throw new \RuntimeException("Ticket gateway provider class '{$providerClass}' does not exist.");
            }

            return $app->make($providerClass);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
