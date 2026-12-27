<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MembershipPayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Carbon::setTestNow('2026-03-15');

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function application(array $overrides = []): array
    {
        return array_merge([
            'name'                  => 'Neo',
            'surname'               => 'Kgosi',
            'identification_number' => '123456789',
            'nationality'           => 'Motswana',
            'residential_address'   => 'Plot 1, Gaborone',
            'email'                 => 'neo@example.com',
            'phone'                 => '+267 71234567',
            'category'              => 'Professional',
            'consent_privacy'       => '1',
            'consent_terms'         => '1',
            'form_stamp'            => \App\Support\SpamGuard::stamp(time() - 60),
        ], $overrides);
    }

    private function member(array $attrs = []): Member
    {
        return Member::create(array_merge([
            'name' => 'Neo', 'email' => 'neo@example.com', 'category' => 'Student',
        ], $attrs));
    }

    public function test_membership_form_shows_category_fees(): void
    {
        $this->get('/membership')
            ->assertOk()
            ->assertSee('BWP 500.00 / year')
            ->assertSee('BWP 150.00 / year');
    }

    public function test_application_with_proof_creates_pending_payment(): void
    {
        $this->post('/membership', $this->application([
            'payment_proof'     => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            'payment_method'    => 'bank_transfer',
            'payment_reference' => 'NEO 71234567',
        ]))->assertSessionHasNoErrors();

        $member = Member::firstOrFail();
        $this->assertSame('pending_verification', $member->payment_status);

        $payment = $member->payments()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('500.00', $payment->amount);
        $this->assertSame('BWP', $payment->currency);
        $this->assertSame('bank_transfer', $payment->payment_method);
        $this->assertSame('NEO 71234567', $payment->reference);
        Storage::disk('public')->assertExists($payment->payment_proof);
    }

    public function test_application_without_proof_creates_no_payment(): void
    {
        $this->post('/membership', $this->application())->assertSessionHasNoErrors();

        $this->assertSame('unpaid', Member::firstOrFail()->payment_status);
        $this->assertSame(0, MembershipPayment::count());
    }

    public function test_verifying_payment_sets_membership_period(): void
    {
        $member  = $this->member(['payment_status' => 'pending_verification']);
        $payment = $member->payments()->create(['amount' => 150, 'status' => 'pending']);

        $this->actingAs($this->admin)
            ->post(route('admin.members.payments.verify', [$member, $payment]))
            ->assertSessionHasNoErrors();

        $member->refresh();
        $payment->refresh();
        $this->assertSame('paid', $member->payment_status);
        $this->assertSame('2026-03-15', $member->membership_started_at->toDateString());
        $this->assertSame('2027-03-14', $member->membership_expires_at->toDateString());
        $this->assertSame('verified', $payment->status);
        $this->assertSame($this->admin->id, $payment->verified_by);
        $this->assertTrue($member->isMembershipActive());
    }

    public function test_renewal_extends_from_current_expiry(): void
    {
        $member = $this->member([
            'payment_status'        => 'paid',
            'membership_started_at' => '2025-06-01',
            'membership_expires_at' => '2026-05-31',
        ]);

        $this->actingAs($this->admin)->post(route('admin.members.payments.store', $member), [
            'amount' => 150, 'payment_method' => 'cash', 'paid_on' => '2026-03-15',
        ])->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame('2025-06-01', $member->membership_started_at->toDateString());
        $this->assertSame('2027-05-31', $member->membership_expires_at->toDateString());
        $this->assertSame('verified', $member->payments()->first()->status);
    }

    public function test_payment_after_expiry_starts_new_period_today(): void
    {
        $member = $this->member([
            'membership_started_at' => '2024-01-01',
            'membership_expires_at' => '2024-12-31',
        ]);
        $this->assertSame('expired', $member->membershipState());

        $this->actingAs($this->admin)->post(route('admin.members.payments.store', $member), [
            'amount' => 150, 'payment_method' => 'mobile_money', 'paid_on' => '2026-03-15',
        ]);

        $this->assertSame('2027-03-14', $member->refresh()->membership_expires_at->toDateString());
    }

    public function test_backdated_payment_starts_period_on_paid_date(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin)->post(route('admin.members.payments.store', $member), [
            'amount' => 150, 'payment_method' => 'bank_transfer', 'paid_on' => '2026-02-01',
        ]);

        $member->refresh();
        $this->assertSame('2026-02-01', $member->membership_started_at->toDateString());
        $this->assertSame('2027-01-31', $member->membership_expires_at->toDateString());
    }

    public function test_membership_period_setting_is_respected(): void
    {
        Setting::where('key', 'membership_period_years')->update(['value' => '2']);
        cache()->flush();

        $member = $this->member();
        $this->actingAs($this->admin)->post(route('admin.members.payments.store', $member), [
            'amount' => 300, 'payment_method' => 'cash', 'paid_on' => '2026-03-15',
        ]);

        $this->assertSame('2028-03-14', $member->refresh()->membership_expires_at->toDateString());
    }

    public function test_rejecting_payment_resets_status(): void
    {
        $member  = $this->member(['payment_status' => 'pending_verification']);
        $payment = $member->payments()->create(['amount' => 150, 'status' => 'pending']);

        $this->actingAs($this->admin)
            ->post(route('admin.members.payments.reject', [$member, $payment]), ['notes' => 'Wrong amount']);

        $this->assertSame('rejected', $payment->refresh()->status);
        $this->assertSame('Wrong amount', $payment->notes);
        $this->assertSame('unpaid', $member->refresh()->payment_status);
        $this->assertNull($member->membership_expires_at);
    }

    public function test_legacy_proof_without_payment_record_can_be_verified(): void
    {
        $member = $this->member([
            'payment_status' => 'pending_verification',
            'payment_proof'  => 'payment-proofs/old.pdf',
        ]);

        $this->actingAs($this->admin)->post(route('admin.members.verify-payment', $member));

        $member->refresh();
        $this->assertSame('paid', $member->payment_status);
        $this->assertNotNull($member->membership_expires_at);
        $this->assertSame('payment-proofs/old.pdf', $member->payments()->first()->payment_proof);
    }

    public function test_payment_of_another_member_cannot_be_verified(): void
    {
        $member  = $this->member();
        $other   = $this->member(['email' => 'other@example.com']);
        $payment = $other->payments()->create(['amount' => 150, 'status' => 'pending']);

        $this->actingAs($this->admin)
            ->post(route('admin.members.payments.verify', [$member, $payment]))
            ->assertNotFound();
    }

    public function test_admin_member_page_shows_payments(): void
    {
        $member = $this->member(['membership_expires_at' => '2026-12-31']);
        $member->payments()->create(['amount' => 150, 'status' => 'verified', 'reference' => 'REF-42']);

        $this->actingAs($this->admin)
            ->get(route('admin.members.show', $member))
            ->assertOk()
            ->assertSee('REF-42')
            ->assertSee('Valid until Dec 31, 2026');
    }

    public function test_membership_numbers_do_not_repeat_after_deletion(): void
    {
        $this->member(['email' => 'a@example.com', 'membership_number' => 'HIA-2026/001', 'approved_at' => now()]);
        $this->member(['email' => 'b@example.com', 'membership_number' => 'HIA-2026/003', 'approved_at' => now()]);

        $this->assertSame('HIA-2026/004', Member::generateMembershipNumber());
    }

    public function test_membership_numbers_use_new_format_and_restart_each_year(): void
    {
        $this->assertSame('HIA-2026/001', Member::generateMembershipNumber());

        $this->member(['email' => 'a@example.com', 'membership_number' => 'HIA-2026/042']);
        $this->assertSame('HIA-2026/043', Member::generateMembershipNumber());
        Carbon::setTestNow('2027-01-02');
        $this->assertSame('HIA-2027/001', Member::generateMembershipNumber());

        // Past 999 the count simply grows.
        Carbon::setTestNow('2026-06-01');
        $this->member(['email' => 'b@example.com', 'membership_number' => 'HIA-2026/999']);
        $this->assertSame('HIA-2026/1000', Member::generateMembershipNumber());
    }

    public function test_old_style_numbers_are_normalised(): void
    {
        $this->assertSame('HIA-2026/001', Member::normalizeNumber('HIAS-2026-0001'));
        $this->assertSame('HIA-2026/123', Member::normalizeNumber(' hias-2026-0123 '));
        $this->assertSame('HIA-2026/007', Member::normalizeNumber('hiab 26 00007'));
        $this->assertSame('HIA-2026/007', Member::normalizeNumber('HIAB2600007'));
        $this->assertSame('HIA-2026/001', Member::normalizeNumber('hia-2026/001'));
        $this->assertSame('HIA-2026/001', Member::normalizeNumber('HIA 2026 1'));
        $this->assertSame('HIA-2026/015', Member::normalizeNumber('HIA2026015'));
    }
}
