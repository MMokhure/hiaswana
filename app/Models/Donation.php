<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    protected $fillable = [
        'member_id', 'donor_name', 'donor_email', 'donor_phone', 'organisation', 'amount', 'currency',
        'payment_method', 'source', 'reference', 'purpose', 'received_on', 'receipt_number', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'received_on' => 'date',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        return MembershipPayment::METHODS[$this->payment_method] ?? ($this->payment_method ?: '—');
    }
}
