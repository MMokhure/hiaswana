<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use Illuminate\Http\Request;

/** Public check that a letter on HIASWANA letterhead is genuine. */
class LetterVerificationController extends Controller
{
    public function form()
    {
        return view('letter-verify', ['letter' => null, 'searched' => false]);
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'code'      => ['required', 'string', 'max:20'],
        ]);
        $ref = strtoupper(preg_replace('/\s+/', '', $data['reference']));
        $letter = Letter::where('reference', $ref)->where('status', '!=', 'draft')->first();
        if ($letter && ! hash_equals($letter->checkCode(), strtoupper(trim($data['code'])))) {
            $letter = null;
        }

        return view('letter-verify', ['letter' => $letter, 'searched' => true]);
    }

    public function show(string $token)
    {
        $letter = Letter::where('verification_token', $token)->where('status', '!=', 'draft')->first();

        return view('letter-verify', ['letter' => $letter, 'searched' => true]);
    }
}
