<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorDevice;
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

        // A fresh secret is kept in the session until the user proves they scanned it.
        // The same set-up box adds the first device or another one.
        $secret = $request->session()->get('2fa_setup_secret') ?? Totp::generateSecret();
        $request->session()->put('2fa_setup_secret', $secret);
        $setup = ['secret' => trim(chunk_split($secret, 4, ' ')), 'qr' => Qr::dataUri(Totp::uri($secret, $user->email), 5)];

        return view('admin.account', [
            'user'          => $user,
            'setup'         => $setup,
            'devices'       => $user->twoFactorDevices()->get(),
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

    /** Links an authenticator app: the first one turns two-factor on, later ones add another device. */
    public function enableTwoFactor(Request $request)
    {
        $user = $request->user();
        $adding = $user->hasTwoFactor();
        $request->validate([
            'code'        => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:60'],
            // Adding another device to an account that already has two-factor needs the password.
            'password'    => $adding ? ['required', 'current_password'] : ['nullable'],
        ], ['password.current_password' => 'That password is not correct.']);
        $secret = $request->session()->get('2fa_setup_secret');

        if (! $secret || ! Totp::verify($secret, $request->code, 'setup:' . $user->id)) {
            return back()->withErrors(['code' => 'That code did not match. Make sure you scanned the latest QR code and that the device\'s time is set automatically.'])
                ->with('open_add_device', $adding);
        }

        $name = trim((string) $request->device_name) ?: ($adding ? 'Device ' . ($user->twoFactorDevices()->count() + 1) : 'My phone');
        $user->addTwoFactorDevice($name, $secret);
        $request->session()->forget('2fa_setup_secret');

        if ($adding) {
            return back()->with('success', "“{$name}” added. You can now sign in with a code from any of your linked devices.");
        }
        $codes = $user->regenerateRecoveryCodes();

        return back()->with('success', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    /** Unlink one device, e.g. a lost or replaced phone. */
    public function removeDevice(Request $request, TwoFactorDevice $device)
    {
        $user = $request->user();
        abort_unless($device->user_id === $user->id, 404);
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'That password is not correct.']);

        if ($user->twoFactorDevices()->count() <= 1) {
            if (setting('require_2fa', '0') === '1') {
                return back()->withErrors(['password' => 'This is your only device and two-factor is required for admins. Add another device first, then remove this one.']);
            }
            $user->disableTwoFactor();

            return back()->with('success', "“{$device->name}” removed. It was your only device, so two-factor authentication is now off.");
        }
        $device->delete();

        return back()->with('success', "“{$device->name}” removed. Its codes no longer work.");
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
