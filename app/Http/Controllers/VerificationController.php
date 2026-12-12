<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function form()
    {
        return view('verify', ['member' => null, 'searched' => false]);
    }

    /** Lookup needs both the number and surname so names can't be harvested by number. */
    public function lookup(Request $request)
    {
        $data = $request->validate([
            'membership_number' => ['required', 'string', 'max:30'],
            'surname'           => ['required', 'string', 'max:255'],
        ]);

        $member = Member::approved()
            ->where('membership_number', Member::normalizeNumber($data['membership_number']))
            ->get()
            ->first(fn (Member $m) => mb_strtolower(trim((string) $m->surname)) === mb_strtolower(trim($data['surname']))
                                   || mb_strtolower(trim($m->name)) === mb_strtolower(trim($data['surname'])));

        return view('verify', ['member' => $member, 'searched' => true]);
    }

    /** Target of the QR code on cards and letters. */
    public function show(string $token)
    {
        $member = Member::approved()->where('verification_token', $token)->first();

        return view('verify', ['member' => $member, 'searched' => true]);
    }
}
