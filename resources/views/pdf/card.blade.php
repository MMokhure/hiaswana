<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Membership Card</title>
@php
  $since = ($member->membership_started_at ?? $member->approved_at)?->format('m/y');
  $until = $member->membership_expires_at?->format('m/y');
  $good  = $member->isInGoodStanding();
  // HIAB2600001 -> "HIAB 26 00001" for readability; plain value otherwise.
  $number = preg_match('/^(HIAB)(\d{2})(\d{5})$/', (string) $member->membership_number, $p)
      ? "{$p[1]} {$p[2]} {$p[3]}" : $member->membership_number;
@endphp
<style>
  @page { margin: 0; }
  * { margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, sans-serif; }
  .card { width: 85.6mm; height: 53.8mm; position: relative; overflow: hidden; }
  .page-break { page-break-after: always; }

  /* ── Front ─────────────────────────────────────────── */
  .front { background: #1B3A82; color: #fff; }
  .front .panel { position: absolute; left: 0; top: 0; width: 85.6mm; height: 53.8mm; background: #264A9D; }
  .front .wedge { position: absolute; right: -18mm; top: -22mm; width: 62mm; height: 62mm; border-radius: 31mm; background: #2E57B3; }
    .dot { position: absolute; width: 2.4mm; height: 2.4mm; border-radius: 1.2mm; }
  .front .stripe { position: absolute; left: 0; top: 52.2mm; width: 85.6mm; height: 1.6mm; background: #47C4F2; }

  .front .logo { position: absolute; left: 4.5mm; top: 4mm; background: #fff; border-radius: 1.6mm; padding: 0.8mm 1.4mm; }
  .front .logo img { height: 7.2mm; }
  .front .kind { position: absolute; right: 4.5mm; top: 4.6mm; text-align: right; }
  .front .kind .t1 { font-size: 6pt; font-weight: bold; letter-spacing: 1.2pt; color: #47C4F2; }
  .front .kind .t2 { font-size: 4.6pt; color: #C9DBF5; letter-spacing: 0.3pt; margin-top: 0.4mm; }

  .front .name { position: absolute; left: 4.5mm; top: 17.5mm; width: 76mm; font-size: 11.5pt; font-weight: bold; line-height: 1.1; }
  .front .num-label { position: absolute; left: 4.5mm; top: 26.2mm; font-size: 4.4pt; letter-spacing: 0.9pt; color: #9FBCE8; }
  .front .num { position: absolute; left: 4.5mm; top: 28.2mm; font-family: DejaVu Sans Mono, monospace; font-size: 12.5pt; font-weight: bold; letter-spacing: 1.4pt; color: #ffffff; }

  .front .facts { position: absolute; left: 4.5mm; top: 39.6mm; }
  .front .facts td { padding-right: 5.5mm; vertical-align: bottom; }
  .front .lbl { font-size: 4.2pt; letter-spacing: 0.8pt; color: #9FBCE8; }
  .front .val { font-size: 7pt; font-weight: bold; margin-top: 0.5mm; }
  .chip { display: inline-block; background: #47C4F2; color: #12306E; font-size: 5.6pt; font-weight: bold; letter-spacing: 0.6pt; padding: 0.5mm 1.8mm; border-radius: 1.2mm; }
  .front .status { position: absolute; right: 4.5mm; top: 30mm; font-size: 5pt; font-weight: bold; padding: 0.6mm 1.8mm; border-radius: 1.2mm; }
  .ok   { background: #DCFCE7; color: #166534; }
  .warn { background: #FEE2E2; color: #991B1B; }

  /* ── Back ──────────────────────────────────────────── */
  .back { background: #ffffff; color: #1f2937; }
  .back .band { position: absolute; left: 0; top: 0; width: 85.6mm; height: 7mm; background: #264A9D; border-bottom: 0.9mm solid #47C4F2; }
  .back .band div { position: absolute; left: 4.5mm; top: 2mm; font-size: 5.6pt; font-weight: bold; color: #fff; letter-spacing: 0.9pt; }
  .back .band span { position: absolute; right: 4.5mm; top: 2.2mm; font-size: 5pt; color: #C9DBF5; }
  .back .qr { position: absolute; left: 4mm; top: 10.5mm; width: 25mm; text-align: center; }
  .back .qr img { width: 25mm; height: 25mm; }
  .back .qr .cap { font-size: 4.4pt; color: #6b7280; margin-top: 0.5mm; }
  .back .info { position: absolute; left: 32mm; top: 11mm; width: 50mm; }
  .back h4 { font-size: 6.4pt; color: #264A9D; margin-bottom: 1mm; }
  .back p { font-size: 4.9pt; line-height: 1.45; color: #374151; }
  .back .url { font-size: 5.4pt; font-weight: bold; color: #264A9D; margin-top: 0.8mm; }
  .back .sig { position: absolute; left: 32mm; top: 33mm; width: 48mm; border-top: 0.25mm solid #9ca3af; padding-top: 0.6mm; font-size: 4.5pt; color: #6b7280; }
  .back .foot { position: absolute; left: 0; top: 46.4mm; height: 4.6mm; width: 76.6mm; background: #F2F6FC; padding: 1.4mm 4.5mm; font-size: 4.3pt; color: #6b7280; line-height: 1.35; }
</style></head><body>

{{-- FRONT --}}
@php $nameLen = mb_strlen($member->full_name); @endphp
<div class="card front page-break">
  <div class="panel"></div>
  <div class="wedge"></div>
  @if($nameLen <= 22)
  {{-- dot motif from the logo --}}
  <div class="dot" style="right:22mm;top:16mm;background:#47C4F2"></div>
  <div class="dot" style="right:18.4mm;top:16mm;background:#5B7FD1"></div>
  <div class="dot" style="right:14.8mm;top:16mm;background:#47C4F2"></div>
  <div class="dot" style="right:18.4mm;top:19.6mm;background:#47C4F2"></div>
  <div class="dot" style="right:14.8mm;top:19.6mm;background:#5B7FD1"></div>
  <div class="dot" style="right:11.2mm;top:19.6mm;background:#47C4F2"></div>
  <div class="dot" style="right:14.8mm;top:23.2mm;background:#47C4F2"></div>
  @endif
  <div class="stripe"></div>

  <div class="logo">@if($logo)<img src="{{ $logo }}">@else<strong style="color:#264A9D;font-size:8pt">HIASWANA</strong>@endif</div>
  <div class="kind">
    <div class="t1">MEMBERSHIP CARD</div>
    <div class="t2">Health Informatics Association of Botswana</div>
  </div>

  <div class="name" style="font-size: {{ $nameLen > 34 ? '7pt' : ($nameLen > 28 ? '8pt' : ($nameLen > 22 ? '9.5pt' : '11.5pt')) }}">{{ \Illuminate\Support\Str::limit($member->full_name, 48) }}</div>
  <div class="num-label">MEMBERSHIP NUMBER</div>
  <div class="num">{{ $number }}</div>

  <table class="facts"><tr>
    <td><div class="lbl">CATEGORY</div><div class="val"><span class="chip">{{ strtoupper($member->category) }}</span></div></td>
    <td><div class="lbl">MEMBER SINCE</div><div class="val">{{ $since ?? '—' }}</div></td>
    <td><div class="lbl">VALID THRU</div><div class="val">{{ $until ?? '—' }}</div></td>
  </tr></table>
  <div class="status {{ $good ? 'ok' : 'warn' }}">{{ $good ? 'ACTIVE' : 'RENEWAL DUE' }}</div>
</div>

{{-- BACK --}}
<div class="card back">
  <div class="band"><div>HIASWANA</div><span>{{ parse_url(url('/'), PHP_URL_HOST) }}</span></div>

  <div class="qr">
    <img src="{{ $qr }}">
    <div class="cap">{{ $member->membership_number }}</div>
  </div>

  <div class="info">
    <h4>Verify this membership</h4>
    <p>Scan the QR code with a phone camera to see this member's current standing, or visit</p>
    <div class="url">{{ preg_replace('~^https?://~', '', url('/verify')) }}</div>
    <p style="margin-top:0.8mm">and enter the membership number and surname.</p>
  </div>

  <div class="sig">{{ setting('doc_signatory_title', 'Secretary General, HIASWANA') }}</div>

  <div class="foot">
    {{ setting('doc_card_footer', 'This card remains the property of HIASWANA.') }}
    If found, please return to {{ setting('contact_email', 'info@hiaswana.co.bw') }}@if(setting('contact_phone')) &middot; {{ setting('contact_phone') }}@endif.
  </div>
</div>
</body></html>
