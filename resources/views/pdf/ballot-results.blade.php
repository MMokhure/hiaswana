<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Voting results</title>
@include('pdf._styles')
</head><body>
<table class="brand-bar" width="100%"><tr>
  <td width="110">@if($logo)<img src="{{ $logo }}" height="40">@endif</td>
  <td><h2>{{ setting('doc_org_name', 'HIASWANA') }}</h2><div class="muted">Voting results: {{ $meeting->title }}</div></td>
  <td align="right" class="muted">{{ $meeting->starts_at->format('d M Y') }}<br>Printed {{ now()->format('d M Y H:i') }}</td>
</tr></table>
@forelse($ballots as $ballot)
  @include('pdf._ballot-result', ['ballot' => $ballot])
  @if($ballot->status === 'open')<div class="bad" style="font-size:8pt;margin:-8px 0 12px">Voting still open: provisional result.</div>@endif
@empty
  <p class="muted">No ballots have been opened.</p>
@endforelse
<p class="muted" style="font-size:7.5pt;margin-top:16px">Votes are secret: the system records who voted, but not how. In-room counts are entered by the returning officer.</p>
</body></html>
