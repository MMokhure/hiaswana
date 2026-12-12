<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Ballot extends Model
{
    public const KINDS = ['motion' => 'Motion / resolution', 'election' => 'Election'];
    public const THRESHOLDS = ['simple' => 'Simple majority (more For than Against)', 'two_thirds' => 'Two-thirds majority of votes cast'];

    protected $fillable = ['meeting_id', 'title', 'description', 'kind', 'seats', 'threshold', 'status', 'allow_online', 'sort_order', 'opened_at', 'closed_at'];

    protected $casts = ['allow_online' => 'boolean', 'opened_at' => 'datetime', 'closed_at' => 'datetime'];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(BallotOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function maxChoices(): int
    {
        return $this->kind === 'election' ? max(1, (int) $this->seats) : 1;
    }

    public function hasVoted(Member $member): bool
    {
        return DB::table('ballot_voters')->where('ballot_id', $this->id)->where('member_id', $member->id)->exists();
    }

    public function voterCount(): int
    {
        return DB::table('ballot_voters')->where('ballot_id', $this->id)->count();
    }

    /**
     * @return array{rows: array<int, array{option: BallotOption, online:int, manual:int, total:int, elected?:bool}>,
     *               outcome: string, passed: ?bool, tie: bool, total_votes:int, voters:int}
     */
    public function results(): array
    {
        $online = DB::table('ballot_votes')->where('ballot_id', $this->id)
            ->selectRaw('ballot_option_id, count(*) as c')->groupBy('ballot_option_id')->pluck('c', 'ballot_option_id');

        $rows = $this->options->map(fn (BallotOption $o) => [
            'option' => $o,
            'online' => (int) ($online[$o->id] ?? 0),
            'manual' => (int) $o->manual_votes,
            'total'  => (int) ($online[$o->id] ?? 0) + (int) $o->manual_votes,
        ])->values()->all();

        $tie = false;
        $passed = null;

        if ($this->kind === 'motion') {
            $by = collect($rows)->mapWithKeys(fn ($r) => [strtolower($r['option']->label) => $r['total']]);
            $for = (int) ($by['for'] ?? 0);
            $against = (int) ($by['against'] ?? 0);
            $passed = $this->threshold === 'two_thirds'
                ? ($for + $against > 0 && $for * 3 >= ($for + $against) * 2)
                : $for > $against;
            $tie = $this->threshold === 'simple' && $for === $against && $for > 0;
            $outcome = $tie ? 'Tied: not carried' : ($passed ? 'Carried' : 'Not carried');
        } else {
            $sorted = collect($rows)->sortByDesc('total')->values();
            $seats = $this->maxChoices();
            $cutoff = $sorted[$seats - 1]['total'] ?? 0;
            $next = $sorted[$seats]['total'] ?? null;
            $tie = $cutoff > 0 && $next !== null && $next === $cutoff;
            foreach ($rows as &$r) {
                $r['elected'] = $r['total'] > 0 && ($r['total'] > $cutoff || (! $tie && $r['total'] === $cutoff));
            }
            unset($r);
            $elected = collect($rows)->where('elected', true)->map(fn ($r) => $r['option']->label)->join(', ');
            $outcome = $tie ? 'Tie for the last seat: a run-off is needed' . ($elected ? ' (elected so far: ' . $elected . ')' : '')
                : ($elected ? 'Elected: ' . $elected : 'No votes');
        }

        return [
            'rows'        => $rows,
            'outcome'     => $outcome,
            'passed'      => $passed,
            'tie'         => $tie,
            'total_votes' => collect($rows)->sum('total'),
            'voters'      => $this->voterCount(),
        ];
    }
}
