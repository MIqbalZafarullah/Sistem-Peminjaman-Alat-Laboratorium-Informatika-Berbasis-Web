<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthenticationController extends Controller
{
    /**
     * Show login form metadata or view for web requests.
     */
    public function showLoginForm(Request $request): Response
    {
        return $this->respondViewOrJson($request, 'auth.login', [], 'Halaman login.');
    }

    /**
     * Authenticate user via session (web) or Sanctum token (API).
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): Response
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if ($request->is('api/*')) {
            $user = User::where('email', $credentials['email'])->first();

            if (! $user || ! Hash::check($credentials['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Email atau password tidak sesuai.'],
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'token_type' => 'Bearer',
                ],
            ]);
        }

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password tidak sesuai.'],
            ]);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var User $user */
        $user = Auth::user();
        $redirectRoute = $user->isAdmin() ? 'admin.loans.index' : 'equipments.index';

        return $this->respondAction(
            $request,
            $redirectRoute,
            'Login berhasil.',
            ['user' => $user]
        );
    }

    /**
     * Show registration form metadata or view for web requests.
     */
    public function showRegisterForm(Request $request): Response
    {
        return $this->respondViewOrJson($request, 'auth.register', [], 'Halaman registrasi.');
    }

    /**
     * Register a new mahasiswa account (role is always enforced server-side).
     */
    public function register(RegisterRequest $request): Response
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'npm_or_nip' => $validated['npm_or_nip'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_MAHASISWA,
        ]);

        if ($request->is('api/*')) {
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Registrasi berhasil.',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'token_type' => 'Bearer',
                ],
            ], 201);
        }

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->respondAction(
            $request,
            'equipments.index',
            'Registrasi berhasil.',
            ['user' => $user],
            201
        );
    }

    /**
     * Log out the authenticated user from session or revoke current API token.
     */
    public function logout(Request $request): Response
    {
        if ($request->is('api/*')) {
            $request->user()?->currentAccessToken()?->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil.',
                'data' => null,
            ]);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->respondAction($request, 'login', 'Logout berhasil.');
    }

    /**
     * Return the currently authenticated user's profile.
     */
    public function me(Request $request): Response
    {
        return response()->json([
            'success' => true,
            'message' => 'Profil pengguna saat ini.',
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }
}
