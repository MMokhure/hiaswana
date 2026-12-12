<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Name badges</title>
<style>
  @page { margin: 10mm 8mm; }
  body { font-family: DejaVu Sans, sans-serif; margin: 0; }
  table.sheet { width: 100%; border-collapse: separate; border-spacing: 4mm 4mm; }
  td.badge { width: 50%; height: 62mm; border: 0.4mm dashed #9ca3af; vertical-align: top; padding: 0; }
  .top { background: #264A9D; color: #fff; padding: 2.5mm 4mm; border-bottom: 1.2mm solid #47C4F2; }
  .top img { height: 8mm; background: #fff; border-radius: 1mm; padding: 0.5mm; }
  .event { font-size: 7pt; color: #cfe9f8; }
  .name { font-size: 17pt; font-weight: bold; color: #111827; padding: 4mm 4mm 0 4mm; line-height: 1.15; }
  .org { font-size: 8.5pt; color: #374151; padding: 1mm 4mm 0 4mm; }
  .meta { padding: 2mm 4mm; font-size: 7.5pt; color: #6b7280; }
  .cat { display: inline-block; background: #47C4F2; color: #264A9D; font-weight: bold; font-size: 7.5pt; padding: 0.6mm 2mm; border-radius: 1mm; }
  .qr { float: right; margin: 3mm 3mm 0 0; text-align: center; font-size: 6pt; color: #6b7280; }
  .qr img { width: 20mm; height: 20mm; }
</style></head><body>
@if($invitations->isEmpty())
  <p style="padding:20mm;text-align:center;color:#6b7280">No attendees match this selection yet.</p>
@else
<table class="sheet">
@foreach($invitations->chunk(2) as $row)
  <tr>
  @foreach($row as $inv)
    @php $m = $inv->member; @endphp
    <td class="badge">
      <div class="top">
        <table width="100%"><tr>
          <td width="12mm">@if($logo)<img src="{{ $logo }}">@endif</td>
          <td style="padding-left:2mm"><strong style="font-size:9pt">HIASWANA</strong><div class="event">{{ \Illuminate\Support\Str::limit($meeting->title, 48) }}</div></td>
        </tr></table>
      </div>
      <div class="qr"><img src="{{ $qrs[$inv->id] }}"><div>{{ $inv->shortCode() }}</div></div>
      <div class="name">{{ $m->name }}<br>{{ $m->surname }}</div>
      @if($m->organization)<div class="org">{{ \Illuminate\Support\Str::limit($m->organization, 40) }}</div>@endif
      <div class="meta"><span class="cat">{{ strtoupper($m->category) }}</span>@if($m->membership_number) &nbsp;{{ $m->membership_number }}@endif</div>
    </td>
  @endforeach
  @if($row->count() === 1)<td></td>@endif
  </tr>
@endforeach
</table>
@endif
</body></html>
