<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps bots off the public membership form.
 *
 *  - A hidden "website" field people never see: bots fill it in.
 *  - A signed time stamp: forms sent within a few seconds of loading, or
 *    posted without loading the page at all, are not from a person.
 *  - Field rules (letters in names, no web links, real phone numbers,
 *    no throwaway email addresses), which people see as normal errors.
 */
class SpamGuard
{
    public const HONEYPOT = 'company_website';
    public const STAMP = 'form_stamp';
    public const MIN_SECONDS = 4;
    public const MAX_HOURS = 12;

    /** Well-known throwaway email services. */
    public const DISPOSABLE_DOMAINS = [
        'merepost.com', 'mailinator.com', 'yopmail.com', 'guerrillamail.com', 'guerrillamail.net', 'sharklasers.com',
        'grr.la', '10minutemail.com', 'temp-mail.org', 'tempmail.com', 'tempmail.net', 'trashmail.com', 'dispostable.com',
        'getnada.com', 'maildrop.cc', 'mohmal.com', 'fakeinbox.com', 'throwawaymail.com', 'emailondeck.com',
        'mintemail.com', 'spamgourmet.com', 'mailnesia.com', 'tempr.email', 'discard.email', 'moakt.com',
        'tmpmail.org', 'tmail.ws', 'mail.tm', 'emlpro.com', 'inboxkitten.com', 'mytemp.email', 'burnermail.io',
    ];

    public static function stamp(?int $time = null): string
    {
        return Crypt::encryptString((string) ($time ?? time()));
    }

    /**
     * Why this request looks automated, or null for a person.
     * 'trap' and 'too_fast' are handled quietly; 'expired' asks the person to send again.
     */
    public static function check(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT))) {
            return 'trap';
        }
        try {
            $started = (int) Crypt::decryptString((string) $request->input(self::STAMP));
        } catch (\Throwable) {
            return 'expired';
        }
        $age = time() - $started;
        if ($age < self::MIN_SECONDS) {
            return 'too_fast';
        }
        if ($age > self::MAX_HOURS * 3600) {
            return 'expired';
        }

        return null;
    }

    public static function record(Request $request, string $form, string $reason): void
    {
        try {
            DB::table('blocked_submissions')->where('created_at', '<', now()->subDays(90))->delete();
            DB::table('blocked_submissions')->insert([
                'form' => $form, 'reason' => $reason, 'ip' => $request->ip(),
                'email' => mb_substr((string) $request->input('email'), 0, 255) ?: null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::info("Blocked {$form} submission ({$reason}) from {$request->ip()}");
        }
    }

    public static function blockedCount(int $days = 30): int
    {
        try {
            return DB::table('blocked_submissions')->where('created_at', '>=', now()->subDays($days))->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    // ── Field checks ─────────────────────────────────────────────────────

    public static function hasLink(?string $text): bool
    {
        return (bool) preg_match('~(https?:|www\.|\b[a-z0-9-]+\.[a-z]{2,}/|\[url|<a\s)~i', (string) $text);
    }

    public static function isDisposableEmail(?string $email): bool
    {
        $domain = strtolower(substr(strrchr((string) $email, '@') ?: '', 1));
        if ($domain === '') {
            return false;
        }
        foreach (self::DISPOSABLE_DOMAINS as $d) {
            if ($domain === $d || str_ends_with($domain, '.' . $d)) {
                return true;
            }
        }

        return false;
    }

    /** A validation rule: no web links. */
    public static function noLinks(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (self::hasLink((string) $value)) {
                $fail('Please remove web links from this field.');
            }
        };
    }

    public static function notDisposable(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (self::isDisposableEmail((string) $value)) {
                $fail('Please use a permanent email address. Temporary inboxes cannot receive our membership documents.');
            }
        };
    }

    /**
     * Reasons an application already received looks like spam
     * (used to flag ones that came in before these checks).
     */
    public static function reasons(Member $m): array
    {
        $reasons = [];
        foreach (['name', 'surname', 'nationality', 'organization', 'residential_address', 'postal_address', 'motivation'] as $f) {
            if (self::hasLink($m->{$f})) {
                $reasons[] = 'web link in ' . str_replace('_', ' ', $f);
            }
        }
        foreach (['name', 'surname'] as $f) {
            if ($m->{$f} && ! preg_match(self::NAME_PATTERN, $m->{$f})) {
                $reasons[] = 'symbols or numbers in ' . $f;
            }
        }
        if ($m->nationality && ! preg_match(self::NATIONALITY_PATTERN, $m->nationality)) {
            $reasons[] = 'nationality is not a word';
        }
        if (self::isDisposableEmail($m->email)) {
            $reasons[] = 'throwaway email address';
        }

        return array_values(array_unique($reasons));
    }

    public static function looksLikeSpam(Member $m): bool
    {
        return $m->status !== 'approved' && self::reasons($m) !== [];
    }

    public const NAME_PATTERN = "/^[\\pL\\pM][\\pL\\pM'’.\\- ]*$/u";
    public const NATIONALITY_PATTERN = "/^[\\pL\\pM][\\pL\\pM'’.\\- ()]*$/u";
    public const PHONE_PATTERN = '/^\+?[0-9][0-9 ()\-]{5,22}$/';
    public const ID_PATTERN = '~^[A-Za-z0-9][A-Za-z0-9 \-/]*$~';
}
