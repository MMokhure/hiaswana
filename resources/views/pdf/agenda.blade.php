<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Agenda</title>
@include('pdf._styles')
<style>
  ol.agenda li { margin: 0 0 9px 0; font-size: 11pt; }
  .meta td { padding: 2px 14px 2px 0; }
</style>
</head><body>
<table class="brand-bar" width="100%"><tr>
  <td width="110">@if($logo)<img src="{{ $logo }}" height="40">@endif</td>
  <td><h2>{{ setting('doc_org_name', 'HIASWANA') }}</h2><div class="muted">{{ $meeting->typeLabel() }}</div></td>
</tr></table>

<h1 style="font-size:17pt;margin-bottom:6px">Agenda: {{ $meeting->title }}</h1>
<table class="meta">
  <tr><td class="muted">Date</td><td>{{ $meeting->starts_at->format('l, d F Y') }}</td></tr>
  <tr><td class="muted">Time</td><td>{{ $meeting->timeLabel() }}</td></tr>
  @if($meeting->venue)<tr><td class="muted">Venue</td><td>{{ $meeting->venue }}</td></tr>@endif
  @if($meeting->participationLabel())<tr><td class="muted">Participation</td><td>{{ $meeting->participationLabel() }}</td></tr>@endif
</table>
<br>
@if($meeting->agendaItems())
  <ol class="agenda">@foreach($meeting->agendaItems() as $item)<li>{{ $item }}</li>@endforeach</ol>
@else
  <p class="muted">The agenda has not been set yet.</p>
@endif
@if($meeting->description)
  <br><div class="muted" style="font-size:9pt">{!! nl2br(e($meeting->description)) !!}</div>
@endif
</body></html>
