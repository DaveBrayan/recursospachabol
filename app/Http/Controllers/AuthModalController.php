<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthModalController extends Controller
{
    /**
     * Inicia sesión mediante el modal AJAX.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'El formato del correo no es válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $remember = (bool) $request->boolean('remember', true);

        if (!Auth::attempt($credentials, $remember)) {
            return response()->json([
                'ok' => false,
                'message' => 'Correo o contraseña incorrectos.',
                'errors' => [
                    'email' => ['Las credenciales ingresadas no coinciden.'],
                ],
            ], 422);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        return response()->json([
            'ok' => true,
            'message' => '¡Bienvenido de nuevo, ' . $user->name . '!',
            'csrf_token' => csrf_token(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'company' => $user->company,
                'nit' => $user->nit,
            ],
        ]);
    }

    /**
     * Crea una cuenta de cliente mediante el modal AJAX.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'name.required' => 'Ingresa tu nombre completo.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo ya está registrado. Prueba iniciar sesión.',
            'password.required' => 'Crea una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'message' => '¡Cuenta creada con éxito! Bienvenido a Pachabol, ' . $user->name . '.',
            'csrf_token' => csrf_token(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'company' => $user->company,
                'nit' => $user->nit,
            ],
        ], 201);
    }

    /**
     * Cierra la sesión actual.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'message' => 'Sesión cerrada correctamente.',
            'csrf_token' => csrf_token(),
        ]);
    }
}
