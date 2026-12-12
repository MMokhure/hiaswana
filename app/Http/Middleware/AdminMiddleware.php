<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_admin) {
            return redirect()->route('admin.login');
        }

        // A deactivated account is signed out on its next request.
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('admin.login')->withErrors(['email' => 'This account has been deactivated.']);
        }

        // When 2FA is required, admins without it can only reach their account page to set it up.
        if (setting('require_2fa', '0') === '1' && ! $user->hasTwoFactor()
            && ! $request->routeIs('admin.account*', 'admin.logout')) {
            return redirect()->route('admin.account')->with('error', 'Two-factor authentication is required for all admins. Please set it up to continue.');
        }

        return $next($request);
    }
}
