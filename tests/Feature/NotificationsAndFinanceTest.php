<?php

namespace Tests\Feature;

use App\Mail\NoticeMail;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipPayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationsAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        Carbon::setTestNow('2026-03-15 09:00');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->setSetting('notify_admin_emails', 'treasurer@example.org, secretary@example.org');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'notifications', 'label' => $key, 'type' => 'text']);
        Cache::forget('site_settings');
    }

    private function member(array $attrs = []): Member
    {
        return Member::create(array_merge([
            'name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional',
        ], $attrs));
    }

    private function approvedMember(array $attrs = []): Member
    {
        return $this->member(array_merge([
            'status' => 'approved', 'approved_at' => now(),
            'membership_number' => Member::generateMembershipNumber(),
        ], $attrs));
    }

    private function sentWith(string $kind, string $to): int
    {
        return Mail::sent(NoticeMail::class, fn ($m) => $m->kind === $kind && $m->hasTo($to))->count();
    }

    // ── Automatic emails ───────────────────────────────────────────────────

    public function test_application_emails_applicant_and_admins(): void
    {
        $this->post('/membership', [
            'name' => 'Neo', 'surname' => 'Kgosi', 'identification_number' => '123456789', 'nationality' => 'Motswana',
            'residential_address' => 'Plot 1', 'email' => 'neo@example.com', 'phone' => '+267 71234567',
            'category' => 'Professional', 'consent_privacy' => '1', 'consent_terms' => '1', 'form_stamp' => \App\Support\SpamGuard::stamp(time() - 60),
            'payment_proof' => UploadedFile::fake()->create('r.pdf', 50, 'application/pdf'),
            'payment_method' => 'bank_transfer', 'payment_reference' => 'NEO',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->sentWith('application_received', 'neo@example.com'));
        $this->assertSame(1, $this->sentWith('admin_new_application', 'treasurer@example.org'));
        $this->assertSame(1, $this->sentWith('admin_new_payment', 'secretary@example.org'));
        $this->assertSame('website', MembershipPayment::first()->source);
    }

    public function test_emails_can_be_switched_off(): void
    {
        $this->setSetting('email_application_received', '0');
        $this->setSetting('email_admin_new_application', '0');

        $this->post('/membership', [
            'name' => 'Neo', 'surname' => 'Kgosi', 'identification_number' => '123456789', 'nationality' => 'Motswana',
            'residential_address' => 'Plot 1', 'email' => 'neo@example.com', 'phone' => '+267 71234567',
            'category' => 'Student', 'consent_privacy' => '1', 'consent_terms' => '1', 'form_stamp' => \App\Support\SpamGuard::stamp(time() - 60),
        ])->assertSessionHasNoErrors();

        Mail::assertNothingSent();
    }

    public function test_approval_emails_card_and_letter(): void
    {
        $m = $this->member();
        $this->actingAs($this->admin)->post(route('admin.members.approve', $m), ['notify' => '1'])->assertRedirect();

        $m->refresh();
        $this->assertSame('approved', $m->status);
        Mail::assertSent(NoticeMail::class, function ($mail) use ($m) {
            return $mail->kind === 'approved' && $mail->hasTo('neo@example.com')
                && count($mail->attachments()) === 2
                && array_key_exists("HIASWANA-card-{$m->fileSafeNumber()}.pdf", $mail->pdfs);
        });
    }

    public function test_approval_without_notify_sends_nothing(): void
    {
        $m = $this->member();
        $this->actingAs($this->admin)->post(route('admin.members.approve', $m), ['notify' => '0']);
        Mail::assertNothingSent();
    }

    public function test_rejection_email_includes_reason(): void
    {
        $m = $this->member();
        $this->actingAs($this->admin)->post(route('admin.members.reject', $m), ['reason' => 'ID document unreadable', 'notify' => '1']);

        $this->assertSame('rejected', $m->fresh()->status);
        Mail::assertSent(NoticeMail::class, fn ($mail) => $mail->kind === 'rejected'
            && in_array('Reason: ID document unreadable', $mail->paragraphs, true));
    }

    public function test_verifying_payment_issues_receipt_and_emails_it(): void
    {
        $m = $this->approvedMember();
        $p = $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'bank_transfer', 'paid_on' => now(), 'status' => 'pending']);

        $this->actingAs($this->admin)->post(route('admin.members.payments.verify', [$m, $p]))->assertRedirect();

        $p->refresh();
        $this->assertSame('RCT-2026-00001', $p->receipt_number);
        Mail::assertSent(NoticeMail::class, fn ($mail) => $mail->kind === 'receipt' && count($mail->attachments()) === 1);
    }

    public function test_receipt_numbers_are_shared_with_donations(): void
    {
        $this->actingAs($this->admin)->post(route('admin.donations.store'), [
            'donor_name' => 'Acme Health', 'amount' => 1000, 'payment_method' => 'bank_transfer', 'received_on' => '2026-03-01',
        ])->assertRedirect(route('admin.donations.index'));

        $m = $this->approvedMember();
        $this->actingAs($this->admin)->post(route('admin.members.payments.store', $m), [
            'amount' => 500, 'payment_method' => 'cash', 'paid_on' => '2026-03-10',
        ]);

        $this->assertSame('RCT-2026-00001', Donation::first()->receipt_number);
        $this->assertSame('RCT-2026-00002', $m->payments()->first()->receipt_number);
    }

    // ── Renewal reminders ──────────────────────────────────────────────────

    public function test_renewal_reminders_follow_thresholds_and_send_once(): void
    {
        $soon    = $this->approvedMember(['email' => 'soon@example.com', 'membership_expires_at' => '2026-04-10']); // 26 days
        $week    = $this->approvedMember(['email' => 'week@example.com', 'membership_expires_at' => '2026-03-20']); // 5 days
        $lapsed  = $this->approvedMember(['email' => 'lapsed@example.com', 'membership_expires_at' => '2026-03-10']); // 5 days ago
        $far     = $this->approvedMember(['email' => 'far@example.com', 'membership_expires_at' => '2026-09-01']);
        $old     = $this->approvedMember(['email' => 'old@example.com', 'membership_expires_at' => '2025-01-01']);
        $pending = $this->member(['email' => 'pending@example.com', 'membership_expires_at' => '2026-03-20']);

        $this->artisan('members:remind')->assertSuccessful();

        $this->assertSame(1, $this->sentWith('renewal_reminder', 'soon@example.com'));
        $this->assertSame(1, $this->sentWith('renewal_reminder', 'week@example.com'));
        $this->assertSame(1, $this->sentWith('renewal_reminder', 'lapsed@example.com'));
        $this->assertSame(0, $this->sentWith('renewal_reminder', 'far@example.com'));
        $this->assertSame(0, $this->sentWith('renewal_reminder', 'old@example.com'));
        $this->assertSame(0, $this->sentWith('renewal_reminder', 'pending@example.com'));
        $this->assertDatabaseHas('membership_reminders', ['member_id' => $week->id, 'kind' => 'before_7']);
        $this->assertDatabaseHas('membership_reminders', ['member_id' => $lapsed->id, 'kind' => 'after_1']);

        // Running again the same day sends nothing new.
        $this->artisan('members:remind');
        $this->assertSame(3, Mail::sent(NoticeMail::class)->count());

        // A week later, "soon" crosses the 7-day mark and gets the second reminder.
        Carbon::setTestNow('2026-04-04 09:00');
        $this->artisan('members:remind');
        $this->assertSame(2, $this->sentWith('renewal_reminder', 'soon@example.com'));
    }

    public function test_renewing_resets_reminders_for_the_new_expiry(): void
    {
        $m = $this->approvedMember(['membership_expires_at' => '2026-03-20']);
        $this->artisan('members:remind');
        $m->update(['membership_expires_at' => '2027-03-20']);
        Carbon::setTestNow('2027-03-14 09:00');
        $this->artisan('members:remind');
        $this->assertSame(2, $this->sentWith('renewal_reminder', 'neo@example.com'));
    }

    public function test_reminders_can_be_switched_off(): void
    {
        $this->setSetting('renewal_reminders_enabled', '0');
        $this->approvedMember(['membership_expires_at' => '2026-03-20']);
        $this->artisan('members:remind');
        Mail::assertNothingSent();
    }

    public function test_cron_url_needs_the_secret(): void
    {
        config(['services.cron.secret' => '']);
        $this->get('/cron/anything')->assertNotFound();

        config(['services.cron.secret' => 'long-random-secret']);
        $this->get('/cron/wrong')->assertNotFound();
        $this->get('/cron/long-random-secret')->assertOk()->assertSee('renewal reminder');
    }

    // ── Finance pages ──────────────────────────────────────────────────────

    public function test_payments_page_lists_pending_first_and_filters(): void
    {
        $m = $this->approvedMember();
        $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2026-01-05', 'status' => 'verified', 'receipt_number' => 'RCT-2026-00009', 'reference' => 'OLDREF']);
        $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'bank_transfer', 'paid_on' => '2026-03-01', 'status' => 'pending', 'reference' => 'NEWREF']);

        $this->actingAs($this->admin)->get(route('admin.payments.index'))
            ->assertOk()->assertSeeInOrder(['NEWREF', 'OLDREF'])->assertSee('RCT-2026-00009');

        $this->actingAs($this->admin)->get(route('admin.payments.index', ['status' => 'verified']))
            ->assertOk()->assertSee('OLDREF')->assertDontSee('NEWREF');

        $csv = $this->actingAs($this->admin)->get(route('admin.payments.export', ['status' => 'pending']));
        $csv->assertOk();
        $this->assertStringContainsString('NEWREF', $csv->streamedContent());
        $this->assertStringNotContainsString('OLDREF', $csv->streamedContent());
    }

    public function test_receipt_pdfs(): void
    {
        $m = $this->approvedMember();
        $p = $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2026-01-05', 'status' => 'verified', 'receipt_number' => 'RCT-2026-00001']);
        $pending = $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2026-01-05', 'status' => 'pending']);
        $d = Donation::create(['donor_name' => 'Acme', 'amount' => 100, 'currency' => 'BWP', 'payment_method' => 'cash', 'received_on' => '2026-02-01', 'receipt_number' => 'RCT-2026-00002']);

        $this->actingAs($this->admin)->get(route('admin.payments.receipt', $p))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get(route('admin.payments.receipt', $pending))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.donations.receipt', $d))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)->post(route('admin.payments.email-receipt', $p))->assertRedirect();
        Mail::assertSent(NoticeMail::class, fn ($mail) => $mail->kind === 'receipt');
    }

    public function test_income_report_totals_by_month_and_category(): void
    {
        $pro = $this->approvedMember();
        $stu = $this->approvedMember(['email' => 's@example.com', 'category' => 'Student']);
        $pro->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2026-01-05', 'status' => 'verified']);
        $stu->payments()->create(['amount' => 150, 'currency' => 'BWP', 'payment_method' => 'bank_transfer', 'paid_on' => '2026-01-20', 'status' => 'verified']);
        $stu->payments()->create(['amount' => 150, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2026-02-20', 'status' => 'pending']);
        $pro->payments()->create(['amount' => 500, 'currency' => 'BWP', 'payment_method' => 'cash', 'paid_on' => '2025-06-05', 'status' => 'verified']);
        Donation::create(['donor_name' => 'Acme', 'amount' => 1000, 'currency' => 'BWP', 'payment_method' => 'bank_transfer', 'received_on' => '2026-02-01', 'receipt_number' => 'RCT-2026-00003']);

        $res = $this->actingAs($this->admin)->get(route('admin.finance.report', ['year' => 2026]))->assertOk();
        $res->assertViewHas('membershipTotal', 650.0)->assertViewHas('donationTotal', 1000.0)->assertViewHas('grandTotal', 1650.0);
        $months = $res->viewData('months');
        $this->assertSame(500.0, $months[1]['by_category']['Professional']);
        $this->assertSame(150.0, $months[1]['by_category']['Student']);
        $this->assertSame(1000.0, $months[2]['total']);
        $this->assertEquals(1150.0, $res->viewData('byMethod')['Bank transfer']);

        $this->actingAs($this->admin)->get(route('admin.finance.report.pdf', ['year' => 2026]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $csv = $this->actingAs($this->admin)->get(route('admin.finance.report.csv', ['year' => 2026]));
        $this->assertStringContainsString('January,500,150,0,0,0,650', $csv->streamedContent());
    }

    public function test_donation_crud_links_member_and_emails_receipt(): void
    {
        $m = $this->approvedMember();
        $this->actingAs($this->admin)->post(route('admin.donations.store'), [
            'donor_name' => 'Neo Kgosi', 'donor_email' => 'neo@example.com', 'membership_number' => strtolower($m->membership_number),
            'amount' => 250, 'payment_method' => 'mobile_money', 'received_on' => '2026-03-01', 'purpose' => 'AGM sponsorship', 'email_receipt' => '1',
        ])->assertRedirect();

        $d = Donation::firstOrFail();
        $this->assertSame($m->id, $d->member_id);
        $this->assertSame($this->admin->id, $d->recorded_by);
        Mail::assertSent(NoticeMail::class, fn ($mail) => $mail->kind === 'donation_receipt' && $mail->hasTo('neo@example.com'));

        $this->actingAs($this->admin)->get(route('admin.donations.index'))->assertOk()->assertSee('AGM sponsorship');
        $this->actingAs($this->admin)->get(route('admin.donations.edit', $d))->assertOk();
        $this->actingAs($this->admin)->put(route('admin.donations.update', $d), [
            'donor_name' => 'Neo Kgosi', 'amount' => 300, 'payment_method' => 'mobile_money', 'received_on' => '2026-03-01',
        ])->assertRedirect();
        $this->assertSame('300.00', $d->fresh()->amount);
        $this->assertNull($d->fresh()->member_id);

        $this->actingAs($this->admin)->delete(route('admin.donations.destroy', $d))->assertRedirect();
        $this->assertSame(0, Donation::count());
    }

    public function test_finance_pages_require_admin(): void
    {
        foreach (['admin.payments.index', 'admin.donations.index', 'admin.finance.report'] as $r) {
            $this->get(route($r))->assertRedirect(route('admin.login'));
        }
    }
}
