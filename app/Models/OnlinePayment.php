<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlinePayment extends Model
{
    protected $fillable = [
        'reference', 'pay_request_id', 'purpose', 'member_id', 'payer_name', 'payer_email', 'membership_number',
        'amount', 'currency', 'status', 'transaction_id', 'result_desc', 'gateway_data',
        'membership_payment_id', 'donation_id', 'completed_at',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'gateway_data' => 'array',
        'completed_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function membershipPayment(): BelongsTo
    {
        return $this->belongsTo(MembershipPayment::class);
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }
}
