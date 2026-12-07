<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * POST /api/login — verifikasi NIM + password, lalu terbitkan JWT.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = Auth::guard('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'NIM atau password salah.',
            ], 401);
        }

        return $this->tokenResponse($token);
    }

    /**
     * GET /api/me — data pengguna dari token yang sedang dipakai.
     */
    public function me(): JsonResponse
    {
        return response()->json(['data' => Auth::guard('api')->user()]);
    }

    /**
     * POST /api/refresh — tukar token lama dengan token baru.
     */
    public function refresh(): JsonResponse
    {
        return $this->tokenResponse(Auth::guard('api')->refresh());
    }

    /**
     * POST /api/logout — token dimasukkan ke blacklist.
     */
    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json(['message' => 'Berhasil logout.']);
    }

    private function tokenResponse(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
            'user' => Auth::guard('api')->user(),
        ]);
    }
}
