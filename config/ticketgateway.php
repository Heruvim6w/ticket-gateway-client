<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Ticket Gateway Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default ticket gateway provider that will be
    | used by the application. You can change this to switch providers easily.
    |
    */
    'default' => env('TICKET_GATEWAY_PROVIDER', 'leadbook'),

    /*
    |--------------------------------------------------------------------------
    | Ticket Gateway Providers
    |--------------------------------------------------------------------------
    |
    | Here you may configure the providers for your ticket gateway.
    | To switch providers, simply change the 'default' value above.
    |
    */
    'providers' => [
        'leadbook' => [
            'class' => \App\Services\TicketGateway\Providers\LeadbookProvider::class,
            'base_url' => env('LEADBOOK_BASE_URL', 'https://leadbook.ru/test-task-api/'),
            'token' => env('LEADBOOK_TOKEN', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching and HTTP options
    |--------------------------------------------------------------------------
    |
    | Configure default cache TTL (in seconds) for lists fetched from the
    | ticket gateway and HTTP retry/backoff settings used for provider calls.
    |
    */
    'cache_ttl' => env('TICKET_GATEWAY_CACHE_TTL', 60), // seconds

    'http' => [
        'retry' => env('TICKET_GATEWAY_HTTP_RETRY', 2),
        'sleep' => env('TICKET_GATEWAY_HTTP_SLEEP', 100), // milliseconds between retries
        'timeout' => env('TICKET_GATEWAY_HTTP_TIMEOUT', 10), // seconds
    ],
];
