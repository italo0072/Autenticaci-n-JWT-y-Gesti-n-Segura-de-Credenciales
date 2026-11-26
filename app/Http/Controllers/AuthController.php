<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $code = config('auth.registration_code');
        if (filled($code) || app()->isProduction()) {
            $provided = $request->input('invitation_code');
            abort_unless(filled($code) && is_string($provided) && hash_equals((string) $code, $provided),
                403, 'Solicita el código de registro a la biblioteca.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'password_confirmation' => ['sometimes', 'required', 'same:password'],
        ]);

        try {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => Hash::make($data['password']),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => ['Este correo ya está registrado.']]);
        }

        return response()->json(['data' => $user->only(['id', 'name', 'email'])], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);
        $guard = Auth::guard('api');
        $token = $guard->attempt($credentials);

        if (! $token) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
        ])->header('Cache-Control', 'no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->only(['id', 'name', 'email'])])
            ->header('Cache-Control', 'no-store');
    }

    public function logout(): Response
    {
        Auth::guard('api')->logout();

        return response()->noContent();
    }
}
