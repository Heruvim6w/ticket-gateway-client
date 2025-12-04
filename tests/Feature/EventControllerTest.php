<?php

namespace Tests\Feature;

use App\Contracts\TicketGatewayInterface;
use Tests\TestCase;
use Mockery;

class EventControllerTest extends TestCase
{
    public function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_can_get_event_places(): void
    {
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);
        $mockGateway->expects('getEvent')
            ->with(46)
            ->andReturns(['id' => 46, 'showId' => 1, 'date' => '2019-08-22 20:26:38']);

        $mockGateway->expects('getEventPlaces')
            ->with(46)
            ->andReturns([
                ['id' => 1, 'x' => 0, 'y' => 0, 'width' => 20, 'height' => 20, 'is_available' => true]
            ]);

        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        $response = $this->getJson('/api/events/46');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'event' => ['id','showId','date'],
                    'places' => [
                        '*' => ['id','x','y','width','height','is_available']
                    ]
                ]
            ])
            ->assertJsonPath('data.id', 46)
            ->assertJsonCount(1, 'data.places');
    }

    public function test_can_reserve_places(): void
    {
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);
        $mockGateway->expects('reservePlaces')
            ->with(46, 'John Doe', [1,2])
            ->andReturns(['success' => true, 'reservation_id' => 'abc123']);

        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        $response = $this->postJson('/api/events/46/reserve', [
            'name' => 'John Doe',
            'places' => [1,2],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.reservation_id', 'abc123');
    }

    public function test_reserve_validation_error(): void
    {
        $response = $this->postJson('/api/events/46/reserve', [
            // missing name and places invalid
            'name' => '',
            'places' => [],
        ]);

        $response->assertStatus(422);
    }
}
