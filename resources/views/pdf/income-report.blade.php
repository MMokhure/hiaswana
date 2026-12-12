<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Income Report {{ $year }}</title>
@include('pdf._styles')
<style>
  @page { margin: 12mm 12mm 16mm 12mm; }
  .pfoot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #6b7280; }
  .pfoot .num:after { content: "Page " counter(page); }
  .grid td, .grid th { text-align: right; }
  .grid td:first-child, .grid th:first-child { text-align: left; }
  .grid tfoot td { font-weight: bold; border-top: 2px solid #264A9D; background: #eef3fb; }
  .kpi td { padding: 6px 22px 6px 0; vertical-align: top; }
  .kpi .v { font-size: 13pt; font-weight: bold; color: #264A9D; }
</style>
</head><body>
<div class="pfoot"><table width="100%"><tr>
  <td>{{ setting('doc_org_name', 'HIASWANA') }}: income report {{ $year }}. Verified membership payments and recorded donations only.</td>
  <td align="right"><span class="num"></span></td>
</tr></table></div>

<table class="brand-bar" width="100%"><tr>
  <td width="110">@if($logo)<img src="{{ $logo }}" height="40">@endif</td>
  <td><h2>{{ setting('doc_org_name', 'HIASWANA') }}</h2><div class="muted">Income Report, {{ $year }}</div></td>
  <td align="right" class="muted">Generated {{ now()->format('d M Y H:i') }}</td>
</tr></table>

<table class="kpi"><tr>
  <td>Total income<br><span class="v">{{ $currency }} {{ number_format($grandTotal, 2) }}</span></td>
  <td>Membership fees<br><span class="v">{{ $currency }} {{ number_format($membershipTotal, 2) }}</span><br><span class="muted">{{ $paymentCount }} {{ Str::plural("payment", $paymentCount) }}</span></td>
  <td>Donations<br><span class="v">{{ $currency }} {{ number_format($donationTotal, 2) }}</span><br><span class="muted">{{ $donationCount }} {{ Str::plural("donation", $donationCount) }}</span></td>
</tr></table>
<br>
<table class="grid">
  <thead><tr>
    <th>Month</th>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach<th>Donations</th><th>Total</th>
  </tr></thead>
  <tbody>
  @foreach($months as $row)
    <tr>
      <td>{{ $row['label'] }}</td>
      @foreach($columns as $c)<td>{{ isset($row['by_category'][$c]) ? number_format($row['by_category'][$c], 2) : '–' }}</td>@endforeach
      <td>{{ $row['donations'] ? number_format($row['donations'], 2) : '–' }}</td>
      <td><strong>{{ $row['total'] ? number_format($row['total'], 2) : '–' }}</strong></td>
    </tr>
  @endforeach
  </tbody>
  <tfoot><tr>
    <td>Total ({{ $currency }})</td>
    @foreach($columns as $c)<td>{{ number_format($categoryTotals[$c], 2) }}</td>@endforeach
    <td>{{ number_format($donationTotal, 2) }}</td><td>{{ number_format($grandTotal, 2) }}</td>
  </tr></tfoot>
</table>

<br>
<table class="grid" style="width:50%">
  <thead><tr><th>Payment method</th><th>Amount ({{ $currency }})</th></tr></thead>
  <tbody>
  @forelse($byMethod as $method => $amount)
    <tr><td>{{ $method }}</td><td>{{ number_format($amount, 2) }}</td></tr>
  @empty
    <tr><td colspan="2">No income recorded.</td></tr>
  @endforelse
  </tbody>
</table>
</body></html>
