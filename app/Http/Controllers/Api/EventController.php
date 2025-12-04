<?php

namespace App\Http\Controllers\Api;

use App\Contracts\TicketGatewayInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *     name="Events",
 *     description="API Endpoints for managing events"
 * )
 */
class EventController extends Controller
{
    public function __construct(
        private readonly TicketGatewayInterface $ticketGateway
    ) {}

    /**
     * @OA\Get(
     *     path="/api/events/{id}",
     *     tags={"Events"},
     *     summary="Get event details with venue layout",
     *     description="Returns detailed information about a specific event including available places",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Event ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=46),
     *                 @OA\Property(
     *                     property="places",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="x", type="number", format="float", example=0),
     *                         @OA\Property(property="y", type="number", format="float", example=0),
     *                         @OA\Property(property="width", type="number", format="float", example=20),
     *                         @OA\Property(property="height", type="number", format="float", example=20),
     *                         @OA\Property(property="is_available", type="boolean", example=true)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $event = $this->ticketGateway->getEvent($id);

        $places = $this->ticketGateway->getEventPlaces($id);

        return response()->json([
            'data' => [
                'id' => $id,
                'event' => $event,
                'places' => $places,
            ]
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/events/{id}/reserve",
     *     tags={"Events"},
     *     summary="Reserve places for an event",
     *     description="Reserve selected places for an event",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Event ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "places"},
     *             @OA\Property(property="name", type="string", example="John Doe", description="Customer name"),
     *             @OA\Property(
     *                 property="places",
     *                 type="array",
     *                 description="Array of place IDs to reserve",
     *                 @OA\Items(type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reservation successful",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="success", type="boolean", example=true),
     *                 @OA\Property(property="reservation_id", type="string", example="5d519fe58e3cf")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function reserve(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'places' => 'required|array|min:1',
            'places.*' => 'required|integer',
        ]);

        $result = $this->ticketGateway->reservePlaces(
            $id,
            $validated['name'],
            $validated['places']
        );

        return response()->json(['data' => $result]);
    }
}
