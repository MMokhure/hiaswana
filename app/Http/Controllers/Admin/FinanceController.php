<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\MembershipPayment;
use App\Models\OnlinePayment;
use App\Support\Branding;
use App\Support\Notifier;
use App\Support\Receipts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    // ── All membership payments ─────────────────────────────────────────────

    public function payments(Request $request)
    {
        $query = $this->paymentQuery($request)->with('member', 'verifier');

        $totals = [
            'count'    => (clone $query)->count(),
            'verified' => (float) (clone $query)->where('status', 'verified')->sum('amount'),
            'pending'  => (float) (clone $query)->where('status', 'pending')->sum('amount'),
        ];
        $pendingCount = MembershipPayment::pending()->count();
        $payments = $query->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('paid_on')->latest('id')->paginate(30)->withQueryString();
        $unmatched = OnlinePayment::where('status', 'paid')->where('purpose', 'membership')
            ->whereNull('membership_payment_id')->latest()->get();

        return view('admin.finance.payments', compact('payments', 'totals', 'pendingCount', 'unmatched'));
    }

    public function exportPayments(Request $request): StreamedResponse
    {
        $rows = $this->paymentQuery($request)->with('member')->orderBy('paid_on')->get();

        return $this->csv('hiaswana-payments-' . now()->format('Y-m-d') . '.csv',
            ['Receipt', 'Paid on', 'Member', 'Membership No.', 'Category', 'Amount', 'Currency', 'Method', 'Source', 'Reference', 'Status', 'Period start', 'Period end'],
            $rows->map(fn ($p) => [
                $p->receipt_number, $p->paid_on?->format('Y-m-d'), $p->member?->full_name, $p->member?->membership_number,
                $p->member?->category, $p->amount, $p->currency, $p->methodLabel(), $p->source, $p->reference, $p->status,
                $p->period_start?->format('Y-m-d'), $p->period_end?->format('Y-m-d'),
            ]));
    }

    public function paymentReceipt(MembershipPayment $payment)
    {
        abort_unless($payment->status === 'verified' && $payment->receipt_number, 404);
        return Receipts::pdf($payment)->stream("receipt-{$payment->receipt_number}.pdf");
    }

    public function emailPaymentReceipt(MembershipPayment $payment)
    {
        abort_unless($payment->status === 'verified' && $payment->receipt_number, 404);
        $sent = Notifier::paymentReceipt($payment->load('member'), force: true);

        return back()->with($sent ? 'success' : 'error', $sent
            ? 'Receipt emailed to ' . $payment->member->email . '.'
            : 'The receipt could not be emailed.');
    }

    private function paymentQuery(Request $request)
    {
        $q = MembershipPayment::query();

        if ($s = $request->get('status')) {
            $q->where('status', $s);
        }
        if ($m = $request->get('method')) {
            $q->where('payment_method', $m);
        }
        if ($c = $request->get('category')) {
            $q->whereHas('member', fn ($w) => $w->where('category', $c));
        }
        if ($from = $request->get('from')) {
            $q->whereDate('paid_on', '>=', $from);
        }
        if ($to = $request->get('to')) {
            $q->whereDate('paid_on', '<=', $to);
        }
        if ($search = $request->get('search')) {
            $q->where(fn ($w) => $w->where('reference', 'like', "%{$search}%")
                ->orWhere('receipt_number', 'like', "%{$search}%")
                ->orWhereHas('member', fn ($m) => $m->where('name', 'like', "%{$search}%")
                    ->orWhere('surname', 'like', "%{$search}%")
                    ->orWhere('membership_number', 'like', "%{$search}%")));
        }

        return $q;
    }

    // ── Income report ───────────────────────────────────────────────────────

    public function report(Request $request)
    {
        return view('admin.finance.report', $this->reportData($request));
    }

    public function reportPdf(Request $request)
    {
        $data = $this->reportData($request);
        return Pdf::loadView('pdf.income-report', $data + ['logo' => Branding::logoDataUri()])
            ->setPaper('a4', 'landscape')->download("hiaswana-income-{$data['year']}.pdf");
    }

    public function reportCsv(Request $request): StreamedResponse
    {
        $d = $this->reportData($request);
        $header = array_merge(['Month'], $d['columns'], ['Donations', 'Total']);
        $rows = collect($d['months'])->map(fn ($row, $month) => array_merge(
            [$row['label']], array_map(fn ($c) => $row['by_category'][$c] ?? 0, $d['columns']), [$row['donations'], $row['total']]
        ))->values();

        return $this->csv("hiaswana-income-{$d['year']}.csv", $header, $rows);
    }

    private function reportData(Request $request): array
    {
        $year = (int) $request->get('year', now()->year);
        $columns = ['Professional', 'Student', 'Associate', 'Institutional'];

        $payments = MembershipPayment::verified()->with('member:id,category')
            ->whereYear('paid_on', $year)->get();
        $donations = Donation::whereYear('received_on', $year)->get();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['label' => Carbon::create($year, $m, 1)->format('F'), 'by_category' => [], 'donations' => 0.0, 'total' => 0.0, 'count' => 0];
        }
        foreach ($payments as $p) {
            $m = $p->paid_on->month;
            $cat = $p->member?->category ?? 'Other';
            if (! in_array($cat, $columns, true)) {
                $columns[] = $cat;
            }
            $months[$m]['by_category'][$cat] = ($months[$m]['by_category'][$cat] ?? 0) + (float) $p->amount;
            $months[$m]['total'] += (float) $p->amount;
            $months[$m]['count']++;
        }
        foreach ($donations as $d) {
            $m = $d->received_on->month;
            $months[$m]['donations'] += (float) $d->amount;
            $months[$m]['total'] += (float) $d->amount;
        }

        $byMethod = $payments->groupBy(fn ($p) => $p->methodLabel())->map->sum('amount')
            ->mergeRecursive($donations->groupBy(fn ($d) => $d->methodLabel())->map->sum('amount'))
            ->map(fn ($v) => is_array($v) ? array_sum($v) : (float) $v)->sortDesc();

        $categoryTotals = collect($columns)->mapWithKeys(fn ($c) => [$c => collect($months)->sum(fn ($r) => $r['by_category'][$c] ?? 0)]);

        $years = collect([now()->year])
            ->merge(MembershipPayment::verified()->whereNotNull('paid_on')->pluck('paid_on')->map->year)
            ->merge(Donation::pluck('received_on')->map->year)
            ->unique()->sortDesc()->values();

        return [
            'year'            => $year,
            'years'           => $years,
            'columns'         => $columns,
            'months'          => $months,
            'categoryTotals'  => $categoryTotals,
            'donationTotal'   => (float) $donations->sum('amount'),
            'membershipTotal' => (float) $payments->sum('amount'),
            'grandTotal'      => (float) $payments->sum('amount') + (float) $donations->sum('amount'),
            'paymentCount'    => $payments->count(),
            'donationCount'   => $donations->count(),
            'byMethod'        => $byMethod,
            'currency'        => \App\Models\Member::feeCurrency(),
            'pendingTotal'    => (float) MembershipPayment::pending()->sum('amount'),
        ];
    }

    private function csv(string $filename, array $header, $rows): StreamedResponse
    {
        return response()->stream(function () use ($header, $rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, $header);
            foreach ($rows as $r) {
                fputcsv($h, $r);
            }
            fclose($h);
        }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => "attachment; filename=\"{$filename}\""]);
    }
}
