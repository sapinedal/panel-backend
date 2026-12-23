<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    /**
     * Autentica al administrador validando credenciales y límite de intentos.
     */
    public function authenticate(array $credentials, string $ipAddress): array
    {
        $throttleKey = $this->throttleKey($credentials['email'], $ipAddress);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => ["Demasiados intentos fallidos. Intenta de nuevo en {$seconds} segundos."],
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        // Revoca tokens previos del mismo dispositivo para mantener sesiones limpias
        $deviceName = $credentials['device_name'] ?? 'admin-panel';
        $user->tokens()->where('name', $deviceName)->delete();

        $token = $user->createToken(
            $deviceName,
            ['admin:read', 'admin:write'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 8 * 3600,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ];
    }

    /**
     * Revoca el token actual del usuario autenticado.
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    private function throttleKey(string $email, string $ipAddress): string
    {
        return Str::transliterate(Str::lower($email) . '|' . $ipAddress);
    }
}

