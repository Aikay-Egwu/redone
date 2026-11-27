<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Token (Sanctum) authentication for the mobile client.
 */
class AuthController extends Controller
{
    /**
     * Register a user and return a device token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        // The `password` cast hashes the value on assignment, so no manual Hash::make().
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ], 201);
    }

    /**
     * Exchange credentials for a new device token.
     *
     * @throws ValidationException when the credentials do not match
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ]);
    }

    /**
     * Return the authenticated user with their organisations.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                ...$user->load('organisations:id,name,slug')->toArray(),
                'ingest_address' => $user->ingestAddress(),
            ],
        ]);
    }

    /**
     * Revoke the token used for the current request and its device registrations.
     */
    public function logout(Request $request): JsonResponse
    {
        // Null when the request was authenticated by session cookie instead of a token.
        /** @var PersonalAccessToken|null $token */
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $request->user()->deviceTokens()
                ->where('personal_access_token_id', $token->id)
                ->delete();

            $token->delete();
        }

        return response()->json(['message' => 'Logged out']);
    }
}
