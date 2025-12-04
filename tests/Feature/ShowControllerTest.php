<?php

namespace Tests\Feature;

use App\Contracts\TicketGatewayInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;

class ShowControllerTest extends TestCase
{
    /**
     * Test getting list of shows
     */
    public function test_can_get_shows_list(): void
    {
        // Mock the ticket gateway
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);

        $mockGateway->expects('getShows')
            ->andReturns([
                ['id' => 1, 'name' => 'Show #1'],
                ['id' => 2, 'name' => 'Show #2'],
                ['id' => 3, 'name' => 'Show #3'],
            ]);

        // Bind mock to the container
        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        // Make request
        $response = $this->getJson('/api/shows');

        // Assert response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name']
                ]
            ])
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', 1)
            ->assertJsonPath('data.0.name', 'Show #1');
    }

    /**
     * Test getting a specific show with events
     */
    public function test_can_get_show_details(): void
    {
        // Mock the ticket gateway
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);

        $mockGateway->expects('getShow')
            ->with(1)
            ->andReturns(['id' => 1, 'name' => 'Show #1']);

        $mockGateway->expects('getShowEvents')
            ->with(1)
            ->andReturns([
                ['id' => 46, 'showId' => 1, 'date' => '2019-08-22 20:26:38'],
                ['id' => 47, 'showId' => 1, 'date' => '2019-09-01 20:26:38'],
            ]);

        // Bind mock to the container
        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        // Make request
        $response = $this->getJson('/api/shows/1');

        // Assert response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'events' => [
                        '*' => ['id', 'showId', 'date']
                    ]
                ]
            ])
            ->assertJsonPath('data.id', 1)
            ->assertJsonPath('data.name', 'Show #1')
            ->assertJsonCount(2, 'data.events');
    }

    /**
     * Test getting a show that doesn't exist
     */
    public function test_returns_404_when_show_not_found(): void
    {
        // Mock the ticket gateway
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);

        $mockGateway->expects('getShow')
            ->with(999)
            ->andReturns(null);

        // Bind mock to the container
        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        // Make request
        $response = $this->getJson('/api/shows/999');

        // Assert response
        $response->assertStatus(404)
            ->assertJson([
                'error' => 'Show not found'
            ]);
    }

    /**
     * Test handling gateway exceptions
     */
    public function test_handles_gateway_exception(): void
    {
        // Mock the ticket gateway
        $mockGateway = Mockery::mock(TicketGatewayInterface::class);

        $mockGateway->expects('getShows')
            ->andThrow(new \RuntimeException('API connection failed'));

        // Bind mock to the container
        $this->app->instance(TicketGatewayInterface::class, $mockGateway);

        // Make request
        $response = $this->getJson('/api/shows');

        // Assert response
        $response->assertStatus(500)
            ->assertJsonStructure(['error'])
            ->assertJsonPath('error', 'API connection failed');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
