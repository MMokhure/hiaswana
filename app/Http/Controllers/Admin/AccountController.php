<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Qr;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $setup = null;

        if (! $user->hasTwoFactor()) {
            // A fresh secret is kept in the session until the user proves they scanned it.
            $secret = $request->session()->get('2fa_setup_secret') ?? Totp::generateSecret();
            $request->session()->put('2fa_setup_secret', $secret);
            $uri = Totp::uri($secret, $user->email);
            $setup = ['secret' => trim(chunk_split($secret, 4, ' ')), 'qr' => Qr::dataUri($uri, 5)];
        }

        return view('admin.account', [
            'user'          => $user,
            'setup'         => $setup,
            'recoveryCodes' => session('recovery_codes'),
            'codesLeft'     => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);
        $user->update($data);

        return back()->with('success', 'Your details were updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $request->password]);
        // Signs out any other browser where this account was logged in.
        Auth::logoutOtherDevices($request->password);

        return back()->with('success', 'Password changed. Other devices have been signed out.');
    }

    public function enableTwoFactor(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $secret = $request->session()->get('2fa_setup_secret');
        $user = $request->user();

        if (! $secret || ! Totp::verify($secret, $request->code, 'user:' . $user->id)) {
            return back()->withErrors(['code' => 'That code did not match. Make sure you scanned the latest QR code and that your phone\'s time is set automatically.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $codes = $user->regenerateRecoveryCodes();
        $request->session()->forget('2fa_setup_secret');

        return back()->with('success', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    public function regenerateCodes(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $codes = $request->user()->regenerateRecoveryCodes();

        return back()->with('success', 'New recovery codes created. The old ones no longer work.')->with('recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        if (setting('require_2fa', '0') === '1') {
            return back()->withErrors(['password' => 'Two-factor authentication is required for all admins, so it cannot be turned off.']);
        }
        $request->user()->disableTwoFactor();

        return back()->with('success', 'Two-factor authentication is off.');
    }
}
