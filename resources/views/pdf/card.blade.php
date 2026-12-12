<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Membership Card</title>
<style>
  @page { margin: 0; size: 85.6mm 54mm; }
  body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1f2937; }
  .card { width: 85.6mm; height: 54mm; position: relative; overflow: hidden; }
  .front { background: #ffffff; }
  .band { background: #264A9D; color: #fff; height: 13mm; padding: 2mm 3.5mm; border-bottom: 1mm solid #47C4F2; }
  .band img { height: 9mm; background: #fff; border-radius: 1.5mm; padding: 0.6mm; }
  .band .org { font-size: 6.5pt; font-weight: bold; letter-spacing: 0.3pt; }
  .band .sub { font-size: 5pt; color: #cfe9f8; }
  .body { padding: 2.5mm 3.5mm; }
  .label { font-size: 4.8pt; color: #6b7280; text-transform: uppercase; letter-spacing: 0.4pt; }
  .value { font-size: 7.5pt; font-weight: bold; color: #111827; margin-bottom: 1.4mm; }
  .name { font-size: 10pt; font-weight: bold; color: #264A9D; margin-bottom: 1.8mm; }
  .qr { position: absolute; right: 3mm; top: 17mm; width: 22mm; text-align: center; }
  .qr img { width: 22mm; height: 22mm; }
  .qr div { font-size: 4.5pt; color: #6b7280; }
  .foot { position: absolute; bottom: 0; left: 0; right: 0; background: #f2f8f9; font-size: 4.6pt; color: #6b7280; padding: 1.2mm 3.5mm; }
  .chip { display: inline-block; background: #47C4F2; color: #264A9D; font-weight: bold; font-size: 5.5pt; padding: 0.4mm 1.6mm; border-radius: 1mm; }
</style></head><body>
<div class="card front">
  <div class="band">
    <table width="100%"><tr>
      <td width="12mm">@if($logo)<img src="{{ $logo }}">@endif</td>
      <td style="padding-left:2mm">
        <div class="org">HIASWANA</div>
        <div class="sub">Health Informatics Association of Botswana</div>
      </td>
      <td align="right"><span class="chip">MEMBER</span></td>
    </tr></table>
  </div>
  <div class="body">
    <div class="name">{{ $member->full_name }}</div>
    <div class="label">Membership No.</div>
    <div class="value">{{ $member->membership_number }}</div>
    <table><tr>
      <td style="padding-right:5mm">
        <div class="label">Category</div>
        <div class="value">{{ $member->category }}</div>
      </td>
      <td>
        <div class="label">Valid Until</div>
        <div class="value">{{ $member->membership_expires_at?->format('d M Y') ?? 'Fees outstanding' }}</div>
      </td>
    </tr></table>
  </div>
  <div class="qr">
    <img src="{{ $qr }}">
    <div>Scan to verify</div>
  </div>
  <div class="foot">{{ setting('doc_card_footer', 'Scan the QR code to verify.') }} {{ parse_url(url('/'), PHP_URL_HOST) }}/verify</div>
</div>
</body></html>
