<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\Mayar\MayarWebhookHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MayarWebhookController extends Controller
{
    public function __invoke(Request $request, MayarWebhookHandler $handler, ?string $token = null): JsonResponse
    {
        $presented = $token ?: $handler->tokenFromRequest($request);

        if (! $handler->authorized($presented)) {
            abort(404);
        }

        $handler->process($request);

        return response()->json(['ok' => true]);
    }
}
