<?php

namespace Tests\Feature;

use App\Services\TicketGateway\Providers\LeadbookProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConcurrentReservationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_two_reservations_same_place_first_wins_second_fails()
    {
        $counters = [];

        Http::fake(function ($request) use (&$counters) {
            $url = (string)$request->url();
            $method = $request->method();

            $key = $method . ' ' . $url;
            $counters[$key] = ($counters[$key] ?? 0) + 1;

            // Serve shows and events endpoints normally
            if (str_ends_with($url, '/shows')) {
                return Http::response(['response' => [ ['id' => 1, 'name' => 'Show #1'] ]], 200);
            }

            if (str_ends_with($url, '/shows/1/events')) {
                return Http::response(['response' => [ ['id' => 46, 'showId' => 1, 'date' => '2025-12-03 12:00:00'] ]], 200);
            }

            // Reserve endpoint: first request -> success, second -> 409 conflict
            if (str_ends_with($url, '/events/46/reserve')) {
                $count = $counters[$key];
                if ($count === 1) {
                    return Http::response(['response' => ['success' => true, 'reservation_id' => 'r1']], 200);
                }

                return Http::response(['error' => 'already reserved'], 409);
            }

            // Default fallback
            return Http::response('', 404);
        });

        $provider = $this->app->make(LeadbookProvider::class);

        // Populate cache first
        $this->assertNotEmpty($provider->getShows());
        $this->assertNotEmpty($provider->getShowEvents(1));

        $this->assertTrue(Cache::has('ticketgateway:shows'));
        $this->assertTrue(Cache::has('ticketgateway:show:1:events'));

        // First reservation should succeed
        $result1 = $provider->reservePlaces(46, 'Alice', [1]);
        $this->assertEquals(['success' => true, 'reservation_id' => 'r1'], $result1);

        // After first reservation cache invalidated
        $this->assertFalse(Cache::has('ticketgateway:shows'));
        $this->assertFalse(Cache::has('ticketgateway:show:1:events'));

        // Second reservation should fail with GatewayException
        $this->expectException(\App\Exceptions\GatewayException::class);
        $provider->reservePlaces(46, 'Bob', [1]);
    }
}

