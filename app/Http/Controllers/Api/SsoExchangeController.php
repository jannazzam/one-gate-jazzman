<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sso\ExchangeSsoCodeRequest;
use App\Services\Sso\SsoCodeService;
use Illuminate\Http\JsonResponse;

class SsoExchangeController extends Controller
{
    public function __construct(
        protected SsoCodeService $ssoCodeService,
    ) {}

    public function exchange(ExchangeSsoCodeRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->ssoCodeService->exchangeCode(
            plainCode: (string) $validated['code'],
            clientKey: (string) $validated['client_key'],
            clientSecret: (string) $validated['client_secret'],
        );

        if (! $result['ok']) {
            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json($result['data'], 200);
    }
}
