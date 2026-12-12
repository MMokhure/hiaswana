<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPayment extends Model
{
    public const METHODS = [
        'bank_transfer'  => 'Bank transfer',
        'online_gateway' => 'Online payment (card)',
        'mobile_money'   => 'Mobile money',
        'cash'           => 'Cash',
    ];

    protected $fillable = [
        'member_id',
        'amount',
        'currency',
        'reference',
        'receipt_number',
        'payment_method',
        'source',
        'paid_on',
        'payment_proof',
        'period_start',
        'period_end',
        'status',
        'verified_at',
        'verified_by',
        'notes',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'paid_on'      => 'date',
        'period_start' => 'date',
        'period_end'   => 'date',
        'verified_at'  => 'datetime',
    ];

    public function methodLabel(): string
    {
        return self::METHODS[$this->payment_method] ?? ($this->payment_method ?: '—');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function scopeVerified($q)
    {
        return $q->where('status', 'verified');
    }
}
