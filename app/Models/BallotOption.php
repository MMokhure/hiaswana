<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BallotOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['ballot_id', 'label', 'sort_order', 'manual_votes'];

    public function ballot(): BelongsTo
    {
        return $this->belongsTo(Ballot::class);
    }
}
