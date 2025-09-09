<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WordPressAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WordPressAuthController extends Controller
{
    public function __construct(
        private WordPressAuthService $wordPressAuthService
    ) {}

    /**
     * Authenticate with WordPress and return JWT token
     */
    public function authenticate(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        try {
            $authData = $this->wordPressAuthService->authenticateWithWordPress(
                $request->username,
                $request->password
            );

            if (! $authData) {
                throw ValidationException::withMessages([
                    'credentials' => ['The provided credentials are incorrect.'],
                ]);
            }

            return response()->json([
                'token' => $authData['token'],
                'user' => [
                    'email' => $authData['user']->user_email ?? '',
                    'name' => $authData['user']->user_display_name ?? '',
                    'username' => $authData['user']->user_nicename ?? '',
                ],
                'expires_at' => $authData['expires_at'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Authentication failed',
                'message' => $e->getMessage(),
            ], 401);
        }
    }

    /**
     * Validate WordPress JWT token
     */
    public function validateToken(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        try {
            $user = $this->wordPressAuthService->validateToken($request->token);

            if (! $user) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Invalid token',
                ], 401);
            }

            return response()->json([
                'valid' => true,
                'user' => [
                    'email' => $user->data->user->user_email ?? '',
                    'name' => $user->data->user->user_display_name ?? '',
                    'username' => $user->data->user->user_nicename ?? '',
                ],
                'expires_at' => $user->exp,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'error' => 'Token validation failed',
                'message' => $e->getMessage(),
            ], 401);
        }
    }

    /**
     * Refresh WordPress JWT token
     */
    public function refresh(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        try {
            $newToken = $this->wordPressAuthService->refreshToken($request->token);

            if (! $newToken) {
                return response()->json([
                    'error' => 'Token refresh failed',
                ], 401);
            }

            return response()->json([
                'token' => $newToken['token'],
                'expires_at' => $newToken['expires_at'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Token refresh failed',
                'message' => $e->getMessage(),
            ], 401);
        }
    }
}
