<?php

namespace App\Http\Controllers\Api;

use App\Contracts\TicketGatewayInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *     name="Shows",
 *     description="API Endpoints for managing shows"
 * )
 */
class ShowController extends Controller
{
    public function __construct(
        private readonly TicketGatewayInterface $ticketGateway
    ) {}

    /**
     * @OA\Get(
     *     path="/api/shows",
     *     tags={"Shows"},
     *     summary="Get list of all shows",
     *     description="Returns list of all available shows",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Show #1")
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
    public function index(): JsonResponse
    {
        try {
            $shows = $this->ticketGateway->getShows();
            return response()->json(['data' => $shows]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/shows/{id}",
     *     tags={"Shows"},
     *     summary="Get show details",
     *     description="Returns detailed information about a specific show with its events",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Show ID",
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
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Show #1"),
     *                 @OA\Property(
     *                     property="events",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=46),
     *                         @OA\Property(property="showId", type="integer", example=1),
     *                         @OA\Property(property="date", type="string", example="2019-08-22 20:26:38")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Show not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $show = $this->ticketGateway->getShow($id);

        if (!$show) {
            return response()->json(['error' => 'Show not found'], 404);
        }

        $events = $this->ticketGateway->getShowEvents($id);
        $show['events'] = $events;

        return response()->json(['data' => $show]);
    }
}
