<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Receipt {{ $number }}</title>
@include('pdf._styles')
<style>
  @page { margin: 12mm 12mm 14mm 12mm; }
  body { font-size: 9.5pt; }
  .title { font-size: 16pt; font-weight: bold; color: #264A9D; letter-spacing: 1pt; }
  .box { border: 1px solid #d6e4f5; background: #f5f9fd; padding: 8px 10px; margin-top: 10px; }
  .lines { width: 100%; margin-top: 12px; }
  .lines th { text-align: left; font-size: 8pt; color: #6b7280; border-bottom: 1px solid #d1d5db; padding: 4px 0; }
  .lines td { padding: 6px 0; border-bottom: 1px solid #eef2f7; vertical-align: top; }
  .total td { font-weight: bold; font-size: 11pt; border-bottom: 2px solid #264A9D; }
  .paid { display: inline-block; border: 2px solid #15803d; color: #15803d; font-weight: bold; padding: 3px 10px; letter-spacing: 2pt; font-size: 11pt; }
</style></head><body>
<table class="brand-bar" width="100%"><tr>
  <td width="95">@if($logo)<img src="{{ $logo }}" height="38">@endif</td>
  <td style="padding-left:6px">
    <div style="font-weight:bold;color:#264A9D">{{ setting('doc_org_name', 'HIASWANA') }}</div>
    <div class="muted" style="font-size:7.5pt">{!! nl2br(e(setting('doc_org_address', ''))) !!}</div>
  </td>
  <td align="right"><div class="title">RECEIPT</div><div class="muted">{{ $number }}</div></td>
</tr></table>

<table width="100%"><tr>
  <td style="vertical-align:top">
    <div class="muted" style="font-size:7.5pt">RECEIVED FROM</div>
    <div style="font-weight:bold">{{ $from_name }}</div>
    @foreach($from_extra as $line)<div class="muted" style="font-size:8.5pt">{{ $line }}</div>@endforeach
  </td>
  <td align="right" style="vertical-align:top">
    <div class="muted" style="font-size:7.5pt">RECEIPT DATE</div>
    <div>{{ \Illuminate\Support\Carbon::parse($date)->format('d F Y') }}</div>
    @if($paid_on)<div class="muted" style="font-size:7.5pt;margin-top:4px">PAYMENT DATE</div><div>{{ \Illuminate\Support\Carbon::parse($paid_on)->format('d F Y') }}</div>@endif
  </td>
</tr></table>

<table class="lines">
  <tr><th>Description</th><th style="text-align:right">Amount</th></tr>
  <tr><td>{{ $description }}</td><td align="right">{{ $currency }} {{ number_format($amount, 2) }}</td></tr>
  <tr class="total"><td>Total paid</td><td align="right">{{ $currency }} {{ number_format($amount, 2) }}</td></tr>
</table>

<div class="box">
  <table width="100%"><tr>
    <td>Payment method: <strong>{{ $method }}</strong>@if($reference)<br>Reference: <strong>{{ $reference }}</strong>@endif</td>
    <td align="right"><span class="paid">PAID</span></td>
  </tr></table>
</div>

<p class="muted" style="font-size:7.5pt;margin-top:14px">Thank you. This receipt was issued electronically by the HIASWANA membership system and is valid without a signature. Queries: {{ setting('contact_email', 'info@hiaswana.co.bw') }}.</p>
</body></html>
