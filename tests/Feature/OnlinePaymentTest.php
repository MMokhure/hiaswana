<?php

namespace Tests\Feature;

use App\Mail\NoticeMail;
use App\Models\Donation;
use App\Models\Member;
use App\Models\OnlinePayment;
use App\Models\User;
use App\Support\PayGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const ID  = '10011072130';
    private const KEY = 'secret';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow('2026-03-15 10:00');
        config(['services.paygate.id' => self::ID, 'services.paygate.encryption_key' => self::KEY]);
        \App\Models\Setting::updateOrCreate(['key' => 'notify_admin_emails'], ['value' => 'treasurer@example.org', 'group' => 'notifications', 'label' => 'x', 'type' => 'text']);
        \Illuminate\Support\Facades\Cache::forget('site_settings');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Builds a PayGate-style reply: fields in order, then CHECKSUM over them. */
    private function reply(array $fields): string
    {
        $fields['CHECKSUM'] = md5(implode('', $fields) . self::KEY);
        return http_build_query($fields);
    }

    private function fakeGateway(string $status = '1', ?int $amountCents = null): void
    {
        Http::fake(function ($request) use ($status, $amountCents) {
            parse_str($request->body(), $sent);
            if (str_ends_with($request->url(), 'initiate.trans')) {
                // PayGate checks our checksum; mimic that.
                $check = $sent['CHECKSUM'];
                unset($sent['CHECKSUM']);
                if ($check !== md5(implode('', $sent) . self::KEY)) {
                    return Http::response('ERROR=DATA_CHK', 200);
                }
                return Http::response($this->reply([
                    'PAYGATE_ID' => self::ID, 'PAY_REQUEST_ID' => 'PRQ-' . $sent['REFERENCE'], 'REFERENCE' => $sent['REFERENCE'],
                ]), 200);
            }
            // query.trans
            $online = OnlinePayment::where('reference', $sent['REFERENCE'])->first();
            return Http::response($this->reply([
                'PAYGATE_ID' => self::ID, 'PAY_REQUEST_ID' => $sent['PAY_REQUEST_ID'], 'REFERENCE' => $sent['REFERENCE'],
                'TRANSACTION_STATUS' => $status, 'RESULT_CODE' => '990017', 'AUTH_CODE' => 'X1',
                'CURRENCY' => 'BWP', 'AMOUNT' => (string) ($amountCents ?? (int) round($online->amount * 100)),
                'RESULT_DESC' => $status === '1' ? 'Auth Done' : 'Declined', 'TRANSACTION_ID' => '12345', 'RISK_INDICATOR' => 'AX',
                'PAY_METHOD' => 'CC', 'PAY_METHOD_DETAIL' => 'Visa',
            ]), 200);
        });
    }

    private function start(array $data): OnlinePayment
    {
        $res = $this->post(route('pay.start'), $data + ['payer_name' => 'Neo Kgosi', 'payer_email' => 'neo@example.com'])
            ->assertOk()->assertSee(PayGate::PROCESS_URL)->assertSee('PAY_REQUEST_ID');
        $this->assertStringContainsString("form-action 'self' https://secure.paygate.co.za", $res->headers->get('Content-Security-Policy'));

        return OnlinePayment::latest('id')->firstOrFail();
    }

    private function returnFromGateway(OnlinePayment $online, string $status = '1')
    {
        return $this->post(route('pay.return'), [
            'PAY_REQUEST_ID' => $online->pay_request_id, 'TRANSACTION_STATUS' => $status,
            'CHECKSUM' => md5(self::ID . $online->pay_request_id . $status . $online->reference . self::KEY),
        ]);
    }

    private function approvedMember(array $attrs = []): Member
    {
        return Member::create(array_merge([
            'name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional',
            'status' => 'approved', 'approved_at' => now(), 'membership_number' => 'HIA-2026/001',
        ], $attrs));
    }

    public function test_pay_page_falls_back_when_not_configured(): void
    {
        config(['services.paygate.id' => null]);
        $this->get('/pay')->assertRedirect('/membership#payment');
        $this->post('/pay', [])->assertNotFound();
    }

    public function test_membership_amount_comes_from_category_not_the_form(): void
    {
        $this->fakeGateway();
        $online = $this->start(['purpose' => 'membership', 'category' => 'Student', 'amount' => '1']);

        $this->assertSame('150.00', $online->amount);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'initiate.trans') && $r['AMOUNT'] === '15000' && $r['CURRENCY'] === 'BWP'
            && $r['RETURN_URL'] === route('pay.return') && $r['NOTIFY_URL'] === route('pay.notify'));
    }

    public function test_successful_payment_renews_member_and_emails_receipt(): void
    {
        $member = $this->approvedMember();
        $this->fakeGateway('1');
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional', 'membership_number' => 'hiab 2600001']);

        $this->returnFromGateway($online)->assertRedirect(route('pay.result', $online->reference));

        $online->refresh();
        $this->assertSame('paid', $online->status);
        $payment = $member->payments()->firstOrFail();
        $this->assertSame('verified', $payment->status);
        $this->assertSame('online', $payment->source);
        $this->assertNotNull($payment->receipt_number);
        $this->assertSame('2027-03-14', $member->fresh()->membership_expires_at->toDateString());
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->kind === 'receipt');

        $this->get(route('pay.result', $online->reference))->assertOk()->assertSee('data-pay-status="paid"', false);
    }

    public function test_return_and_notify_together_record_the_payment_once(): void
    {
        $member = $this->approvedMember();
        $this->fakeGateway('1');
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional']);

        $notify = [
            'PAYGATE_ID' => self::ID, 'PAY_REQUEST_ID' => $online->pay_request_id, 'REFERENCE' => $online->reference,
            'TRANSACTION_STATUS' => '1', 'RESULT_CODE' => '990017', 'AUTH_CODE' => 'X1', 'CURRENCY' => 'BWP',
            'AMOUNT' => '50000', 'RESULT_DESC' => 'Auth Done', 'TRANSACTION_ID' => '12345',
        ];
        $notify['CHECKSUM'] = md5(implode('', $notify) . self::KEY);

        $this->call('POST', route('pay.notify'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], http_build_query($notify))
            ->assertOk()->assertSeeText('OK');
        $this->returnFromGateway($online);
        $this->call('POST', route('pay.notify'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], http_build_query($notify));

        $this->assertSame(1, $member->payments()->count());
        $this->assertSame('2027-03-14', $member->fresh()->membership_expires_at->toDateString());
    }

    public function test_notify_with_bad_checksum_changes_nothing(): void
    {
        $this->approvedMember();
        $this->fakeGateway();
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional']);

        $this->post(route('pay.notify'), [
            'PAYGATE_ID' => self::ID, 'PAY_REQUEST_ID' => $online->pay_request_id, 'REFERENCE' => $online->reference,
            'TRANSACTION_STATUS' => '1', 'CHECKSUM' => md5('forged'),
        ])->assertOk();

        $this->assertSame('initiated', $online->fresh()->status);
    }

    public function test_return_with_bad_checksum_is_rejected(): void
    {
        $this->fakeGateway();
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional']);
        $this->post(route('pay.return'), ['PAY_REQUEST_ID' => $online->pay_request_id, 'TRANSACTION_STATUS' => '1', 'CHECKSUM' => 'nope'])
            ->assertStatus(400);
        $this->assertSame('initiated', $online->fresh()->status);
    }

    public function test_return_trusts_the_query_not_the_posted_status(): void
    {
        $member = $this->approvedMember();
        $this->fakeGateway('2'); // the gateway says declined
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional']);

        $this->returnFromGateway($online, '1'); // a tampered "approved" with a valid-looking checksum

        $this->assertSame('declined', $online->fresh()->status);
        $this->assertSame(0, $member->payments()->count());
        $this->get(route('pay.result', $online->reference))->assertSee('Payment declined');
    }

    public function test_amount_mismatch_is_not_recorded(): void
    {
        $member = $this->approvedMember();
        $this->fakeGateway('1', 100);
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional']);
        $this->returnFromGateway($online);

        $this->assertSame('failed', $online->fresh()->status);
        $this->assertSame(0, $member->payments()->count());
    }

    public function test_applicant_payment_waits_for_approval(): void
    {
        $applicant = Member::create(['name' => 'Neo', 'email' => 'Neo@Example.com', 'category' => 'Student']);
        $this->fakeGateway('1');
        $online = $this->start(['purpose' => 'membership', 'category' => 'Student']);
        $this->returnFromGateway($online);

        $payment = $applicant->payments()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertNull($applicant->fresh()->membership_expires_at);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->kind === 'admin_new_payment');
    }

    public function test_unmatched_payment_is_flagged_for_admins(): void
    {
        $this->fakeGateway('1');
        $online = $this->start(['purpose' => 'membership', 'category' => 'Professional', 'membership_number' => 'HIA-2026/999']);
        $this->returnFromGateway($online);

        $this->assertSame('paid', $online->fresh()->status);
        $this->assertNull($online->fresh()->membership_payment_id);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->kind === 'admin_unmatched_payment');

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertSee('could not be matched')->assertSee($online->reference);
    }

    public function test_online_donation_creates_donation_with_receipt(): void
    {
        $this->fakeGateway('1');
        $online = $this->start(['purpose' => 'donation', 'amount' => '250']);
        $this->returnFromGateway($online);

        $d = Donation::firstOrFail();
        $this->assertSame('250.00', $d->amount);
        $this->assertSame('online', $d->source);
        $this->assertSame($d->id, $online->fresh()->donation_id);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->kind === 'donation_receipt' && $m->hasTo('neo@example.com'));
    }

    public function test_gateway_error_returns_to_form(): void
    {
        Http::fake(['*' => Http::response('ERROR=PGID_NOT_EN', 200)]);
        $this->from('/pay')->post(route('pay.start'), [
            'purpose' => 'membership', 'category' => 'Student', 'payer_name' => 'Neo', 'payer_email' => 'neo@example.com',
        ])->assertRedirect('/pay')->assertSessionHasErrors('payment');
        $this->assertSame('failed', OnlinePayment::first()->status);
    }

    public function test_pay_form_renders(): void
    {
        $this->get('/pay?purpose=donation')->assertOk()->assertSee('Continue to secure payment')->assertSee('Student: BWP 150.00');
        $this->get('/membership')->assertOk()->assertSee(route('pay.form'));
    }

    public function test_form_errors_redirect_back_instead_of_error_page(): void
    {
        $this->from('/membership')->post('/membership', [])
            ->assertRedirect('/membership')->assertSessionHasErrors(['name', 'email']);
        $this->from('/pay')->post('/pay', ['purpose' => 'donation', 'amount' => '5'])
            ->assertRedirect('/pay')->assertSessionHasErrors(['amount', 'payer_name']);
    }
}
