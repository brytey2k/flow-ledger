<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ArkeselUssdRequest;
use App\Services\Ussd\UssdSessionHandler;
use Illuminate\Http\JsonResponse;

/** Answers Arkesel's calls. Only this class and its request know Arkesel's format. */
class ArkeselUssdController extends Controller
{
    public function __invoke(ArkeselUssdRequest $request, UssdSessionHandler $sessions): JsonResponse
    {
        $reply = $sessions->handle(
            channel: $request->channel(),
            sessionId: $request->sessionId(),
            phone: $request->phone(),
            isNew: $request->isNewSession(),
            text: $request->text(),
        );

        return response()->json([
            'sessionID' => $request->input('sessionID'),
            'userID' => $request->input('userID'),
            'msisdn' => $request->input('msisdn'),
            'message' => $reply->message,
            'continueSession' => $reply->continues,
        ]);
    }
}
