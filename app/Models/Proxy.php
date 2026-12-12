<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member (grantor) appoints another member (holder) to vote for them at a meeting. */
class Proxy extends Model
{
    protected $fillable = ['meeting_id', 'grantor_member_id', 'holder_member_id', 'instructions', 'recorded_by'];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'grantor_member_id');
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'holder_member_id');
    }
}
