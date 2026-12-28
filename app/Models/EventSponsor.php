<?php

namespace App\Models;

use App\Support\SiteImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventSponsor extends Model
{
    /** In the order they are shown. */
    public const LEVELS = [
        'platinum' => 'Platinum sponsor',
        'gold'     => 'Gold sponsor',
        'silver'   => 'Silver sponsor',
        'bronze'   => 'Bronze sponsor',
        'sponsor'  => 'Sponsor',
        'partner'  => 'Partner',
    ];

    protected $fillable = ['event_id', 'name', 'level', 'logo'];

    protected static function booted(): void
    {
        static::deleted(fn (EventSponsor $sponsor) => SiteImage::delete($sponsor->logo));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? 'Sponsor';
    }

    public function logoUrl(): ?string
    {
        return SiteImage::url($this->logo);
    }
}
