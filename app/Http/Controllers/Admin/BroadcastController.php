<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BroadcastMail;
use App\Models\Broadcast;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BroadcastController extends Controller
{
    public function index()
    {
        $broadcasts = Broadcast::with('sender')->latest()->paginate(20);
        return view('admin.broadcasts.index', compact('broadcasts'));
    }

    public function create()
    {
        return view('admin.broadcasts.create', ['audienceCounts' => $this->audienceCounts()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject'  => ['required', 'string', 'max:200'],
            'body'     => ['required', 'string', 'max:20000'],
            'audience' => ['required', 'in:' . implode(',', array_keys(Member::AUDIENCES))],
        ]);

        // "Send test" goes only to the signed-in admin and isn't logged.
        if ($request->input('action') === 'test') {
            $sample = Member::audience($data['audience'])->first() ?? new Member([
                'name' => 'Sample', 'surname' => 'Member', 'membership_number' => Member::formatNumber((int) date('Y'), 0),
            ]);
            Mail::to($request->user()->email)->send(new BroadcastMail($data['subject'], $data['body'], $sample));

            return back()->withInput()->with('success', 'Test email sent to ' . $request->user()->email . '.');
        }

        $recipients = Member::audience($data['audience'])->whereNotNull('email')->get();
        if ($recipients->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'No members match that audience.']);
        }

        $broadcast = Broadcast::create($data + [
            'recipients_count' => $recipients->count(),
            'sent_by'          => $request->user()?->id,
        ]);

        $failed = [];
        foreach ($recipients as $member) {
            try {
                Mail::to($member->email)->send(new BroadcastMail($data['subject'], $data['body'], $member));
            } catch (\Throwable $e) {
                $failed[] = $member->email;
                Log::warning('Broadcast email failed', ['broadcast' => $broadcast->id, 'member' => $member->id, 'error' => $e->getMessage()]);
                \App\Models\EmailLog::record($member->email, $data['subject'], 'failed', 'broadcast', $e->getMessage());
            }
        }

        $broadcast->update([
            'sent_count'    => $recipients->count() - count($failed),
            'failed_count'  => count($failed),
            'failed_emails' => $failed ?: null,
            'sent_at'       => now(),
        ]);

        return redirect()->route('admin.broadcasts.show', $broadcast)->with('success',
            "Broadcast sent to {$broadcast->sent_count} of {$broadcast->recipients_count} members."
            . ($failed ? ' ' . count($failed) . ' failed.' : ''));
    }

    public function show(Broadcast $broadcast)
    {
        return view('admin.broadcasts.show', compact('broadcast'));
    }

    /** @return array<string,int> */
    private function audienceCounts(): array
    {
        return collect(Member::AUDIENCES)->keys()
            ->mapWithKeys(fn ($a) => [$a => Member::audience($a)->count()])
            ->all();
    }
}
