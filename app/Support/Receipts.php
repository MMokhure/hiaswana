<?php

namespace App\Support;

use App\Models\Donation;
use App\Models\MembershipPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class Receipts
{
    /** Next receipt number, shared by membership payments and donations: RCT-2026-00001. */
    public static function nextNumber(): string
    {
        $prefix = 'RCT-' . now()->year . '-';

        $highest = collect(['membership_payments', 'donations'])
            ->flatMap(fn ($t) => DB::table($t)->where('receipt_number', 'like', $prefix . '%')->pluck('receipt_number'))
            ->map(fn ($n) => (int) substr($n, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad($highest + 1, 5, '0', STR_PAD_LEFT);
    }

    public static function pdf(MembershipPayment|Donation $item)
    {
        if ($item instanceof MembershipPayment) {
            $m = $item->member;
            $data = [
                'number'      => $item->receipt_number,
                'date'        => $item->verified_at ?? $item->paid_on ?? now(),
                'paid_on'     => $item->paid_on,
                'from_name'   => $m->full_name,
                'from_extra'  => array_filter([$m->organization, $m->email, $m->membership_number ? 'Membership no. ' . $m->membership_number : null]),
                'description' => 'Membership fee: ' . $m->category
                    . ($item->period_start ? ' (' . $item->period_start->format('d M Y') . ' – ' . $item->period_end->format('d M Y') . ')' : ''),
                'amount'      => (float) $item->amount,
                'currency'    => $item->currency,
                'method'      => $item->methodLabel(),
                'reference'   => $item->reference,
            ];
        } else {
            $data = [
                'number'      => $item->receipt_number,
                'date'        => $item->created_at ?? now(),
                'paid_on'     => $item->received_on,
                'from_name'   => $item->donor_name,
                'from_extra'  => array_filter([$item->organisation, $item->donor_email]),
                'description' => 'Donation' . ($item->purpose ? ': ' . $item->purpose : ''),
                'amount'      => (float) $item->amount,
                'currency'    => $item->currency,
                'method'      => $item->methodLabel(),
                'reference'   => $item->reference,
            ];
        }

        return Pdf::loadView('pdf.receipt', $data + ['logo' => Branding::logoDataUri()])->setPaper('a5', 'portrait');
    }
}
