<?php

namespace App\Support;

use App\Models\Ballot;
use App\Models\Member;
use App\Models\Proxy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Voting
{
    /** Members $voter may vote for on this ballot: themselves and their proxy grantors, if eligible and not yet voted. */
    public static function votersFor(Ballot $ballot, Member $voter): array
    {
        $meeting = $ballot->meeting;
        if (! $meeting->canVote($voter)) {
            return [];
        }

        $people = collect([$voter])->merge(
            Proxy::with('grantor')->where('meeting_id', $meeting->id)->where('holder_member_id', $voter->id)->get()->pluck('grantor')->filter()
        );

        return $people->filter(fn (Member $m) => $meeting->canVote($m) && ! $ballot->hasVoted($m))->values()->all();
    }

    /**
     * Records a secret vote. $voter is the person at the keyboard; $for is whose vote it is
     * (the voter, or a member who appointed the voter as proxy).
     *
     * @param array<int,int> $optionIds
     */
    public static function cast(Ballot $ballot, Member $voter, Member $for, array $optionIds): void
    {
        $fail = fn (string $msg) => throw ValidationException::withMessages(['vote' => $msg]);

        if (! $ballot->isOpen() || ! $ballot->allow_online) {
            $fail('Voting on this item is not open.');
        }
        $meeting = $ballot->meeting;
        if (! $meeting->canVote($voter)) {
            $fail('Only members in good standing who were invited to this meeting can vote.');
        }
        if ($for->id !== $voter->id) {
            $isProxy = Proxy::where('meeting_id', $meeting->id)->where('grantor_member_id', $for->id)
                ->where('holder_member_id', $voter->id)->exists();
            if (! $isProxy) {
                $fail('You do not hold a proxy for that member.');
            }
            if (! $meeting->canVote($for)) {
                $fail($for->full_name . ' is not eligible to vote (fees not current or not invited).');
            }
        }

        $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
        $valid = $ballot->options()->pluck('id')->all();
        if (! $optionIds || array_diff($optionIds, $valid)) {
            $fail('Please choose an option.');
        }
        if (count($optionIds) > $ballot->maxChoices()) {
            $fail('You can choose at most ' . $ballot->maxChoices() . '.');
        }

        try {
            DB::transaction(function () use ($ballot, $voter, $for, $optionIds) {
                DB::table('ballot_voters')->insert([
                    'ballot_id'         => $ballot->id,
                    'member_id'         => $for->id,
                    'cast_by_member_id' => $for->id === $voter->id ? null : $voter->id,
                    'via'               => $for->id === $voter->id ? 'online' : 'proxy',
                    'created_at'        => now(),
                ]);
                $key = (string) Str::uuid();
                // Shuffle so the row order says nothing about the choices' order.
                shuffle($optionIds);
                foreach ($optionIds as $optionId) {
                    DB::table('ballot_votes')->insert([
                        'id' => (string) Str::uuid(), 'ballot_id' => $ballot->id,
                        'ballot_option_id' => $optionId, 'ballot_key' => $key,
                    ]);
                }
            });
        } catch (QueryException $e) {
            // Unique (ballot, member): a second vote, e.g. a double click or proxy and member both voting.
            $fail(($for->id === $voter->id ? 'You have' : $for->full_name . ' has') . ' already voted on this item.');
        }
    }
}
