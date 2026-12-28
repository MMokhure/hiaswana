<?php

namespace Tests\Feature;

use App\Mail\BroadcastMail;
use App\Mail\MeetingInvitationMail;
use App\Mail\MembershipDocumentsMail;
use App\Models\Broadcast;
use App\Models\Meeting;
use App\Models\MeetingInvitation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MembershipFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-01 10:00:00');
        $this->admin = User::factory()->create(['is_admin' => true, 'email' => 'admin@example.com']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(array $attrs = []): Member
    {
        static $n = 0;
        $n++;
        return Member::create(array_merge([
            'name' => "Neo{$n}", 'surname' => 'Kgosi', 'email' => "m{$n}@example.com", 'category' => 'Professional',
            'status' => 'approved', 'membership_number' => sprintf('HIA-2026/%03d', $n), 'approved_at' => now(),
            'membership_started_at' => '2026-01-01', 'membership_expires_at' => '2026-12-31',
        ], $attrs));
    }

    private function meeting(array $attrs = []): Meeting
    {
        return Meeting::create(array_merge([
            'title' => 'AGM 2026', 'type' => 'agm', 'venue' => 'Gaborone',
            'starts_at' => '2026-07-01 09:00', 'status' => 'open',
        ], $attrs));
    }

    private function assertPdf($response): void
    {
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    // ── PDFs ────────────────────────────────────────────────────────────────

    public function test_membership_list_pdf_downloads(): void
    {
        $this->member();
        $this->member(['membership_expires_at' => '2025-12-31']);

        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.membershiplist.pdf')));
        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.membershiplist.pdf', ['standing' => 'active'])));
    }

    public function test_membership_list_filters_by_standing(): void
    {
        $good = $this->member();
        $lapsed = $this->member(['membership_expires_at' => '2025-12-31']);

        $this->actingAs($this->admin)->get(route('admin.membershiplist.index', ['standing' => 'expired']))
            ->assertSee($lapsed->membership_number)
            ->assertDontSee($good->membership_number);
    }

    public function test_card_and_letter_pdfs(): void
    {
        $m = $this->member();

        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.members.card', $m)));
        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.members.letter', $m)));
    }

    public function test_documents_unavailable_for_unapproved_member(): void
    {
        $m = $this->member(['status' => 'pending', 'membership_number' => null]);

        $this->actingAs($this->admin)->get(route('admin.members.card', $m))->assertStatus(422);
    }

    public function test_documents_can_be_emailed_with_attachments(): void
    {
        Mail::fake();
        $m = $this->member();

        $this->actingAs($this->admin)->post(route('admin.members.send-documents', $m))->assertSessionHasNoErrors();

        Mail::assertSent(MembershipDocumentsMail::class, function ($mail) use ($m) {
            return $mail->hasTo($m->email) && count($mail->attachments()) === 2;
        });
    }

    public function test_pdfs_require_admin(): void
    {
        $m = $this->member();
        $this->get(route('admin.members.card', $m))->assertRedirect(route('admin.login'));
        $this->get(route('admin.membershiplist.pdf'))->assertRedirect(route('admin.login'));
    }

    // ── Verification ────────────────────────────────────────────────────────

    public function test_new_members_get_a_verification_token(): void
    {
        $this->assertSame(32, strlen($this->member()->verification_token));
    }

    public function test_qr_verification_shows_valid_member(): void
    {
        $m = $this->member();

        $this->get($m->verificationUrl())
            ->assertOk()
            ->assertSee('data-verify-result="valid"', false)
            ->assertSee($m->membership_number)
            ->assertDontSee($m->email);
    }

    public function test_expired_member_is_not_in_good_standing(): void
    {
        $m = $this->member(['membership_expires_at' => '2026-05-31']);

        $this->get($m->verificationUrl())->assertSee('data-verify-result="not-current"', false);
    }

    public function test_lookup_requires_matching_surname(): void
    {
        $m = $this->member(['surname' => 'Molefe']);

        $this->post(route('verify.lookup'), ['membership_number' => strtolower($m->membership_number), 'surname' => 'molefe '])
            ->assertSee('data-verify-result="valid"', false);

        $this->post(route('verify.lookup'), ['membership_number' => $m->membership_number, 'surname' => 'Wrong'])
            ->assertSee('data-verify-result="not-found"', false)
            ->assertDontSee($m->name);
    }

    public function test_lookup_accepts_old_style_number_from_earlier_documents(): void
    {
        $m = $this->member(['membership_number' => 'HIA-2026/012', 'surname' => 'Molefe']);

        foreach (['HIAS-2026-0012', 'HIAB2600012', 'hia 2026 12', 'HIA-2026-012'] as $typed) {
            $this->post(route('verify.lookup'), ['membership_number' => $typed, 'surname' => 'Molefe'])
                ->assertSee('data-verify-result="valid"', false)
                ->assertSee('HIA-2026/012');
        }
    }

    public function test_migration_converts_to_hia_standard(): void
    {
        $a = $this->member(['membership_number' => 'HIAB2600001']);
        $b = $this->member(['membership_number' => 'HIAB2500137']);
        $c = $this->member(['membership_number' => 'HIAS-2024-0009']);
        $d = $this->member(['membership_number' => null, 'status' => 'pending']);

        $migration = require database_path('migrations/2026_12_16_000100_convert_membership_numbers_to_hia_standard.php');
        $migration->up();

        $this->assertSame('HIA-2026/001', $a->refresh()->membership_number);
        $this->assertSame('HIA-2025/137', $b->refresh()->membership_number);
        $this->assertSame('HIA-2024/009', $c->refresh()->membership_number);
        $this->assertNull($d->refresh()->membership_number);

        $migration->down();
        $this->assertSame('HIAB2600001', $a->refresh()->membership_number);
    }

    public function test_migration_converts_old_numbers(): void
    {
        $a = $this->member(['membership_number' => 'HIAS-2026-0001']);
        $b = $this->member(['membership_number' => 'HIAS-2025-0137']);
        $c = $this->member(['membership_number' => null, 'status' => 'pending']);

        $migration = require database_path('migrations/2026_12_13_000100_convert_membership_numbers_to_hiab_format.php');
        $migration->up();

        $this->assertSame('HIAB2600001', $a->refresh()->membership_number);
        $this->assertSame('HIAB2500137', $b->refresh()->membership_number);
        $this->assertNull($c->refresh()->membership_number);

        $migration->down();
        $this->assertSame('HIAS-2026-0001', $a->refresh()->membership_number);
    }

    public function test_unknown_or_unapproved_token_not_found(): void
    {
        $m = $this->member(['status' => 'rejected']);

        $this->get($m->verificationUrl())->assertSee('data-verify-result="not-found"', false);
        $this->get('/verify/' . str_repeat('x', 32))->assertSee('data-verify-result="not-found"', false);
    }

    // ── Broadcasts ──────────────────────────────────────────────────────────

    public function test_broadcast_goes_to_audience_only_and_is_logged(): void
    {
        Mail::fake();
        $active = $this->member();
        $lapsed = $this->member(['membership_expires_at' => '2025-01-01']);
        $this->member(['status' => 'pending', 'membership_number' => null, 'membership_expires_at' => null]);

        $this->actingAs($this->admin)->post(route('admin.broadcasts.store'), [
            'audience' => 'active', 'subject' => 'Hello {name}', 'body' => 'Your number is {membership_number}', 'action' => 'send',
        ])->assertSessionHasNoErrors();

        Mail::assertSentCount(1);
        Mail::assertSent(BroadcastMail::class, fn ($mail) => $mail->hasTo($active->email));
        Mail::assertNotSent(BroadcastMail::class, fn ($mail) => $mail->hasTo($lapsed->email));

        $b = Broadcast::firstOrFail();
        $this->assertSame(1, $b->recipients_count);
        $this->assertSame(1, $b->sent_count);
        $this->assertNotNull($b->sent_at);
    }

    public function test_broadcast_placeholders_are_personalised(): void
    {
        $m = $this->member(['name' => 'Kabo']);
        $mail = new BroadcastMail('Hi {name}', 'No. {membership_number}, valid until {valid_until}', $m);

        $this->assertSame('Hi Kabo', $mail->envelope()->subject);
        $mail->assertSeeInHtml($m->membership_number);
        $mail->assertSeeInHtml('31 December 2026');
    }

    public function test_test_broadcast_only_goes_to_admin(): void
    {
        Mail::fake();
        $this->member();

        $this->actingAs($this->admin)->post(route('admin.broadcasts.store'), [
            'audience' => 'active', 'subject' => 'S', 'body' => 'B', 'action' => 'test',
        ]);

        Mail::assertSent(BroadcastMail::class, fn ($mail) => $mail->hasTo('admin@example.com'));
        Mail::assertSentCount(1);
        $this->assertSame(0, Broadcast::count());
    }

    public function test_audiences(): void
    {
        $this->member();
        $this->member(['membership_expires_at' => '2026-05-31']);
        $this->member(['membership_expires_at' => null]);
        $this->member(['category' => 'Student']);
        $this->member(['status' => 'pending', 'membership_number' => null]);

        $this->assertSame(2, Member::audience('active')->count());
        $this->assertSame(4, Member::audience('approved')->count());
        $this->assertSame(2, Member::audience('expired')->count());
        $this->assertSame(1, Member::audience('pending')->count());
        $this->assertSame(1, Member::audience('category:Student')->count());
        $this->assertSame(0, Member::audience('nonsense')->count());
    }

    // ── Meetings: invitations, RSVPs, check-in ──────────────────────────────

    public function test_inviting_an_audience_creates_invitations_and_emails_once(): void
    {
        Mail::fake();
        $meeting = $this->meeting();
        $a = $this->member();
        $this->member(['membership_expires_at' => '2025-01-01']);

        $this->actingAs($this->admin)->post(route('admin.meetings.invite', $meeting), ['audience' => 'active', 'send_email' => 1]);
        $this->actingAs($this->admin)->post(route('admin.meetings.invite', $meeting), ['audience' => 'active', 'send_email' => 1]);

        $this->assertSame(1, $meeting->invitations()->count());
        $this->assertNotNull($meeting->invitations()->first()->invited_at);
        Mail::assertSent(MeetingInvitationMail::class, 1);
        Mail::assertSent(MeetingInvitationMail::class, fn ($mail) => $mail->hasTo($a->email));
    }

    public function test_member_can_rsvp_and_gets_entry_pass_email(): void
    {
        config(['mail.default' => 'array']);
        $meeting = $this->meeting();
        $inv = $meeting->invitations()->create(['member_id' => $this->member()->id]);

        $this->post(route('rsvp.update', $inv->token), ['rsvp_status' => 'attending', 'rsvp_note' => 'Vegetarian'])
            ->assertRedirect(route('rsvp.show', $inv->token));

        $inv->refresh();
        $this->assertSame('attending', $inv->rsvp_status);
        $this->assertSame('Vegetarian', $inv->rsvp_note);

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('entry pass', $sent[0]->getOriginalMessage()->getSubject());
        $this->assertNotEmpty($sent[0]->getOriginalMessage()->getAttachments()); // embedded QR

        $this->get(route('rsvp.show', $inv->token))->assertOk()->assertSee($inv->shortCode())->assertSee('Your entry pass');
    }

    public function test_rsvp_closed_after_deadline(): void
    {
        $meeting = $this->meeting(['rsvp_deadline' => '2026-05-30 17:00']);
        $inv = $meeting->invitations()->create(['member_id' => $this->member()->id]);

        $this->post(route('rsvp.update', $inv->token), ['rsvp_status' => 'attending'])->assertSessionHasErrors('rsvp');
        $this->assertSame('pending', $inv->refresh()->rsvp_status);
    }

    public function test_desk_checks_in_by_scanned_url_code_or_membership_number(): void
    {
        $meeting = $this->meeting();
        [$a, $b, $c] = [$this->member(), $this->member(), $this->member()];
        $ia = $meeting->invitations()->create(['member_id' => $a->id]);
        $ib = $meeting->invitations()->create(['member_id' => $b->id]);
        $ic = $meeting->invitations()->create(['member_id' => $c->id]);

        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => $ia->rsvpUrl()])
            ->assertSessionHas('scan.result', 'success');
        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => strtolower($ib->shortCode())])
            ->assertSessionHas('scan.result', 'success');
        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => $c->membership_number])
            ->assertSessionHas('scan.result', 'success');

        $this->assertSame(3, $meeting->invitations()->whereNotNull('checked_in_at')->count());
        $this->assertSame('attending', $ia->refresh()->rsvp_status);
        $this->assertSame($this->admin->id, $ia->checked_in_by);

        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => $ia->rsvpUrl()])
            ->assertSessionHas('scan.result', 'warning');
    }

    public function test_desk_accepts_old_style_number(): void
    {
        $meeting = $this->meeting();
        $m = $this->member(['membership_number' => 'HIA-2026/031']);
        $meeting->invitations()->create(['member_id' => $m->id]);

        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => 'HIAS-2026-0031'])
            ->assertSessionHas('scan.result', 'success');
    }

    public function test_desk_rejects_uninvited_member_and_other_meetings_pass(): void
    {
        $meeting = $this->meeting();
        $other = $this->meeting(['title' => 'Workshop']);
        $outsider = $this->member();
        $otherInv = $other->invitations()->create(['member_id' => $this->member()->id]);

        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => $outsider->membership_number])
            ->assertSessionHas('scan.result', 'error');
        $this->actingAs($this->admin)->post(route('admin.meetings.scan', $meeting), ['code' => $otherInv->rsvpUrl()])
            ->assertSessionHas('scan.result', 'error');
        $this->assertNull($otherInv->refresh()->checked_in_at);
    }

    public function test_admin_can_set_rsvp_and_toggle_check_in(): void
    {
        $meeting = $this->meeting();
        $inv = $meeting->invitations()->create(['member_id' => $this->member()->id]);

        $this->actingAs($this->admin)->post(route('admin.meetings.rsvp', [$meeting, $inv]), ['rsvp_status' => 'declined']);
        $this->assertSame('declined', $inv->refresh()->rsvp_status);

        $this->actingAs($this->admin)->post(route('admin.meetings.checkin', [$meeting, $inv]));
        $this->assertNotNull($inv->refresh()->checked_in_at);
        $this->actingAs($this->admin)->post(route('admin.meetings.checkin', [$meeting, $inv]));
        $this->assertNull($inv->refresh()->checked_in_at);
    }

    public function test_invitation_routes_reject_mismatched_meeting(): void
    {
        $meeting = $this->meeting();
        $other = $this->meeting(['title' => 'Other']);
        $inv = $other->invitations()->create(['member_id' => $this->member()->id]);

        $this->actingAs($this->admin)->post(route('admin.meetings.checkin', [$meeting, $inv]))->assertNotFound();
    }

    public function test_meeting_pages_and_pdfs_render(): void
    {
        $meeting = $this->meeting();
        $inv = $meeting->invitations()->create(['member_id' => $this->member()->id, 'rsvp_status' => 'attending']);

        $this->actingAs($this->admin)->get(route('admin.meetings.index'))->assertOk()->assertSee('AGM 2026');
        $this->actingAs($this->admin)->get(route('admin.meetings.show', $meeting))->assertOk()->assertSee($inv->member->full_name);
        $this->actingAs($this->admin)->get(route('admin.meetings.desk', $meeting))->assertOk();
        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.meetings.badges', $meeting)));
        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.meetings.badges', [$meeting, 'which' => 'checked_in'])));
        $this->assertPdf($this->actingAs($this->admin)->get(route('admin.meetings.attendance', $meeting)));
    }

    public function test_meeting_can_be_created(): void
    {
        $this->actingAs($this->admin)->post(route('admin.meetings.store'), [
            'title' => 'AGM 2027', 'type' => 'agm', 'starts_at' => '2027-03-01T09:00',
            'rsvp_deadline' => '2027-02-20T17:00', 'status' => 'open',
        ])->assertSessionHasNoErrors();

        $this->assertSame('AGM 2027', Meeting::latest('id')->firstOrFail()->title);
    }

    public function test_admin_pages_render(): void
    {
        $m = $this->member();
        $this->actingAs($this->admin)->get(route('admin.broadcasts.create'))->assertOk()->assertSee('Active members');
        $this->actingAs($this->admin)->get(route('admin.broadcasts.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.members.show', $m))->assertOk()->assertSee('Email documents');
        $this->actingAs($this->admin)->get(route('admin.settings.group', 'documents'))->assertOk()->assertSee('Signatory Name');
    }

    public function test_qr_svg_fallback_renders_in_pdf(): void
    {
        $svg = \App\Support\Qr::svg('https://example.org/verify/abc');
        $this->assertStringContainsString('<svg', $svg);

        $m = $this->member(['status' => 'approved', 'membership_number' => 'HIA-2026/001']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.letter', [
            'member' => $m, 'logo' => null,
            'qr' => 'data:image/svg+xml;base64,' . base64_encode($svg),
        ])->output();
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_member_without_token_gets_one_for_documents(): void
    {
        $m = $this->member(['status' => 'approved', 'membership_number' => 'HIA-2026/001']);
        \Illuminate\Support\Facades\DB::table('members')->where('id', $m->id)->update(['verification_token' => null]);

        $this->actingAs($this->admin)->get(route('admin.members.letter', [$m->fresh(), 'inline' => 1]))->assertOk();
        $this->assertNotNull($m->fresh()->verification_token);
    }

    public function test_system_check_page_runs_all_checks(): void
    {
        $this->actingAs($this->admin)->get(route('admin.system-check'))->assertOk()
            ->assertSee('Generate a PDF')->assertSee('PDF library (dompdf)')->assertSee('All migrations run');
        auth()->logout();
        $this->get(route('admin.system-check'))->assertRedirect(route('admin.login'));
    }

    public function test_admins_see_error_detail_but_public_does_not(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->get('/__boom', fn () => throw new \RuntimeException('dompdf exploded'));
        $this->get('/__boom')->assertStatus(500)->assertDontSee('dompdf exploded');
        $this->actingAs($this->admin)->get('/__boom')->assertStatus(500)->assertSee('dompdf exploded');
    }
}
