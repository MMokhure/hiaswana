<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\OnlinePayment;
use App\Support\OnlinePayments;
use App\Support\PayGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OnlinePaymentController extends Controller
{
    public const CATEGORIES = ['Professional', 'Student', 'Associate', 'Institutional'];

    public function form(Request $request)
    {
        if (! PayGate::enabled()) {
            // No PayWeb3 account configured: use the PayLink / bank details on the membership page.
            return redirect('/membership#payment');
        }

        $fees = collect(self::CATEGORIES)->mapWithKeys(fn ($c) => [$c => Member::feeForCategory($c)])->filter(fn ($f) => $f > 0);

        return view('pay', [
            'fees'     => $fees,
            'currency' => Member::feeCurrency(),
            'purpose'  => $request->query('purpose') === 'donation' ? 'donation' : 'membership',
        ]);
    }

    public function start(Request $request)
    {
        abort_unless(PayGate::enabled(), 404);

        $data = $request->validate([
            'purpose'           => ['required', 'in:membership,donation'],
            'payer_name'        => ['required', 'string', 'max:255'],
            'payer_email'       => ['required', 'email', 'max:255'],
            'membership_number' => ['nullable', 'string', 'max:30'],
            'category'          => ['exclude_unless:purpose,membership', 'required', 'in:' . implode(',', self::CATEGORIES)],
            'amount'            => ['exclude_unless:purpose,donation', 'required', 'numeric', 'min:10', 'max:100000'],
        ]);

        $amount = $data['purpose'] === 'membership'
            ? Member::feeForCategory($data['category'])
            : round((float) $data['amount'], 2);
        abort_if($amount <= 0, 422, 'There is no fee for that category.');

        $online = OnlinePayment::create([
            'reference'         => 'HIAS-' . strtoupper(Str::random(12)),
            'purpose'           => $data['purpose'],
            'payer_name'        => $data['payer_name'],
            'payer_email'       => $data['payer_email'],
            'membership_number' => ! empty($data['membership_number']) ? Member::normalizeNumber($data['membership_number']) : null,
            'amount'            => $amount,
            'currency'          => Member::feeCurrency(),
            'status'            => 'initiated',
        ]);

        try {
            $redirect = PayGate::initiate($online);
        } catch (\Throwable $e) {
            Log::error('PayGate initiate failed', ['reference' => $online->reference, 'error' => $e->getMessage()]);
            $online->update(['status' => 'failed', 'result_desc' => Str::limit($e->getMessage(), 250)]);

            return back()->withInput()->withErrors(['payment' => 'We could not reach the payment gateway. Please try again shortly, or pay by bank transfer.']);
        }

        $online->update(['pay_request_id' => $redirect['PAY_REQUEST_ID']]);

        // The page auto-submits a form to PayGate, so let this one response post there.
        $request->attributes->set('csp_form_action', 'https://secure.paygate.co.za');

        return view('pay-redirect', ['action' => PayGate::PROCESS_URL, 'fields' => $redirect]);
    }

    /** PayGate sends the payer back here (POST, cross-site, so no session or CSRF token). */
    public function return(Request $request)
    {
        $fields = $request->only(['PAY_REQUEST_ID', 'TRANSACTION_STATUS', 'CHECKSUM']);
        $online = OnlinePayment::where('pay_request_id', (string) ($fields['PAY_REQUEST_ID'] ?? ''))->first();
        abort_unless($online, 404);

        $expected = PayGate::checksum([
            config('services.paygate.id'), $online->pay_request_id, (string) ($fields['TRANSACTION_STATUS'] ?? ''), $online->reference,
        ]);
        abort_unless(hash_equals($expected, strtolower((string) ($fields['CHECKSUM'] ?? ''))), 400);

        // The posted status is only a hint: confirm it directly with PayGate.
        try {
            $online = OnlinePayments::apply($online, PayGate::query($online));
        } catch (\Throwable $e) {
            Log::error('PayGate query failed', ['reference' => $online->reference, 'error' => $e->getMessage()]);
        }

        return redirect()->route('pay.result', $online->reference);
    }

    /** Server-to-server notification from PayGate. Must answer "OK". */
    public function notify(Request $request)
    {
        // The checksum covers every posted field in the order sent, so use the raw body order.
        parse_str((string) $request->getContent(), $fields);
        if (! $fields) {
            $fields = $request->post();
        }

        if (! PayGate::validChecksum($fields) || (string) ($fields['PAYGATE_ID'] ?? '') !== (string) config('services.paygate.id')) {
            Log::warning('PayGate notify with bad checksum', ['reference' => $fields['REFERENCE'] ?? null]);
            return response('OK', 200, ['Content-Type' => 'text/plain']);
        }

        $online = OnlinePayment::where('reference', (string) ($fields['REFERENCE'] ?? ''))
            ->where('pay_request_id', (string) ($fields['PAY_REQUEST_ID'] ?? ''))->first();

        if ($online) {
            OnlinePayments::apply($online, $fields);
        }

        return response('OK', 200, ['Content-Type' => 'text/plain']);
    }

    public function result(string $reference)
    {
        $online = OnlinePayment::where('reference', $reference)->firstOrFail();

        return view('pay-result', ['online' => $online]);
    }
}
