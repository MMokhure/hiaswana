<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Attendance register</title>
@include('pdf._styles')
<style>.sig { width: 38mm; } .grid td { height: 7mm; }</style>
</head><body>
<table class="brand-bar" width="100%"><tr>
  <td width="105">@if($logo)<img src="{{ $logo }}" height="38">@endif</td>
  <td style="padding-left:6px"><h2 style="font-size:13pt">{{ $meeting->title }}</h2>
    <div class="muted">{{ $meeting->typeLabel() }} &middot; {{ $meeting->whenLabel() }}@if($meeting->venue) &middot; {{ $meeting->venue }}@endif @if($meeting->participationLabel()) &middot; {{ $meeting->participationLabel() }}@endif</div></td>
  <td align="right" class="muted" style="font-size:8pt;width:120px;white-space:nowrap">
    Invited: {{ $stats['invited'] }}<br>
    Attending: {{ $stats['attending'] }} &middot; Declined: {{ $stats['declined'] }}<br>
    <strong>Checked in: {{ $stats['checked_in'] }}</strong><br>
    {{ now()->format('d M Y H:i') }}
  </td>
</tr></table>

<table class="grid">
  <thead><tr><th>#</th><th>Name</th><th>Membership No.</th><th>Category</th><th>Standing</th><th>Reply</th><th>Checked in</th><th class="sig">Signature</th></tr></thead>
  <tbody>
  @foreach($invitations as $i => $inv)
    @php $m = $inv->member; @endphp
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $m->full_name }}</td>
      <td>{{ $m->membership_number ?? '—' }}</td>
      <td>{{ $m->category }}</td>
      <td>@if($m->isInGoodStanding())<span class="ok">Good</span>@else<span class="bad">Not current</span>@endif</td>
      <td>{{ ['attending' => 'Attending', 'declined' => 'Declined', 'pending' => 'No reply'][$inv->rsvp_status] ?? $inv->rsvp_status }}</td>
      <td>{{ $inv->checked_in_at?->format('H:i') ?? '' }}</td>
      <td></td>
    </tr>
  @endforeach
  </tbody>
</table>
@if($meeting->type === 'agm' || $meeting->type === 'sgm')
<p class="muted" style="margin-top:10px;font-size:8pt">Members in good standing present: {{ $invitations->filter(fn ($i) => $i->checked_in_at && $i->member->isInGoodStanding())->count() }} (for quorum purposes, per the Constitution).</p>
@endif
</body></html>
