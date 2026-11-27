<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

/**
 * Registers and removes native push destinations for the mobile client.
 */
class DeviceTokenApiController extends Controller
{
    /**
     * Register (or refresh) the token for one device.
     *
     * The token string is the identity: re-registering the same device moves
     * it to the current user and access token instead of creating a duplicate.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(['ios', 'android', 'web'])],
        ]);

        /** @var PersonalAccessToken|TransientToken|null $accessToken */
        $accessToken = $request->user()->currentAccessToken();

        $deviceToken = DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $request->user()->id,
                'personal_access_token_id' => $accessToken instanceof PersonalAccessToken ? $accessToken->id : null,
                'platform' => $validated['platform'],
                'last_seen_at' => now(),
            ],
        );

        return response()->json(['data' => $deviceToken], 201);
    }

    /**
     * Drop one of the caller's registrations, e.g. after disabling alerts.
     */
    public function destroy(Request $request, string $token): Response
    {
        $request->user()->deviceTokens()->where('token', $token)->firstOrFail()->delete();

        return response()->noContent();
    }
}
