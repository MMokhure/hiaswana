<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $letter->reference ?? 'Draft letter' }}</title>
@include('pdf._styles')
<style>
  @page { margin: 16mm 20mm 24mm 20mm; }
  body { font-size: 10.5pt; line-height: 1.55; }
  p { margin: 0 0 9px; }
  ul { margin: 0 0 9px 0; padding-left: 18px; }
  li { margin-bottom: 3px; }
  .meta td { padding: 1px 0; font-size: 10pt; }
  .subject { font-weight: bold; color: #264A9D; text-transform: uppercase; margin: 12px 0 10px; font-size: 10.5pt; }
  .verify { border-top: 1px solid #e5e7eb; position: fixed; bottom: -14mm; left: 0; right: 0; font-size: 7.5pt; color: #6b7280; padding-top: 4px; }
  .watermark { position: fixed; top: 95mm; left: 0; right: 0; text-align: center; font-size: 72pt; font-weight: bold;
               color: #b91c1c; opacity: 0.10; transform: rotate(-30deg); letter-spacing: 6px; }
  .signature { margin-top: 40px; }
  .letter-body h2 { font-size: 13pt; margin: 12px 0 6px; }
  .letter-body h3 { font-size: 11.5pt; margin: 10px 0 5px; }
  .letter-body h4 { font-size: 10.5pt; margin: 8px 0 4px; color: #1f2937; }
  .letter-body ol { margin: 0 0 9px 0; padding-left: 20px; }
  .letter-body blockquote { margin: 0 0 9px 0; padding: 4px 12px; border-left: 3px solid #47C4F2; color: #374151; }
  .letter-body a { color: #264A9D; }
  .ql-align-center { text-align: center; } .ql-align-right { text-align: right; } .ql-align-justify { text-align: justify; }
  .ql-indent-1 { padding-left: 2em; } .ql-indent-2 { padding-left: 4em; } .ql-indent-3 { padding-left: 6em; } .ql-indent-4 { padding-left: 8em; }
</style>
@include('pdf._screen')
</head><body>
@if($preview)<div class="watermark">DRAFT</div>@endif
@if($letter->isVoid())<div class="watermark">VOID</div>@endif

<table class="brand-bar" width="100%"><tr>
  <td width="125">@if($logo)<img src="{{ $logo }}" height="50">@endif</td>
  <td style="padding-left:8px">
    <h2 style="font-size:13pt">{{ setting('doc_org_name', 'HIASWANA') }}</h2>
    <div class="muted" style="font-size:8.5pt">{!! nl2br(e(setting('doc_org_address', ''))) !!}</div>
  </td>
  <td align="right" class="muted" style="font-size:8.5pt">
    {{ setting('contact_email', 'info@hiaswana.co.bw') }}<br>{{ setting('contact_phone', '') }}
  </td>
</tr></table>

<table class="meta" width="100%"><tr>
  <td>{{ $letter->letter_date->format('d F Y') }}</td>
  <td align="right">Ref: <strong>{{ $letter->reference ?? 'DRAFT' }}</strong></td>
</tr></table>

<p style="margin-top:12px">
  <strong>{{ $letter->recipient_name }}</strong>
  @if($letter->recipient_address)<br>{!! nl2br(e($letter->recipient_address)) !!}@endif
</p>

@if($salute)<p style="margin-top:12px">{{ $salute }}</p>@endif

@if($subject)<div class="subject">RE: {{ $subject }}</div>@endif

<div class="letter-body">{{ $body }}</div>

<p style="margin-top:16px">{{ $letter->closing ?: 'Yours sincerely,' }}</p>
<div class="signature">
  <strong>{{ $letter->signatory_name ?: setting('doc_signatory_name', 'The Secretary General') }}</strong><br>
  {{ $letter->signatory_title ?: setting('doc_signatory_title', 'Secretary General, HIASWANA') }}
</div>
@if($letter->cc)<p style="margin-top:14px; font-size:9pt">cc: {{ $letter->cc }}</p>@endif

<div class="verify">
  <table width="100%"><tr>
    <td>
      @if($qr)
        Verify this letter: scan the QR code or visit {{ route('letters.lookup') }} and enter reference
        <strong>{{ $letter->reference }}</strong> with check code <strong>{{ $letter->checkCode() }}</strong>.
      @else
        Draft: not yet issued, has no reference and cannot be verified.
      @endif
    </td>
    @if($qr)<td width="52" align="right"><img src="{{ $qr }}" width="46" height="46"></td>@endif
  </tr></table>
</div>
</body></html>
