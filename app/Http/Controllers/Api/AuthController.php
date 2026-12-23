<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * POST /api/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->authenticate(
                $request->validated(),
                (string) $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => 'Inicio de sesión exitoso.',
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            Log::error('Error en AuthController@login', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error interno al procesar la autenticación.',
            ], 500);
        }
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error en AuthController@me', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible obtener la información del usuario.',
            ], 500);
        }
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $this->authService->logout($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Sesión cerrada correctamente.',
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error en AuthController@logout', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al cerrar la sesión.',
            ], 500);
        }
    }
}

