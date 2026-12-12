<?php

namespace App\Http\Controllers;

use App\Mail\RsvpConfirmationMail;
use App\Models\Ballot;
use App\Models\Meeting;
use App\Models\MeetingInvitation;
use App\Models\Member;
use App\Support\Voting;
use App\Support\Qr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RsvpController extends Controller
{
    public function show(string $token)
    {
        $invitation = MeetingInvitation::with('meeting', 'member')->where('token', $token)->firstOrFail();

        $meeting = $invitation->meeting;
        $ballots = $meeting->ballots()->with('options')->where('status', 'open')->where('allow_online', true)->get()
            ->map(fn (Ballot $b) => ['ballot' => $b, 'voters' => Voting::votersFor($b, $invitation->member)]);

        return view('rsvp', [
            'invitation' => $invitation,
            'meeting'    => $meeting,
            'ballots'    => $ballots,
            'canVote'    => $meeting->canVote($invitation->member),
            'proxiesFor' => $meeting->proxies()->with('grantor')->where('holder_member_id', $invitation->member_id)->get()->pluck('grantor')->filter(),
            'qr'         => $invitation->rsvp_status === 'attending' ? Qr::dataUri($invitation->rsvpUrl()) : null,
        ]);
    }

    public function vote(Request $request, string $token, Ballot $ballot)
    {
        $invitation = MeetingInvitation::with('meeting', 'member')->where('token', $token)->firstOrFail();
        abort_unless($ballot->meeting_id === $invitation->meeting_id, 404);

        $data = $request->validate([
            'for'       => ['required', 'integer'],
            'options'   => ['required', 'array', 'min:1'],
            'options.*' => ['integer'],
        ], ['options.required' => 'Please choose an option.']);

        $for = Member::findOrFail($data['for']);
        Voting::cast($ballot, $invitation->member, $for, $data['options']);

        return redirect()->to(route('rsvp.show', $token) . '#voting')->with('success', 'Vote recorded'
            . ($for->id === $invitation->member_id ? '' : ' for ' . $for->full_name) . ' on "' . $ballot->title . '". Your vote is secret.');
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
