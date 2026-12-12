<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users'      => User::where('is_admin', true)->with('twoFactorDevices')->orderByDesc('is_active')->orderBy('name')->get(),
            'require2fa' => setting('require_2fa', '0') === '1',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            // No password given: a random one is set and the user picks their own from the emailed link.
            'password'  => $data['password'] ?? Str::random(40),
            'is_admin'  => true,
            'is_active' => true,
        ]);

        if (empty($data['password'])) {
            Password::broker()->sendResetLink(['email' => $user->email]);
            return back()->with('success', "Account created. {$user->email} has been emailed a link to set their password.");
        }

        return back()->with('success', "Account created for {$user->email}.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);
        $user->update($data);

        return back()->with('success', 'Account updated.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }
        if ($user->is_active && $this->activeAdmins() <= 1) {
            return back()->withErrors(['user' => 'At least one active admin is needed.']);
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->name . ($user->is_active ? ' can sign in again.' : ' has been deactivated and signed out.'));
    }

    public function sendReset(User $user)
    {
        if (! $user->is_active) {
            return back()->withErrors(['user' => 'Reactivate the account before sending a reset link.']);
        }
        Password::broker()->sendResetLink(['email' => $user->email]);

        return back()->with('success', "Password reset link sent to {$user->email}.");
    }

    public function resetTwoFactor(Request $request, User $user)
    {
        $user->disableTwoFactor();

        return back()->with('success', "Two-factor authentication was reset for {$user->name}. They will set it up again"
            . (setting('require_2fa', '0') === '1' ? ' at their next sign-in.' : ' from My Account.'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        if ($user->is_active && $this->activeAdmins() <= 1) {
            return back()->withErrors(['user' => 'At least one active admin is needed.']);
        }
        $user->delete();

        return back()->with('success', 'Account deleted.');
    }

    public function security(Request $request)
    {
        $on = $request->boolean('require_2fa');
        if ($on && ! $request->user()->hasTwoFactor()) {
            return back()->withErrors(['user' => 'Turn on two-factor authentication for your own account first, so you are not locked out.']);
        }
        Setting::updateOrCreate(['key' => 'require_2fa'], [
            'value' => $on ? '1' : '0', 'group' => 'security', 'label' => 'Require two-factor authentication for all admins', 'type' => 'checkbox',
        ]);
        Cache::forget('site_settings');

        return back()->with('success', $on
            ? 'Two-factor authentication is now required. Admins without it will be asked to set it up at their next page view.'
            : 'Two-factor authentication is now optional.');
    }

    private function activeAdmins(): int
    {
        return User::where('is_admin', true)->where('is_active', true)->count();
    }
}
