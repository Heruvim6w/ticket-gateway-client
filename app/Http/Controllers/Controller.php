<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Ticket Gateway Client API",
 *     version="1.0.0",
 *     description="REST API client for ticket gateway system",
 *     @OA\Contact(
 *         email="support@example.com"
 *     )
 * )
 * @OA\Server(
 *     url="/",
 *     description="Local API Server"
 * )
 */
abstract class Controller
{
    //
}
