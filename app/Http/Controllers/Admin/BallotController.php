<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\Meeting;
use App\Models\Member;
use App\Models\Proxy;
use App\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BallotController extends Controller
{
    public function index(Meeting $meeting)
    {
        $ballots = $meeting->ballots()->with('options')->get();
        $proxies = $meeting->proxies()->with('grantor', 'holder')->get();
        $eligible = $meeting->invitations()->with('member')->get()->pluck('member')->filter(fn ($m) => $m && $m->status === 'approved' && $m->isInGoodStanding())->count();

        return view('admin.meetings.voting', compact('meeting', 'ballots', 'proxies', 'eligible'));
    }

    public function store(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:3000'],
            'kind'         => ['required', 'in:motion,election'],
            'seats'        => ['exclude_unless:kind,election', 'required', 'integer', 'min:1', 'max:20'],
            'threshold'    => ['exclude_unless:kind,motion', 'required', 'in:simple,two_thirds'],
            'candidates'   => ['exclude_unless:kind,election', 'required', 'string', 'max:5000'],
            'allow_online' => ['nullable', 'boolean'],
        ]);

        $labels = $data['kind'] === 'motion'
            ? ['For', 'Against', 'Abstain']
            : collect(preg_split('/\r?\n/', $data['candidates']))->map(fn ($l) => trim($l))->filter()->unique()->values()->all();

        if ($data['kind'] === 'election' && count($labels) < 1) {
            return back()->withInput()->withErrors(['candidates' => 'Add at least one candidate, one per line.']);
        }

        DB::transaction(function () use ($meeting, $data, $labels, $request) {
            $ballot = $meeting->ballots()->create([
                'title'        => $data['title'],
                'description'  => $data['description'] ?? null,
                'kind'         => $data['kind'],
                'seats'        => $data['seats'] ?? 1,
                'threshold'    => $data['threshold'] ?? 'simple',
                'allow_online' => $request->boolean('allow_online'),
                'sort_order'   => (int) $meeting->ballots()->max('sort_order') + 1,
            ]);
            foreach ($labels as $i => $label) {
                $ballot->options()->create(['label' => Str::limit($label, 250, ''), 'sort_order' => $i]);
            }
        });

        return redirect()->route('admin.meetings.voting', $meeting)->with('success', 'Ballot created as a draft. Open it when voting should start.');
    }

    public function status(Request $request, Meeting $meeting, Ballot $ballot)
    {
        abort_unless($ballot->meeting_id === $meeting->id, 404);
        $to = $request->validate(['status' => ['required', 'in:open,closed']])['status'];

        $ballot->update($to === 'open'
            ? ['status' => 'open', 'opened_at' => $ballot->opened_at ?? now(), 'closed_at' => null]
            : ['status' => 'closed', 'closed_at' => now()]);

        return back()->with('success', '"' . $ballot->title . '" is now ' . $to . '.');
    }

    public function tallies(Request $request, Meeting $meeting, Ballot $ballot)
    {
        abort_unless($ballot->meeting_id === $meeting->id, 404);
        $data = $request->validate(['manual' => ['array'], 'manual.*' => ['nullable', 'integer', 'min:0', 'max:100000']]);

        foreach ($ballot->options as $option) {
            $option->update(['manual_votes' => (int) ($data['manual'][$option->id] ?? 0)]);
        }

        return back()->with('success', 'In-room counts saved for "' . $ballot->title . '".');
    }

    public function destroy(Meeting $meeting, Ballot $ballot)
    {
        abort_unless($ballot->meeting_id === $meeting->id, 404);
        if ($ballot->voterCount() > 0) {
            return back()->withErrors(['ballot' => 'Votes have been cast on this ballot, so it cannot be deleted. Close it instead.']);
        }
        $ballot->delete();

        return back()->with('success', 'Ballot deleted.');
    }

    public function resultsPdf(Meeting $meeting)
    {
        $ballots = $meeting->ballots()->with('options')->whereIn('status', ['open', 'closed'])->get();

        return Pdf::loadView('pdf.ballot-results', ['meeting' => $meeting, 'ballots' => $ballots, 'logo' => Branding::logoDataUri()])
            ->setPaper('a4')->stream('voting-results-' . Str::slug($meeting->title) . '.pdf');
    }

    // ── Proxies ─────────────────────────────────────────────────────────────

    public function storeProxy(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'grantor'      => ['required', 'string', 'max:30'],
            'holder'       => ['required', 'string', 'max:30'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'max_proxies'  => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        if (isset($data['max_proxies'])) {
            $meeting->update(['max_proxies' => $data['max_proxies']]);
        }

        $find = fn ($n) => Member::where('status', 'approved')->where('membership_number', Member::normalizeNumber($n))->first();
        $grantor = $find($data['grantor']);
        $holder = $find($data['holder']);

        $error = match (true) {
            ! $grantor                 => 'No approved member has membership number ' . $data['grantor'] . '.',
            ! $holder                  => 'No approved member has membership number ' . $data['holder'] . '.',
            $grantor->id === $holder->id => 'A member cannot hold their own proxy.',
            ! $meeting->canVote($holder) => $holder->full_name . ' cannot hold a proxy: they must be invited to this meeting and in good standing.',
            $meeting->proxies()->where('grantor_member_id', $grantor->id)->exists() => $grantor->full_name . ' has already appointed a proxy for this meeting.',
            $meeting->proxies()->where('grantor_member_id', $holder->id)->exists() => $holder->full_name . ' has given their own vote to a proxy, so cannot hold one.',
            $meeting->proxies()->where('holder_member_id', $grantor->id)->exists() => $grantor->full_name . ' already holds proxies, so cannot give their vote away.',
            $meeting->proxies()->where('holder_member_id', $holder->id)->count() >= $meeting->max_proxies => $holder->full_name . ' already holds the maximum of ' . $meeting->max_proxies . ' proxies.',
            default => null,
        };
        if ($error) {
            return back()->withInput()->withErrors(['proxy' => $error]);
        }

        $meeting->proxies()->create([
            'grantor_member_id' => $grantor->id,
            'holder_member_id'  => $holder->id,
            'instructions'      => $data['instructions'] ?? null,
            'recorded_by'       => $request->user()?->id,
        ]);

        return back()->with('success', $holder->full_name . ' will vote for ' . $grantor->full_name . '.'
            . ($meeting->canVote($grantor) ? '' : ' Note: ' . $grantor->full_name . ' is not currently eligible to vote, so the proxy cannot be used until they are.'));
    }

    public function destroyProxy(Meeting $meeting, Proxy $proxy)
    {
        abort_unless($proxy->meeting_id === $meeting->id, 404);
        $proxy->delete();

        return back()->with('success', 'Proxy removed. Votes already cast with it still count.');
    }
}
