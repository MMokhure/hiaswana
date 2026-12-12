<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    /** New accounts can sign in unless switched off. */
    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_active',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function twoFactorDevices()
    {
        return $this->hasMany(TwoFactorDevice::class)->orderBy('created_at')->orderBy('id');
    }

    public function hasTwoFactor(): bool
    {
        if ($this->two_factor_confirmed_at === null) {
            return false;
        }

        return $this->relationLoaded('twoFactorDevices') ? $this->twoFactorDevices->isNotEmpty() : $this->twoFactorDevices()->exists();
    }

    /** Checks a 6-digit code against every linked device; returns the device that made it. */
    public function verifyTwoFactorCode(string $code): ?TwoFactorDevice
    {
        foreach ($this->twoFactorDevices()->get() as $device) {
            if (\App\Support\Totp::verify((string) $device->secret, $code, 'user:' . $this->id)) {
                $device->forceFill(['last_used_at' => now()])->save();

                return $device;
            }
        }

        return null;
    }

    /** Links a new authenticator. The first one turns two-factor on. */
    public function addTwoFactorDevice(string $name, string $secret): TwoFactorDevice
    {
        $device = $this->twoFactorDevices()->create(['name' => $name, 'secret' => $secret]);
        if ($this->two_factor_confirmed_at === null) {
            $this->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $device;
    }

    /** Creates 8 new recovery codes; stores only their hashes and returns the plain codes once. */
    public function regenerateRecoveryCodes(): array
    {
        $codes = collect(range(1, 8))->map(fn () => strtolower(\Illuminate\Support\Str::random(5) . '-' . \Illuminate\Support\Str::random(5)))->all();
        $this->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();

        return $codes;
    }

    /** Uses up a recovery code if it matches. */
    public function useRecoveryCode(string $code): bool
    {
        $hash = hash('sha256', strtolower(trim($code)));
        $codes = $this->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                return true;
            }
        }

        return false;
    }

    public function disableTwoFactor(): void
    {
        $this->twoFactorDevices()->delete();
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    }

    /** Branded reset email instead of Laravel's default notification. */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('admin.password.reset', ['token' => $token, 'email' => $this->email]);
        $minutes = config('auth.passwords.users.expire', 60);

        \App\Support\Notifier::send($this->email, new \App\Mail\NoticeMail(
            subjectLine: 'Reset your HIASWANA admin password',
            greeting: "Hello {$this->name},",
            paragraphs: [
                'We received a request to reset the password for your HIASWANA admin account.',
                "Use the button below to choose a new password. The link expires in {$minutes} minutes and can be used once.",
                'If you did not ask for this, you can ignore this email: your password will not change.',
            ],
            button: ['Choose a new password', $url],
            kind: 'password_reset',
        ));
    }
}
