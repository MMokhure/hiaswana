<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Minutes</title>
@include('pdf._styles')
<style>
  @page { margin: 18mm 18mm 20mm 18mm; }
  .pfoot { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5pt; color: #6b7280; }
  .pfoot .num:after { content: "Page " counter(page); }
  h3 { font-size: 11pt; margin: 14px 0 5px; }
  .meta td { padding: 2px 14px 2px 0; }
  .body { line-height: 1.45; }
  .draft { color: #b91c1c; border: 2px solid #b91c1c; padding: 2px 8px; font-weight: bold; font-size: 9pt; }
  .result td, .result th { font-size: 8.5pt; }
  .sign td { padding-top: 30px; }
</style>
</head><body>
<div class="pfoot"><table width="100%"><tr>
  <td>Minutes: {{ $meeting->title }}</td><td align="right"><span class="num"></span></td>
</tr></table></div>

<table class="brand-bar" width="100%"><tr>
  <td width="110">@if($logo)<img src="{{ $logo }}" height="40">@endif</td>
  <td><h2>{{ setting('doc_org_name', 'HIASWANA') }}</h2><div class="muted">Minutes of the {{ $meeting->typeLabel() }}</div></td>
  <td align="right">@if($meeting->minutes_status !== 'approved')<span class="draft">DRAFT</span>@else<span class="muted">Approved {{ $meeting->minutes_approved_at?->format('d M Y') }}</span>@endif</td>
</tr></table>

<h1 style="font-size:16pt;margin-bottom:6px">{{ $meeting->title }}</h1>
<table class="meta">
  <tr><td class="muted">Date</td><td>{{ $meeting->whenLabel() }}</td></tr>
  @if($meeting->venue)<tr><td class="muted">Venue</td><td>{{ $meeting->venue }}</td></tr>@endif
  @if($meeting->participationLabel())<tr><td class="muted">Participation</td><td>{{ $meeting->participationLabel() }}</td></tr>@endif
  <tr><td class="muted">Members present</td><td>{{ $present->count() }}</td></tr>
  <tr><td class="muted">Apologies</td><td>{{ $apologies->count() }}</td></tr>
</table>

@if($meeting->agendaItems())
  <h3>Agenda</h3>
  <ol>@foreach($meeting->agendaItems() as $item)<li>{{ $item }}</li>@endforeach</ol>
@endif

<h3>Minutes</h3>
<div class="body">{!! nl2br(e($meeting->minutes)) !!}</div>

@if($ballots->isNotEmpty())
  @foreach($ballots as $ballot)
    @include('pdf._ballot-result', ['ballot' => $ballot, 'heading' => $loop->first ? 'Voting results' : null])
  @endforeach
@endif

@if($present->isNotEmpty())
  <h3>Attendance</h3>
  <p style="font-size:8.5pt">{{ $present->map(fn ($i) => $i->member?->full_name)->filter()->join(', ') }}.</p>
@endif
@if($apologies->isNotEmpty())
  <p style="font-size:8.5pt"><strong>Apologies:</strong> {{ $apologies->map(fn ($i) => $i->member?->full_name)->filter()->join(', ') }}.</p>
@endif

<table class="sign" width="100%"><tr>
  <td width="50%">______________________________<br><span class="muted">Chairperson</span></td>
  <td width="50%">______________________________<br><span class="muted">Secretary</span></td>
</tr></table>
</body></html>
