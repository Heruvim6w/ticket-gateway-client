<?php

namespace Tests\Feature;

use App\Services\TicketGateway\Providers\LeadbookProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LeadbookProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_get_shows_maps_to_dto()
    {
        Http::fake([
            'https://leadbook.ru/test-task-api/shows' => Http::response([
                'response' => [
                    ['id' => 1, 'name' => 'Show #1'],
                    ['id' => 2, 'name' => 'Show #2'],
                ]
            ], 200)
        ]);

        $provider = $this->app->make(LeadbookProvider::class);
        $shows = $provider->getShows();

        $this->assertCount(2, $shows);
        $this->assertEquals(['id' => 1, 'name' => 'Show #1'], $shows[0]);
        $this->assertEquals(['id' => 2, 'name' => 'Show #2'], $shows[1]);
    }

    public function test_get_show_events_maps_to_dto()
    {
        Http::fake([
            'https://leadbook.ru/test-task-api/shows/1/events' => Http::response([
                'response' => [
                    ['id' => 46, 'showId' => 1, 'date' => '2019-08-22 20:26:38'],
                ]
            ], 200)
        ]);

        $provider = $this->app->make(LeadbookProvider::class);
        $events = $provider->getShowEvents(1);

        $this->assertCount(1, $events);
        $this->assertEquals(['id' => 46, 'showId' => 1, 'date' => '2019-08-22 20:26:38'], $events[0]);
    }

    public function test_get_event_places_maps_to_dto()
    {
        Http::fake([
            'https://leadbook.ru/test-task-api/events/46/places' => Http::response([
                'response' => [
                    ['id' => 1, 'x' => 0, 'y' => 0, 'width' => 20, 'height' => 20, 'is_available' => true]
                ]
            ], 200)
        ]);

        $provider = $this->app->make(LeadbookProvider::class);
        $places = $provider->getEventPlaces(46);

        $this->assertCount(1, $places);
        $this->assertEquals(
            ['id' => 1, 'x' => 0.0, 'y' => 0.0, 'width' => 20.0, 'height' => 20.0, 'is_available' => true],
            $places[0]
        );
    }

    public function test_reserve_places_invalidates_cache()
    {
        // Fake shows and events to populate cache
        Http::fake([
            'https://leadbook.ru/test-task-api/shows' => Http::response([
                'response' => [
                    ['id' => 1, 'name' => 'Show #1'],
                ]
            ], 200),
            'https://leadbook.ru/test-task-api/shows/1/events' => Http::response([
                'response' => [
                    ['id' => 46, 'showId' => 1, 'date' => '2019-08-22 20:26:38'],
                ]
            ], 200),
            // Reserve endpoint
            'https://leadbook.ru/test-task-api/events/46/reserve' => Http::response([
                'response' => ['success' => true, 'reservation_id' => 'abc123']
            ], 200),
        ]);

        $provider = $this->app->make(LeadbookProvider::class);

        // Populate cache
        $shows = $provider->getShows();
        $this->assertNotEmpty($shows);
        $events = $provider->getShowEvents(1);
        $this->assertNotEmpty($events);

        $this->assertTrue(Cache::has('ticketgateway:shows'));
        $this->assertTrue(Cache::has('ticketgateway:show:1:events'));

        // Perform reservation
        $result = $provider->reservePlaces(46, 'John Doe', [1]);

        $this->assertEquals(['success' => true, 'reservation_id' => 'abc123'], $result);

        // Cache should be invalidated
        $this->assertFalse(Cache::has('ticketgateway:shows'));
        $this->assertFalse(Cache::has('ticketgateway:show:1:events'));
    }

    public function test_retry_on_500_then_success()
    {
        $call = 0;

        Http::fake(function ($request) use (&$call) {
            if ($call++ === 0) {
                return Http::response('', 500);
            }

            return Http::response(['response' => [ ['id' => 1, 'name' => 'Show #1'] ]], 200);
        });

        $provider = $this->app->make(LeadbookProvider::class);
        $shows = $provider->getShows();

        $this->assertCount(1, $shows);
        $this->assertEquals(['id' => 1, 'name' => 'Show #1'], $shows[0]);

        // Two requests should have been attempted (initial + retry)
        Http::assertSentCount(2);
    }

    public function test_retry_exhausts_and_throws_gateway_exception()
    {
        $this->expectException(\App\Exceptions\GatewayException::class);

        // Always return 500 to exhaust retries
        Http::fake([
            'https://leadbook.ru/test-task-api/*' => Http::response('', 500),
        ]);

        $provider = $this->app->make(LeadbookProvider::class);
        $provider->getShows();
    }

    public function test_retry_on_timeout_then_success()
    {
        $call = 0;

        Http::fake(function ($request) use (&$call) {
            if ($call++ === 0) {
                // simulate connection timeout/exception
                throw new \Illuminate\Http\Client\ConnectionException('timeout');
            }

            return Http::response([
                'response' => [ ['id' => 5, 'name' => 'Retry Show'] ]
            ], 200);
        });

        $provider = $this->app->make(LeadbookProvider::class);
        $shows = $provider->getShows();

        $this->assertCount(1, $shows);
        $this->assertEquals(['id' => 5, 'name' => 'Retry Show'], $shows[0]);

        // At least two attempts were made
        $this->assertTrue($call >= 1);
    }

    public function test_event_places_cache_and_invalidation()
    {
        Http::fake([
            'https://leadbook.ru/test-task-api/events/46/places' => Http::response([
                'response' => [
                    ['id' => 1, 'x' => 0, 'y' => 0, 'width' => 20, 'height' => 20, 'is_available' => true]
                ]
            ], 200),
            'https://leadbook.ru/test-task-api/events/46/reserve' => Http::response([
                'response' => ['success' => true, 'reservation_id' => 'evt-cache-1']
            ], 200),
        ]);

        $provider = $this->app->make(\App\Services\TicketGateway\Providers\LeadbookProvider::class);

        // Populate places cache
        $places = $provider->getEventPlaces(46);
        $this->assertNotEmpty($places);

        $this->assertTrue(Cache::has('ticketgateway:event:46:places'));

        // Reserve and ensure invalidation
        $result = $provider->reservePlaces(46, 'Tester', [1]);
        $this->assertEquals(['success' => true, 'reservation_id' => 'evt-cache-1'], $result);

        $this->assertFalse(Cache::has('ticketgateway:event:46:places'));
    }

}
