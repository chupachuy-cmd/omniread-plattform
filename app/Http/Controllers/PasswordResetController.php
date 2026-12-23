<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    /**
     * Display the password reset request form.
     */
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the given email address.
     */
    public function email(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', $this->message($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => $this->message($status)]);
    }

    /**
     * Display the password reset form for a valid token.
     */
    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    /**
     * Reset the user's password using a valid token.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', $this->message($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => $this->message($status)]);
    }

    /**
     * Translate the password broker status into a Spanish message.
     */
    private function message(string $status): string
    {
        return match ($status) {
            Password::RESET_LINK_SENT => 'Te enviamos un enlace para restablecer tu contraseña.',
            Password::PASSWORD_RESET => 'Tu contraseña se actualizó correctamente. Inicia sesión.',
            Password::INVALID_TOKEN => 'El enlace de restablecimiento no es válido o expiró.',
            Password::INVALID_USER => 'No encontramos una cuenta con ese correo electrónico.',
            Password::RESET_THROTTLED => 'Espera un momento antes de solicitar otro enlace.',
            default => 'No fue posible restablecer la contraseña.',
        };
    }
}
