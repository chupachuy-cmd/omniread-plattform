<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Display the login form.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate an existing OmniRead Studio user.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Las credenciales ingresadas no coinciden con nuestros registros.',
                ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('books.index'));
    }

    /**
     * Display the client registration form.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new client account (author_simple or publisher).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_CLIENT,
            'client_type' => $validated['client_type'],
            'organization_name' => $validated['client_type'] === User::CLIENT_TYPE_PUBLISHER
                ? ($validated['organization_name'] ?? null)
                : null,
            'country_code' => $validated['country_code'] ?? null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('books.index')
            ->with('status', 'Bienvenido a OmniRead Studio. Tu cuenta ha sido creada.');
    }

    /**
     * Log the user out and invalidate the session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Has cerrado sesión correctamente.');
    }
}
