<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $letter->reference ?? 'Draft letter' }}</title>
@include('pdf._styles')
@include('pdf._letter-styles')
<style>
  ul { margin: 0 0 11px 0; padding-left: 14mm; }
  li { margin-bottom: 2px; }
  .verify { border-top: 1px solid #e5e7eb; position: fixed; bottom: -15mm; left: 0; right: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7.5pt; line-height: 1.4; color: #6b7280; padding-top: 4px; }
  .watermark { position: fixed; top: 95mm; left: 0; right: 0; text-align: center; font-size: 72pt; font-weight: bold;
               color: #b91c1c; opacity: 0.10; transform: rotate(-30deg); letter-spacing: 6px; }
  .letter-body h2 { font-size: 13pt; margin: 12px 0 6px; }
  .letter-body h3 { font-size: 11.5pt; margin: 12px 0 6px; }
  .letter-body h4 { font-size: 11pt; margin: 12px 0 6px; }
  .letter-body ol { margin: 0 0 11px 0; padding-left: 14mm; }
  .letter-body blockquote { margin: 0 0 11px 0; padding: 4px 12px; border-left: 3px solid #47C4F2; color: #374151; }
  .letter-body a { color: #1d4ed8; }
  .ql-align-center { text-align: center !important; } .ql-align-right { text-align: right !important; } .ql-align-justify { text-align: justify; }
  .ql-indent-1 { padding-left: 2em; } .ql-indent-2 { padding-left: 4em; } .ql-indent-3 { padding-left: 6em; } .ql-indent-4 { padding-left: 8em; }
</style>
@include('pdf._screen')
</head><body>
@if($preview)<div class="watermark">DRAFT</div>@endif
@if($letter->isVoid())<div class="watermark">VOID</div>@endif

@include('pdf._letterhead')

<table width="100%" style="margin-bottom:9mm"><tr>
  <td style="font-size:8.5pt; color:#6b7280; vertical-align:bottom">Ref: {{ $letter->reference ?? 'DRAFT' }}</td>
  <td align="right">{{ $letter->letter_date->format('j F, Y') }}</td>
</tr></table>

<div class="recipient">
  {{ $letter->recipient_name }}
  @if($letter->recipient_address)<div class="addr">{!! nl2br(e($letter->recipient_address)) !!}</div>@endif
</div>

@if($salute)<p>{{ $salute }}</p>@endif

@if($subject)<div class="subject">{{ $subject }}</div>@endif

<div class="letter-body">{{ $body }}</div>

<p style="margin-top:14px">{{ $letter->closing ?: 'Yours sincerely,' }}</p>
@include('pdf._signature', ['name' => $letter->signatory_name ?: setting('doc_signatory_name', 'The Secretary General'), 'title' => $letter->signatory_title, 'signature' => $signature ?? null, 'gap' => 40])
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
