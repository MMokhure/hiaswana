<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['recipients', 'subject', 'status', 'error', 'source', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string|array $to, ?string $subject, string $status, ?string $source = null, ?string $error = null): void
    {
        try {
            static::create([
                'recipients' => implode(', ', (array) $to),
                'subject'    => $subject ? mb_substr($subject, 0, 250) : null,
                'status'     => $status,
                'error'      => $error ? mb_substr($error, 0, 2000) : null,
                'source'     => $source ? mb_substr($source, 0, 60) : null,
                'user_id'    => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            // The log must never stop an email from going out.
        }
    }

    public function sourceLabel(): string
    {
        return match (true) {
            $this->source === 'compose'   => 'Composed',
            str_starts_with((string) $this->source, 'broadcast') => 'Broadcast',
            $this->source === 'test'      => 'Test',
            str_starts_with((string) $this->source, 'meeting') || str_starts_with((string) $this->source, 'rsvp') => 'Meeting',
            default => 'Automatic',
        };
    }
}
