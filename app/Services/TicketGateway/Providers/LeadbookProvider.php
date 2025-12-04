<?php

namespace App\Services\TicketGateway\Providers;

use App\Contracts\TicketGatewayInterface;
use App\DTOs\EventDTO;
use App\DTOs\PlaceDTO;
use App\DTOs\ShowDTO;
use App\Exceptions\GatewayException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LeadbookProvider implements TicketGatewayInterface
{
    private HttpFactory $http;
    private string $baseUrl;
    private string $token;
    private int $retry;
    private int $sleep;
    private int $timeout;
    private int $cacheTtl;

    public function __construct(HttpFactory $http)
    {
        $this->http = $http;
        $this->baseUrl = rtrim(config('ticketgateway.providers.leadbook.base_url', ''), '/') . '/';
        $this->token = config('ticketgateway.providers.leadbook.token', '');

        if (empty($this->baseUrl) || empty($this->token)) {
            throw new \RuntimeException('Leadbook provider is not configured properly (base_url or token missing).');
        }

        $this->retry = (int)config('ticketgateway.http.retry', 2);
        $this->sleep = (int)config('ticketgateway.http.sleep', 100);
        $this->timeout = (int)config('ticketgateway.http.timeout', 10);
        $this->cacheTtl = (int)config('ticketgateway.cache_ttl', 60);
    }

    protected function request(): PendingRequest
    {
        $pending = $this->http->withToken($this->token)->acceptJson();

        if ($this->retry > 0) {
            $pending = $pending->retry($this->retry, $this->sleep);
        }

        if ($this->timeout > 0) {
            $pending = $pending->timeout($this->timeout);
        }

        return $pending;
    }

    public function getShows(): array
    {
        $cacheKey = 'ticketgateway:shows';

        return Cache::remember($cacheKey, $this->cacheTtl, function () {
            try {
                $response = $this->request()->get($this->baseUrl . 'shows');

                if ($response->failed()) {
                    Log::error('Leadbook getShows failed', ['status' => $response->status(), 'body' => $response->body()]);
                    throw new GatewayException('Failed to fetch shows from provider');
                }

                $raw = $response->json('response', []);

                return array_map(fn($s) => ShowDTO::fromProvider((array)$s)->toArray(), $raw);
            } catch (\Throwable $e) {
                Log::error('Failed to fetch shows', ['error' => $e->getMessage()]);
                throw new GatewayException('Failed to fetch shows: ' . $e->getMessage(), 0, $e);
            }
        });
    }

    public function getShow(int $showId): ?array
    {
        $shows = $this->getShows();
        foreach ($shows as $show) {
            if ((int)($show['id'] ?? 0) === $showId) {
                return $show;
            }
        }
        return null;
    }

    public function getShowEvents(int $showId): array
    {
        $cacheKey = "ticketgateway:show:{$showId}:events";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($showId) {
            try {
                $response = $this->request()->get($this->baseUrl . "shows/{$showId}/events");

                if ($response->failed()) {
                    Log::error('Leadbook getShowEvents failed', ['show_id' => $showId, 'status' => $response->status(), 'body' => $response->body()]);
                    throw new GatewayException('Failed to fetch show events from provider');
                }

                $raw = $response->json('response', []);
                return array_map(fn($e) => EventDTO::fromProvider((array)$e)->toArray(), $raw);
            } catch (\Throwable $e) {
                Log::error('Failed to fetch show events', [
                    'show_id' => $showId,
                    'error' => $e->getMessage(),
                ]);
                throw new GatewayException('Failed to fetch show events: ' . $e->getMessage(), 0, $e);
            }
        });
    }

    public function getEvent(int $eventId): ?array
    {
        try {
            $shows = $this->getShows();
            foreach ($shows as $show) {
                $showId = (int)($show['id'] ?? 0);
                if ($showId === 0) {
                    continue;
                }

                $events = $this->getShowEvents($showId);
                foreach ($events as $event) {
                    if ((int)($event['id'] ?? 0) === $eventId) {
                        return $event;
                    }
                }
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Failed to get event', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            throw new GatewayException('Failed to fetch event: ' . $e->getMessage(), 0, $e);
        }
    }

    public function getEventPlaces(int $eventId): array
    {
        $cacheKey = "ticketgateway:event:{$eventId}:places";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($eventId) {
            try {
                $response = $this->request()->get($this->baseUrl . "events/{$eventId}/places");

                if ($response->failed()) {
                    Log::error('Leadbook getEventPlaces failed', ['event_id' => $eventId, 'status' => $response->status(), 'body' => $response->body()]);
                    throw new GatewayException('Failed to fetch event places from provider');
                }

                $raw = $response->json('response', []);
                return array_map(fn($p) => PlaceDTO::fromProvider((array)$p)->toArray(), $raw);
            } catch (\Throwable $e) {
                Log::error('Failed to fetch event places', ['event_id' => $eventId, 'error' => $e->getMessage()]);
                throw new GatewayException('Failed to fetch event places: ' . $e->getMessage(), 0, $e);
            }
        });
    }

    public function reservePlaces(int $eventId, string $customerName, array $placeIds): array
    {
        try {
            $payload = [
                'name' => $customerName,
                'places' => $placeIds,
            ];

            $response = $this->request()->post($this->baseUrl . "events/{$eventId}/reserve", $payload);

            if ($response->failed()) {
                Log::error('Leadbook reservePlaces failed', [
                    'event_id' => $eventId,
                    'customer_name' => $customerName,
                    'places' => $placeIds,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new GatewayException('Failed to reserve places at provider');
            }

            if ($result = !empty($response->json('response', []))) {
                try {
                    $event = $this->getEvent($eventId);

                    $showsCacheKey = 'ticketgateway:shows';
                    Cache::forget($showsCacheKey);

                    if (is_array($event) && isset($event['showId'])) {
                        $showId = (int)$event['showId'];
                        $eventsCacheKey = "ticketgateway:show:{$showId}:events";
                        Cache::forget($eventsCacheKey);
                        Log::info('Cache invalidated after reservation', ['shows' => $showsCacheKey, 'events' => $eventsCacheKey]);
                    } else {
                        Log::info('Cache invalidated after reservation (shows key only)', ['shows' => $showsCacheKey]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to invalidate caches after reservation', ['error' => $e->getMessage()]);
                }

                try {
                    $eventPlacesKey = "ticketgateway:event:{$eventId}:places";
                    Cache::forget($eventPlacesKey);
                    Log::info('Event places cache invalidated', ['key' => $eventPlacesKey]);
                } catch (\Throwable $e) {
                    Log::warning('Failed to invalidate event places cache', ['error' => $e->getMessage()]);
                }
            } else {
                $result = $response->json();
            }

            return $result;
        } catch (\Throwable $e) {
            Log::error('Failed to reserve places', [
                'event_id' => $eventId,
                'customer_name' => $customerName,
                'places' => $placeIds,
                'error' => $e->getMessage(),
            ]);
            throw new GatewayException('Failed to reserve places: ' . $e->getMessage(), 0, $e);
        }
    }
}
