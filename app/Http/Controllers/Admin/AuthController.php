<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    private const FAILED = 'The provided credentials do not match our records.';

    public function showLogin()
    {
        if (Auth::check() && Auth::user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->is_admin) {
            return back()->withInput($request->only('email'))->withErrors(['email' => self::FAILED]);
        }
        if (! $user->is_active) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This account has been deactivated. Ask another administrator to reactivate it.']);
        }

        if ($user->hasTwoFactor()) {
            // Password is right; the session only remembers who is half-way logged in.
            $request->session()->put('2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp]);
            return redirect()->route('admin.two-factor');
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
    }

    public function showTwoFactor(Request $request)
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login');
        }
        return view('admin.auth.two-factor');
    }

    public function twoFactor(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Your sign-in took too long. Please start again.']);
        }

        $data = $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:40']]);

        $ok = filled($data['recovery_code'] ?? null)
            ? $user->useRecoveryCode($data['recovery_code'])
            : Totp::verify((string) $user->two_factor_secret, (string) ($data['code'] ?? ''), 'user:' . $user->id);

        if (! $ok) {
            return back()->withErrors(['code' => 'That code is not valid. Check the time on your phone, or use a recovery code.']);
        }

        $remember = (bool) $request->session()->pull('2fa')['remember'];
        $response = $this->completeLogin($request, $user, $remember);

        if (filled($data['recovery_code'] ?? null)) {
            $left = count($user->fresh()->two_factor_recovery_codes ?? []);
            session()->flash('error', "You signed in with a recovery code. {$left} left. Create new codes under My Account if you are running low.");
        }

        return $response;
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    // ── Password reset ──────────────────────────────────────────────────────

    public function showForgot()
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->email)->where('is_admin', true)->where('is_active', true)->first();
        if ($user) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        // Same answer either way, so the form can't be used to discover accounts.
        return back()->with('status', 'If that email belongs to an admin account, a reset link is on its way. Check your inbox (and spam folder).');
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('status', 'Your password has been changed. You can sign in now.')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('2fa');
        if (! $pending || now()->timestamp - $pending['at'] > 600) {
            return null;
        }
        $user = User::find($pending['id']);

        return $user && $user->is_active && $user->is_admin && $user->hasTwoFactor() ? $user : null;
    }

    private function completeLogin(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }
}
