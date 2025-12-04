<?php

namespace App\Contracts;

interface TicketGatewayInterface
{
    /**
     * Get list of shows
     *
     * @return array
     */
    public function getShows(): array;

    /**
     * Get show details by ID
     *
     * @param int $showId
     * @return array|null
     */
    public function getShow(int $showId): ?array;

    /**
     * Get events for a specific show
     *
     * @param int $showId
     * @return array
     */
    public function getShowEvents(int $showId): array;

    /**
     * Get event details by ID
     *
     * @param int $eventId
     * @return array|null
     */
    public function getEvent(int $eventId): ?array;

    /**
     * Get available places for an event
     *
     * @param int $eventId
     * @return array
     */
    public function getEventPlaces(int $eventId): array;

    /**
     * Reserve places for an event
     *
     * @param int $eventId
     * @param string $customerName
     * @param array $placeIds
     * @return array
     */
    public function reservePlaces(int $eventId, string $customerName, array $placeIds): array;
}
