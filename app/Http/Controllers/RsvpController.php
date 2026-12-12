<?php

namespace App\Http\Controllers;

use App\Mail\RsvpConfirmationMail;
use App\Models\MeetingInvitation;
use App\Support\Qr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RsvpController extends Controller
{
    public function show(string $token)
    {
        $invitation = MeetingInvitation::with('meeting', 'member')->where('token', $token)->firstOrFail();

        return view('rsvp', [
            'invitation' => $invitation,
            'meeting'    => $invitation->meeting,
            'qr'         => $invitation->rsvp_status === 'attending' ? Qr::dataUri($invitation->rsvpUrl()) : null,
        ]);
    }

    public function update(Request $request, string $token)
    {
        $invitation = MeetingInvitation::with('meeting', 'member')->where('token', $token)->firstOrFail();

        if (! $invitation->meeting->rsvpOpen()) {
            return back()->withErrors(['rsvp' => 'Replies for this meeting are closed. Please contact the secretariat.']);
        }

        $data = $request->validate([
            'rsvp_status' => ['required', 'in:attending,declined'],
            'rsvp_note'   => ['nullable', 'string', 'max:500'],
        ]);

        $wasAttending = $invitation->rsvp_status === 'attending';
        $invitation->update($data + ['rsvp_at' => now()]);

        if ($data['rsvp_status'] === 'attending' && ! $wasAttending) {
            try {
                Mail::to($invitation->member->email)->send(new RsvpConfirmationMail($invitation));
            } catch (\Throwable $e) {
                Log::warning('RSVP confirmation email failed', ['invitation' => $invitation->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->route('rsvp.show', $token)->with('success', $data['rsvp_status'] === 'attending'
            ? 'Thank you, your attendance is confirmed. Your entry pass is below and has been emailed to you.'
            : 'Thank you, we have recorded that you will not attend.');
    }
}
