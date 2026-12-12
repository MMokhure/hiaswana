<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One authenticator app (on a phone, tablet or password manager) linked to an admin account. */
class TwoFactorDevice extends Model
{
    protected $fillable = ['name', 'secret', 'last_used_at'];

    protected $hidden = ['secret'];

    protected $casts = [
        'secret'       => 'encrypted',
        'last_used_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
}
