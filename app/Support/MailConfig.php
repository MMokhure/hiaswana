<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/**
 * Lets admins connect the portal to an SMTP mailbox from Email Settings
 * instead of editing .env. When switched on, these settings replace the
 * MAIL_* values from .env for every email the site sends.
 */
class MailConfig
{
    /** The .env mail settings, kept so they can be restored when the portal SMTP is switched off. */
    private static ?array $original = null;

    public static function portalEnabled(): bool
    {
        return setting('mail_enabled', '0') === '1' && setting('mail_host') !== '';
    }

    public static function password(): ?string
    {
        $stored = setting('mail_password');
        if ($stored === '') {
            return null;
        }
        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable $e) {
            return null; // APP_KEY changed: the password must be entered again.
        }
    }

    public static function apply(): void
    {
        self::$original ??= ['default' => config('mail.default'), 'from' => config('mail.from'), 'smtp' => config('mail.mailers.smtp')];
        try {
            if (! self::portalEnabled()) {
                return;
            }
            $enc = setting('mail_encryption', 'tls');
            $username = setting('mail_username') ?: null;

            config([
                'mail.default'      => 'smtp',
                'mail.mailers.smtp' => [
                    'transport'   => 'smtp',
                    'scheme'      => $enc === 'ssl' ? 'smtps' : 'smtp',
                    'host'        => setting('mail_host'),
                    'port'        => (int) (setting('mail_port') ?: ($enc === 'ssl' ? 465 : 587)),
                    'username'    => $username,
                    'password'    => self::password(),
                    'timeout'     => 20,
                    'auto_tls'    => $enc !== 'none',
                    'require_tls' => $enc === 'tls',
                ],
                'mail.from' => [
                    'address' => setting('mail_from_address') ?: $username ?: config('mail.from.address'),
                    'name'    => setting('mail_from_name') ?: config('mail.from.name'),
                ],
            ]);
        } catch (\Throwable $e) {
            // Settings table missing (fresh install): keep the .env mailer.
        }
    }

    /** Re-read the settings in the current request (after saving them). */
    public static function reload(): void
    {
        if (self::$original) {
            config(['mail.default' => self::$original['default'], 'mail.from' => self::$original['from'], 'mail.mailers.smtp' => self::$original['smtp']]);
        }
        self::apply();
        app('mail.manager')->forgetMailers();
        Mail::clearResolvedInstances();
    }

    /** A short human description of where email goes right now. */
    public static function describe(): string
    {
        $default = config('mail.default');
        if (self::portalEnabled()) {
            return 'SMTP ' . setting('mail_host') . ':' . config('mail.mailers.smtp.port') . ' (Email Settings)';
        }
        if (in_array($default, ['log', 'array'], true)) {
            return "Not connected: emails are only written to the log (MAIL_MAILER={$default})";
        }

        return strtoupper((string) $default) . ' from the .env file' . ($default === 'smtp' ? ' (' . config('mail.mailers.smtp.host') . ')' : '');
    }

    public static function connected(): bool
    {
        return self::portalEnabled() || ! in_array(config('mail.default'), ['log', 'array', null], true);
    }
}
