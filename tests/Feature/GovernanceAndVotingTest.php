<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Document;
use App\Models\Meeting;
use App\Models\MeetingInvitation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GovernanceAndVotingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Meeting $meeting;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Carbon::setTestNow('2026-06-01 09:00');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->meeting = Meeting::create([
            'title' => 'AGM 2026', 'type' => 'agm', 'starts_at' => '2026-06-20 09:00', 'status' => 'open',
            'agenda' => "1. Welcome\n2) Treasurer's report\n- Elections",
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(array $attrs = [], bool $invite = true): Member
    {
        $this->n++;
        $m = Member::create(array_merge([
            'name' => "Member{$this->n}", 'surname' => 'Test', 'email' => "m{$this->n}@example.com", 'category' => 'Professional',
            'status' => 'approved', 'membership_number' => sprintf('HIA-2026/%03d', $this->n), 'membership_expires_at' => '2027-01-01',
        ], $attrs));
        if ($invite) {
            MeetingInvitation::create(['meeting_id' => $this->meeting->id, 'member_id' => $m->id]);
        }

        return $m;
    }

    private function token(Member $m): string
    {
        return MeetingInvitation::where('meeting_id', $this->meeting->id)->where('member_id', $m->id)->value('token');
    }

    private function motion(array $attrs = []): Ballot
    {
        $this->actingAs($this->admin)->post(route('admin.meetings.ballots.store', $this->meeting), array_merge([
            'kind' => 'motion', 'title' => 'Adopt the financial statements', 'threshold' => 'simple', 'allow_online' => '1',
        ], $attrs))->assertRedirect();
        $b = Ballot::latest('id')->first();
        $b->update(['status' => 'open']);

        return $b;
    }

    private function vote(Member $as, Ballot $b, array $labels, ?Member $for = null)
    {
        $ids = $b->options()->whereIn('label', $labels)->pluck('id')->all();
        return $this->post(route('rsvp.vote', [$this->token($as), $b]), ['for' => ($for ?? $as)->id, 'options' => $ids]);
    }

    // ── Document library ───────────────────────────────────────────────────

    public function test_documents_are_private_files_and_only_public_ones_are_listed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.documents.store'), [
            'title' => 'Constitution', 'category' => 'constitution', 'visibility' => 'public',
            'file' => UploadedFile::fake()->create('constitution.pdf', 40, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.documents.store'), [
            'title' => 'Board Notes', 'category' => 'other', 'visibility' => 'internal',
            'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ]);

        [$public, $internal] = Document::orderBy('id')->get()->all();
        Storage::disk('local')->assertExists($public->file_path);

        auth()->logout();
        $this->get('/documents')->assertOk()->assertSee('Constitution')->assertDontSee('Board Notes');
        $this->get(route('documents.download', $public))->assertOk()->assertDownload('constitution.pdf');
        $this->get(route('documents.download', $internal))->assertNotFound();
        $this->get(route('admin.documents.download', $internal))->assertRedirect(route('admin.login'));
        $this->actingAs($this->admin)->get(route('admin.documents.download', $internal))->assertOk();

        $path = $internal->file_path;
        $this->actingAs($this->admin)->delete(route('admin.documents.destroy', $internal));
        Storage::disk('local')->assertMissing($path);
    }

    public function test_document_upload_rejects_executables(): void
    {
        $this->actingAs($this->admin)->post(route('admin.documents.store'), [
            'title' => 'x', 'category' => 'other', 'visibility' => 'public',
            'file' => UploadedFile::fake()->create('evil.php', 1, 'text/x-php'),
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, Document::count());
    }

    // ── Agenda & minutes ───────────────────────────────────────────────────

    public function test_agenda_items_strip_numbering_and_show_on_rsvp_page(): void
    {
        $this->assertSame(['Welcome', "Treasurer's report", 'Elections'], $this->meeting->agendaItems());
        $m = $this->member();
        $this->get(route('rsvp.show', $this->token($m)))->assertOk()->assertSeeInOrder(['Agenda', 'Welcome', 'Elections']);
        $this->actingAs($this->admin)->get(route('admin.meetings.agenda', $this->meeting))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_minutes_draft_approve_pdf_and_publish(): void
    {
        $this->actingAs($this->admin)->get(route('admin.meetings.minutes.edit', $this->meeting))->assertOk()->assertSee('1. WELCOME');

        $this->actingAs($this->admin)->put(route('admin.meetings.minutes.update', $this->meeting), ['minutes' => 'Quorum present.', 'approve' => '0']);
        $this->assertSame('draft', $this->meeting->fresh()->minutes_status);
        $this->actingAs($this->admin)->post(route('admin.meetings.minutes.publish', $this->meeting), ['visibility' => 'public'])->assertStatus(422);

        $this->actingAs($this->admin)->put(route('admin.meetings.minutes.update', $this->meeting), ['minutes' => 'Quorum present.', 'approve' => '1']);
        $this->assertSame('approved', $this->meeting->fresh()->minutes_status);
        $this->actingAs($this->admin)->get(route('admin.meetings.minutes.pdf', $this->meeting))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)->post(route('admin.meetings.minutes.publish', $this->meeting), ['visibility' => 'public'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.meetings.minutes.publish', $this->meeting), ['visibility' => 'public'])->assertRedirect();
        $this->assertSame(1, Document::where('category', 'minutes')->count(), 'republishing replaces the file');
        $this->assertCount(1, Storage::disk('local')->files('documents'));
        $this->get('/documents')->assertSee('Minutes: AGM 2026');
    }

    // ── Committee terms ────────────────────────────────────────────────────

    public function test_committee_members_with_ended_terms_leave_the_team_page(): void
    {
        $c = Committee::create(['name' => 'Executive Committee', 'is_active' => true]);
        CommitteeMember::create(['committee_id' => $c->id, 'name' => 'Current Chair', 'role' => 'Chair', 'term_end' => '2027-05-31']);
        CommitteeMember::create(['committee_id' => $c->id, 'name' => 'Former Treasurer', 'role' => 'Treasurer', 'term_end' => '2026-05-31']);
        CommitteeMember::create(['committee_id' => $c->id, 'name' => 'Open Ended', 'role' => 'Member']);

        $this->get('/team')->assertOk()->assertSee('Current Chair')->assertSee('Open Ended')->assertDontSee('Former Treasurer');
        $this->actingAs($this->admin)->get(route('admin.committees.show', $c))->assertOk()->assertSee('Former Treasurer')->assertSee('Ended');

        $this->actingAs($this->admin)->post(route('admin.committees.members.store', $c), [
            'name' => 'Bad Dates', 'role' => 'X', 'term_start' => '2026-06-01', 'term_end' => '2026-01-01',
        ])->assertSessionHasErrors('term_end');
    }

    // ── Voting ─────────────────────────────────────────────────────────────

    public function test_secret_vote_counts_once_and_stores_no_link_to_the_voter(): void
    {
        $a = $this->member();
        $b = $this->member();
        $ballot = $this->motion();

        $this->vote($a, $ballot, ['For'])->assertSessionHasNoErrors();
        $this->vote($a, $ballot, ['Against'])->assertSessionHasErrors('vote');
        $this->vote($b, $ballot, ['Against'])->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('ballot_voters')->where('ballot_id', $ballot->id)->count());
        $this->assertSame(2, DB::table('ballot_votes')->where('ballot_id', $ballot->id)->count());
        $this->assertSame(['id', 'ballot_id', 'ballot_option_id', 'ballot_key'], \Illuminate\Support\Facades\Schema::getColumnListing('ballot_votes'));

        $this->get(route('rsvp.show', $this->token($a)))->assertSee('Vote recorded');
    }

    public function test_only_invited_members_in_good_standing_can_vote(): void
    {
        $lapsed = $this->member(['membership_expires_at' => '2026-01-01']);
        $uninvited = $this->member([], false);
        $other = $this->member();
        $ballot = $this->motion();

        $this->vote($lapsed, $ballot, ['For'])->assertSessionHasErrors('vote');
        $this->get(route('rsvp.show', $this->token($lapsed)))->assertSee('Only members in good standing can vote');

        // An invited member cannot vote on behalf of someone else without a proxy.
        $this->vote($other, $ballot, ['For'], $uninvited)->assertSessionHasErrors('vote');
        $this->assertSame(0, DB::table('ballot_voters')->count());
    }

    public function test_draft_closed_and_room_only_ballots_reject_online_votes(): void
    {
        $m = $this->member();
        $ballot = $this->motion();
        foreach ([['status' => 'draft'], ['status' => 'closed'], ['status' => 'open', 'allow_online' => false]] as $state) {
            $ballot->update($state);
            $this->vote($m, $ballot, ['For'])->assertSessionHasErrors('vote');
        }
        $this->assertSame(0, DB::table('ballot_votes')->count());
    }

    public function test_ballot_from_another_meeting_is_rejected(): void
    {
        $m = $this->member();
        $other = Meeting::create(['title' => 'SGM', 'type' => 'sgm', 'starts_at' => '2026-07-01 09:00', 'status' => 'open']);
        $ballot = $other->ballots()->create(['title' => 'X', 'kind' => 'motion', 'status' => 'open']);
        $opt = $ballot->options()->create(['label' => 'For']);
        $this->post(route('rsvp.vote', [$this->token($m), $ballot]), ['for' => $m->id, 'options' => [$opt->id]])->assertNotFound();
    }

    public function test_proxy_holder_votes_for_grantor_within_limits(): void
    {
        $holder = $this->member();
        $g1 = $this->member();
        $g2 = $this->member();
        $g3 = $this->member();
        $this->meeting->update(['max_proxies' => 2]);

        foreach ([$g1, $g2] as $g) {
            $this->actingAs($this->admin)->post(route('admin.meetings.proxies.store', $this->meeting), [
                'grantor' => $g->membership_number, 'holder' => strtolower($holder->membership_number),
            ])->assertSessionHasNoErrors();
        }
        $this->actingAs($this->admin)->post(route('admin.meetings.proxies.store', $this->meeting), ['grantor' => $g3->membership_number, 'holder' => $holder->membership_number])
            ->assertSessionHasErrors('proxy');
        $this->actingAs($this->admin)->post(route('admin.meetings.proxies.store', $this->meeting), ['grantor' => $g1->membership_number, 'holder' => $g3->membership_number])
            ->assertSessionHasErrors('proxy'); // g1 already appointed a proxy
        $this->actingAs($this->admin)->post(route('admin.meetings.proxies.store', $this->meeting), ['grantor' => $holder->membership_number, 'holder' => $g3->membership_number])
            ->assertSessionHasErrors('proxy'); // a holder can't give away their vote

        $ballot = $this->motion();
        $this->get(route('rsvp.show', $this->token($holder)))->assertSee('As proxy for ' . $g1->full_name)->assertSee('As proxy for ' . $g2->full_name);

        $this->vote($holder, $ballot, ['For'])->assertSessionHasNoErrors();
        $this->vote($holder, $ballot, ['For'], $g1)->assertSessionHasNoErrors();
        $this->vote($g2, $ballot, ['Against'])->assertSessionHasNoErrors(); // grantor votes in person first
        $this->vote($holder, $ballot, ['For'], $g2)->assertSessionHasErrors('vote');
        $this->vote($g3, $ballot, ['For'], $g1)->assertSessionHasErrors('vote'); // not their proxy

        $this->assertDatabaseHas('ballot_voters', ['ballot_id' => $ballot->id, 'member_id' => $g1->id, 'cast_by_member_id' => $holder->id, 'via' => 'proxy']);
        $this->assertSame(3, DB::table('ballot_voters')->count());
    }

    public function test_motion_results_with_room_counts_and_two_thirds(): void
    {
        $voters = collect(range(1, 3))->map(fn () => $this->member());
        $ballot = $this->motion(['threshold' => 'two_thirds']);
        $this->vote($voters[0], $ballot, ['For']);
        $this->vote($voters[1], $ballot, ['Against']);
        $this->vote($voters[2], $ballot, ['Abstain']);

        $ids = $ballot->options->pluck('id', 'label');
        $this->actingAs($this->admin)->post(route('admin.meetings.ballots.tallies', [$this->meeting, $ballot]), [
            'manual' => [$ids['For'] => 9, $ids['Against'] => 4, $ids['Abstain'] => 1],
        ]);
        // For 10, Against 5: exactly two-thirds, so carried.
        $res = $ballot->fresh()->results();
        $this->assertTrue($res['passed']);
        $this->assertSame('Carried', $res['outcome']);

        $ballot->options()->where('label', 'Against')->update(['manual_votes' => 5]);
        $this->assertFalse($ballot->fresh()->results()['passed']);
    }

    public function test_election_picks_top_candidates_and_flags_ties(): void
    {
        $voters = collect(range(1, 4))->map(fn () => $this->member());
        $this->actingAs($this->admin)->post(route('admin.meetings.ballots.store', $this->meeting), [
            'kind' => 'election', 'title' => 'Executive Committee', 'seats' => 2, 'candidates' => "Ann\nBen\nCat\n\nAnn", 'allow_online' => '1',
        ])->assertSessionHasNoErrors();
        $ballot = Ballot::first();
        $this->assertSame(['Ann', 'Ben', 'Cat'], $ballot->options->pluck('label')->all());
        $ballot->update(['status' => 'open']);

        $this->vote($voters[0], $ballot, ['Ann', 'Ben', 'Cat'])->assertSessionHasErrors('vote'); // too many
        $this->vote($voters[0], $ballot, ['Ann', 'Ben'])->assertSessionHasNoErrors();
        $this->vote($voters[1], $ballot, ['Ann', 'Cat']);
        $this->vote($voters[2], $ballot, ['Ann']);

        $res = $ballot->fresh()->results();
        $this->assertTrue($res['tie']); // Ben and Cat tie for seat 2
        $this->assertStringContainsString('run-off', $res['outcome']);

        $this->vote($voters[3], $ballot, ['Ben']);
        $res = $ballot->fresh()->results();
        $this->assertFalse($res['tie']);
        $this->assertSame('Elected: Ann, Ben', $res['outcome']);
        $this->assertSame(4, $res['voters']);
    }

    public function test_voting_admin_pages_and_results_in_minutes(): void
    {
        $m = $this->member();
        $ballot = $this->motion();
        $this->vote($m, $ballot, ['For']);

        $this->actingAs($this->admin)->get(route('admin.meetings.voting', $this->meeting))->assertOk()
            ->assertSee('Adopt the financial statements')->assertSee('Online counts are hidden');
        $this->actingAs($this->admin)->delete(route('admin.meetings.ballots.destroy', [$this->meeting, $ballot]))->assertSessionHasErrors('ballot');

        $this->actingAs($this->admin)->post(route('admin.meetings.ballots.status', [$this->meeting, $ballot]), ['status' => 'closed']);
        $this->assertSame('closed', $ballot->fresh()->status);
        $this->actingAs($this->admin)->get(route('admin.meetings.voting', $this->meeting))->assertSee('Carried');
        $this->actingAs($this->admin)->get(route('admin.meetings.voting.results', $this->meeting))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->meeting->update(['minutes' => 'Text', 'minutes_status' => 'approved']);
        $html = view('pdf.minutes', [
            'meeting' => $this->meeting, 'present' => collect(), 'apologies' => collect(),
            'ballots' => $this->meeting->ballots()->where('status', 'closed')->get(), 'logo' => null,
        ])->render();
        $this->assertStringContainsString('Voting results', $html);
        $this->assertStringContainsString('Carried', $html);
    }

    public function test_member_export_includes_votes_cast_but_not_choices(): void
    {
        $m = $this->member();
        $ballot = $this->motion();
        $this->vote($m, $ballot, ['Against']);
        $this->actingAs($this->admin);

        $zip = new \ZipArchive();
        $zip->open(\App\Support\MemberData::export($m));
        $data = json_decode($zip->getFromName('data.json'), true);
        $this->assertSame('Adopt the financial statements', $data['ballots_voted_in'][0]['title']);
        $this->assertStringNotContainsString('Against', $zip->getFromName('data.json'));
    }
}
