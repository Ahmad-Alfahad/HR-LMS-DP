<?php

namespace App\Modules\Identity\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Modules\Identity\Http\Requests\Api\V1\LoginRequest;
use App\Modules\Identity\Http\Requests\Api\V1\RegisterRequest;
use Illuminate\Support\Facades\DB;
class TokenAuthController
{
    /**
     * Authenticate user and issue an API token.
     */
    public function login(LoginRequest  $request): JsonResponse
    {
        $credentials = $request->validated();

        $email = Str::lower(trim($credentials['email']));

        $user = User::query()
            ->where('email', $email)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = $user->createToken('hr-tdp-api');

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Revoke the current API token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Register a new user and issue an API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {

        $user = DB::transaction(function () use ($request) {
            $user = User::query()->create([
                'name' => trim($request->validated('name')),
                'email' => Str::lower(trim($request->validated('email'))),
                'password' => $request->validated('password'),
            ]);

            $token = $user->createToken('hr-tdp-api');

            return [
                'user' => $user,
                'token' => $token->plainTextToken,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Registration successful.',
            'data' => [
                'user' => [
                    'id' => $user['user']->id,
                    'name' => $user['user']->name,
                    'email' => $user['user']->email,
                ],
                'token' => $user['token'],
                'token_type' => 'Bearer',
            ],
        ], 201);
    }
}
