<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MeetingInvitationMail;
use App\Models\Meeting;
use App\Models\MeetingInvitation;
use App\Models\Member;
use App\Support\Branding;
use App\Support\Qr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MeetingController extends Controller
{
    public function index()
    {
        $meetings = Meeting::withCount([
            'invitations',
            'invitations as attending_count'  => fn ($q) => $q->where('rsvp_status', 'attending'),
            'invitations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
        ])->orderByDesc('starts_at')->paginate(20);

        return view('admin.meetings.index', compact('meetings'));
    }

    public function create()
    {
        return view('admin.meetings.form', ['meeting' => new Meeting(['type' => 'agm', 'status' => 'open'])]);
    }

    public function store(Request $request)
    {
        $meeting = Meeting::create($this->validated($request));
        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Meeting created. Next, invite members.');
    }

    public function edit(Meeting $meeting)
    {
        return view('admin.meetings.form', compact('meeting'));
    }

    public function update(Request $request, Meeting $meeting)
    {
        $meeting->update($this->validated($request));
        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Meeting updated.');
    }

    public function destroy(Meeting $meeting)
    {
        $meeting->delete();
        return redirect()->route('admin.meetings.index')->with('success', 'Meeting deleted.');
    }

    public function show(Request $request, Meeting $meeting)
    {
        $filter = $request->get('filter', 'all');
        $search = $request->get('search');

        $query = $meeting->invitations()->with('member', 'checker')
            ->join('members', 'members.id', '=', 'meeting_invitations.member_id')
            ->select('meeting_invitations.*')
            ->orderBy('members.name')->orderBy('members.surname');

        match ($filter) {
            'attending', 'declined', 'pending' => $query->where('rsvp_status', $filter),
            'checked_in' => $query->whereNotNull('checked_in_at'),
            default      => null,
        };
        if ($search) {
            $query->where(fn ($q) => $q->where('members.name', 'like', "%{$search}%")
                ->orWhere('members.surname', 'like', "%{$search}%")
                ->orWhere('members.membership_number', 'like', "%{$search}%")
                ->orWhere('members.email', 'like', "%{$search}%"));
        }

        $invitations = $query->paginate(50)->withQueryString();
        $stats       = $meeting->stats();
        $audienceCounts = collect(Member::AUDIENCES)->keys()
            ->mapWithKeys(fn ($a) => [$a => Member::audience($a)->whereNotIn('id', $meeting->invitations()->select('member_id'))->count()])
            ->all();

        return view('admin.meetings.show', compact('meeting', 'invitations', 'stats', 'filter', 'search', 'audienceCounts'));
    }

    /** Invite every member in an audience who hasn't been invited yet, and email them. */
    public function invite(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'audience'   => ['required', 'in:' . implode(',', array_keys(Member::AUDIENCES))],
            'send_email' => ['nullable', 'boolean'],
        ]);

        $members = Member::audience($data['audience'])
            ->whereNotIn('id', $meeting->invitations()->select('member_id'))
            ->get();

        $sent = 0;
        $failed = 0;
        foreach ($members as $member) {
            $invitation = $meeting->invitations()->create(['member_id' => $member->id]);
            if ($request->boolean('send_email')) {
                $this->sendInvitation($invitation) ? $sent++ : $failed++;
            }
        }

        $msg = "{$members->count()} member(s) invited";
        $msg .= $request->boolean('send_email') ? ", {$sent} email(s) sent" . ($failed ? ", {$failed} failed" : '') . '.' : ' (no emails sent).';

        return back()->with('success', $msg);
    }

    public function resend(Meeting $meeting, MeetingInvitation $invitation)
    {
        abort_unless($invitation->meeting_id === $meeting->id, 404);

        return $this->sendInvitation($invitation)
            ? back()->with('success', 'Invitation sent to ' . $invitation->member->email . '.')
            : back()->withErrors(['email' => 'The invitation email could not be sent. Check the mail settings.']);
    }

    /** Record a reply received by phone or in person. */
    public function setRsvp(Request $request, Meeting $meeting, MeetingInvitation $invitation)
    {
        abort_unless($invitation->meeting_id === $meeting->id, 404);
        $data = $request->validate(['rsvp_status' => ['required', 'in:attending,declined,pending']]);

        $invitation->update($data + ['rsvp_at' => $data['rsvp_status'] === 'pending' ? null : now()]);

        return back()->with('success', 'Reply updated for ' . $invitation->member->full_name . '.');
    }

    public function toggleCheckIn(Request $request, Meeting $meeting, MeetingInvitation $invitation)
    {
        abort_unless($invitation->meeting_id === $meeting->id, 404);

        if ($invitation->checked_in_at) {
            $invitation->update(['checked_in_at' => null, 'checked_in_by' => null]);
            return back()->with('success', $invitation->member->full_name . ' check-in undone.');
        }

        $this->checkIn($invitation, $request->user()?->id);
        return back()->with('success', $invitation->member->full_name . ' checked in.');
    }

    public function desk(Meeting $meeting)
    {
        $recent = $meeting->invitations()->with('member')->whereNotNull('checked_in_at')
            ->latest('checked_in_at')->limit(15)->get();

        return view('admin.meetings.desk', ['meeting' => $meeting, 'recent' => $recent, 'stats' => $meeting->stats()]);
    }

    /**
     * Check in from the desk: accepts a scanned entry-pass QR (the RSVP URL),
     * the 8-character code printed under it, or a membership number.
     */
    public function scan(Request $request, Meeting $meeting)
    {
        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:255']])['code']);

        if (preg_match('~/rsvp/([A-Za-z0-9]{20,40})~', $code, $m)) {
            $code = $m[1];
        }

        $invitations = $meeting->invitations()->with('member');
        $invitation = (clone $invitations)->where('token', $code)->first()
            ?? (strlen($code) === 8 ? (clone $invitations)->whereRaw('upper(substr(token, 1, 8)) = ?', [strtoupper($code)])->first() : null)
            ?? (clone $invitations)->whereHas('member', fn ($q) => $q->where('membership_number', Member::normalizeNumber($code)))->first();

        if (! $invitation) {
            $member = Member::where('membership_number', Member::normalizeNumber($code))->first();
            return back()->with('scan', [
                'result'  => 'error',
                'message' => $member
                    ? "{$member->full_name} ({$member->membership_number}) is not on the invitation list for this meeting."
                    : 'No invitation matches that code.',
            ]);
        }

        if ($invitation->checked_in_at) {
            return back()->with('scan', [
                'result'  => 'warning',
                'message' => "{$invitation->member->full_name} was already checked in at {$invitation->checked_in_at->format('H:i')}.",
                'member'  => $this->scanMember($invitation),
            ]);
        }

        $this->checkIn($invitation, $request->user()?->id);

        return back()->with('scan', [
            'result'  => 'success',
            'message' => "{$invitation->member->full_name} checked in.",
            'member'  => $this->scanMember($invitation),
        ]);
    }

    public function badges(Request $request, Meeting $meeting)
    {
        $which = $request->get('which', 'attending');
        $query = $meeting->invitations()->with('member');
        match ($which) {
            'checked_in' => $query->whereNotNull('checked_in_at'),
            'all'        => null,
            default      => $query->where('rsvp_status', 'attending'),
        };
        $invitations = $query->get()->sortBy(fn ($i) => mb_strtolower($i->member->name . ' ' . $i->member->surname))->values();

        return Pdf::loadView('pdf.badges', [
            'meeting'     => $meeting,
            'invitations' => $invitations,
            'logo'        => Branding::logoDataUri(),
            'qrs'         => $invitations->mapWithKeys(fn ($i) => [$i->id => Qr::dataUri($i->rsvpUrl(), 4)]),
        ])->setPaper('a4')->download('badges-' . str($meeting->title)->slug() . '.pdf');
    }

    public function attendance(Meeting $meeting)
    {
        $invitations = $meeting->invitations()->with('member')->get()
            ->sortBy(fn ($i) => mb_strtolower($i->member->name . ' ' . $i->member->surname))->values();

        return Pdf::loadView('pdf.attendance', [
            'meeting'     => $meeting,
            'invitations' => $invitations,
            'stats'       => $meeting->stats(),
            'logo'        => Branding::logoDataUri(),
        ])->setPaper('a4')->download('attendance-' . str($meeting->title)->slug() . '.pdf');
    }

    private function checkIn(MeetingInvitation $invitation, ?int $userId): void
    {
        $invitation->update([
            'checked_in_at' => now(),
            'checked_in_by' => $userId,
            // Turning up counts as attending even without a prior reply.
            'rsvp_status'   => 'attending',
            'rsvp_at'       => $invitation->rsvp_at ?? now(),
        ]);
    }

    private function scanMember(MeetingInvitation $invitation): array
    {
        $m = $invitation->member;
        return [
            'name'     => $m->full_name,
            'number'   => $m->membership_number,
            'category' => $m->category,
            'standing' => $m->isInGoodStanding() ? 'In good standing' : ($m->status === 'approved' ? 'Fees not current' : ucfirst($m->status)),
            'good'     => $m->isInGoodStanding(),
        ];
    }

    private function sendInvitation(MeetingInvitation $invitation): bool
    {
        try {
            Mail::to($invitation->member->email)->send(new MeetingInvitationMail($invitation->loadMissing('meeting', 'member')));
            $invitation->update(['invited_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Meeting invitation email failed', ['invitation' => $invitation->id, 'error' => $e->getMessage()]);
            \App\Models\EmailLog::record($invitation->member->email, 'Meeting invitation: ' . $invitation->meeting->title, 'failed', 'meeting_invitation', $e->getMessage());
            return false;
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'type'          => ['required', 'in:' . implode(',', array_keys(Meeting::TYPES))],
            'description'   => ['nullable', 'string', 'max:5000'],
            'agenda'        => ['nullable', 'string', 'max:5000'],
            'venue'         => ['nullable', 'string', 'max:255'],
            'participation' => ['nullable', 'in:' . implode(',', array_keys(Meeting::PARTICIPATION))],
            'contacts'      => ['nullable', 'string', 'max:1000', function ($attribute, $value, $fail) {
                $lines = array_filter(array_map('trim', preg_split('/\r?\n/', $value)));
                if (count((new Meeting(['contacts' => $value]))->contactList()) !== count($lines)) {
                    $fail('Write each contact on its own line as: Name; email address');
                }
            }],
            'starts_at'     => ['required', 'date'],
            'rsvp_deadline' => ['nullable', 'date', 'before_or_equal:starts_at'],
            'status'        => ['required', 'in:draft,open,closed'],
        ]) + ['show_on_site' => $request->boolean('show_on_site')];
    }
}
