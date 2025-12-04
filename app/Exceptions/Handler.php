<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
        });
    }

    public function render($request, Throwable $e): JsonResponse|Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            if ($e instanceof GatewayException) {
                Log::error('Gateway error', ['message' => $e->getMessage()]);
                return response()->json(['error' => $e->getMessage()], 502);
            }

            Log::error('Unhandled API exception', ['message' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return parent::render($request, $e);
    }
}
