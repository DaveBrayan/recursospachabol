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
            'user' => $this->serializeUser($user),
        ]);
    }

    /**
     * Normaliza un nombre de usuario para detectar coincidencias exactas o similares (puntos/guiones/mayúsculas).
     */
    protected function canonicalUsername(string $username): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($username)));
    }

    protected function findSimilarUsername(string $username): ?User
    {
        $clean = mb_strtolower(trim($username));
        $canonical = $this->canonicalUsername($clean);
        if ($canonical === '') {
            return null;
        }

        return User::query()
            ->whereNotNull('username')
            ->get(['id', 'username'])
            ->first(function (User $u) use ($clean, $canonical) {
                $existing = mb_strtolower((string) $u->username);
                return $existing === $clean || $this->canonicalUsername($existing) === $canonical;
            });
    }

    protected function serializeUser(User $user): array
    {
        $parts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];

        return [
            'name' => $user->name,
            'username' => $user->username,
            'first_name' => $user->first_name ?: ($parts[0] ?? ''),
            'last_name' => $user->last_name ?: ($parts[1] ?? ''),
            'email' => $user->email,
            'phone' => $user->phone,
            'company' => $user->company,
            'nit' => $user->nit,
            'doc_type' => $user->doc_type ?: '1',
            'doc_complement' => $user->doc_complement ?: '',
        ];
    }

    /**
     * Verifica disponibilidad en tiempo real de usuario (incluyendo similares) y correo único.
     */
    public function checkAvailability(Request $request): JsonResponse
    {
        $username = trim((string) $request->input('username', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $currentUserId = Auth::id();

        $usernameAvailable = true;
        $usernameMsg = '';
        if ($username !== '') {
            if (!preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $username)) {
                $usernameAvailable = false;
                $usernameMsg = 'Usa entre 3 y 40 caracteres (letras, números, punto, guion o _).';
            } elseif ($this->findSimilarUsername($username)) {
                $usernameAvailable = false;
                $usernameMsg = 'Ya existe un usuario igual o muy similar. Elige otro.';
            } else {
                $usernameMsg = 'Nombre de usuario disponible.';
            }
        }

        $emailAvailable = true;
        $emailMsg = '';
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emailAvailable = false;
                $emailMsg = 'Ingresa un correo electrónico válido.';
            } else {
                $existsEmail = User::whereRaw('LOWER(email) = ?', [$email])
                    ->when($currentUserId, fn($q) => $q->where('id', '!=', $currentUserId))
                    ->exists();
                if ($existsEmail) {
                    $emailAvailable = false;
                    $emailMsg = 'Este correo ya está registrado en otra cuenta.';
                } else {
                    $emailMsg = 'Correo disponible.';
                }
            }
        }

        return response()->json([
            'ok' => true,
            'username_available' => $usernameAvailable,
            'username_message' => $usernameMsg,
            'email_available' => $emailAvailable,
            'email_message' => $emailMsg,
        ]);
    }

    /**
     * Crea una cuenta de cliente mediante el modal AJAX.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'username.required' => 'Crea un nombre de usuario.',
            'username.min' => 'El usuario debe tener al menos 3 caracteres.',
            'username.regex' => 'El usuario solo puede contener letras, números, punto (.), guion (-) o guion bajo (_).',
            'name.required' => 'Ingresa tu nombre completo.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Crea una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $username = mb_strtolower(trim($validated['username']));
        $email = mb_strtolower(trim($validated['email']));

        if ($this->findSimilarUsername($username)) {
            return response()->json([
                'ok' => false,
                'message' => 'Ya existe un nombre de usuario igual o similar. Elige otro distinto.',
                'errors' => [
                    'username' => ['Ya existe un nombre de usuario igual o similar. Elige otro.'],
                ],
            ], 422);
        }

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Este correo ya está registrado. Prueba iniciar sesión o usa otro correo.',
                'errors' => [
                    'email' => ['Este correo ya está registrado. Prueba iniciar sesión.'],
                ],
            ], 422);
        }

        $parts = preg_split('/\s+/', trim($validated['name']), 2) ?: [];
        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'first_name' => $parts[0] ?? trim($validated['name']),
            'last_name' => $parts[1] ?? '',
            'email' => $email,
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'message' => '¡Cuenta creada con éxito! Bienvenido a Pachabol, ' . $user->name . '.',
            'csrf_token' => csrf_token(),
            'user' => $this->serializeUser($user),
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
